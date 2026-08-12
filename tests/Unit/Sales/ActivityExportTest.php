<?php

namespace Tests\Unit\Sales;

use App\Exports\Sales\ActivityExport;
use App\Models\Activity;
use App\Models\Company;
use App\Models\SalesMissionDetail;
use App\Models\Team;
use App\Models\TeamAssignment;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Events\AfterSheet;
use Maatwebsite\Excel\Sheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ActivityExportTest extends TestCase
{
    public function test_headings_describe_the_exported_sales_mission_values(): void
    {
        $export = new ActivityExport(new Request);

        $this->assertSame([
            'ID',
            'Tanggal Kunjungan',
            'Nama Sales / Team',
            'Departemen',
            'Tim yang Ditugaskan',
            'Nama Perusahaan',
            'Alamat Kantor',
            'Kota',
            'Provinsi',
            'Nama PIC',
            'Jabatan PIC',
            'No. Telepon PIC',
            'Email PIC',
            'Deskripsi Kegiatan',
            'Status',
        ], $export->headings());
    }

    public function test_mapping_uses_the_sales_name_team_and_visit_office_address(): void
    {
        $company = (new Company)->forceFill([
            'address' => 'Alamat master perusahaan',
        ]);

        $detail = (new SalesMissionDetail)->forceFill([
            'company_name' => 'PT Example',
            'company_pic' => 'Budi',
            'company_position' => 'Procurement Manager',
            'company_contact' => '081234567890',
            'company_email' => 'budi@example.test',
            'company_address' => 'Jl. Kunjungan No. 10',
        ]);
        $detail->setRelation('company', $company);

        $team = (new Team)->forceFill(['name' => 'Sales Team Alpha']);
        $assignment = new TeamAssignment;
        $assignment->setRelation('team', $team);
        $department = (new \App\Models\Department)->forceFill(['name' => 'Commercial']);

        $activity = (new Activity)->forceFill([
            'id' => 123,
            'name' => 'NAMA SALES',
            'city' => 'Jakarta Selatan',
            'province' => 'DKI Jakarta',
            'start_datetime' => Carbon::parse('2026-08-12 09:30:00'),
            'description' => 'Presentasi solusi dan tindak lanjut kebutuhan klien.',
            'status' => 'completed',
        ]);
        $activity->setRelation('salesMissionDetail', $detail);
        $activity->setRelation('department', $department);
        $activity->setRelation('teamAssignments', new Collection([$assignment]));

        $export = new ActivityExport(new Request);

        $this->assertSame([
            123,
            '12-08-2026 09:30',
            'NAMA SALES',
            'Commercial',
            'Sales Team Alpha',
            'PT Example',
            'Jl. Kunjungan No. 10',
            'Jakarta Selatan',
            'DKI Jakarta',
            'Budi',
            'Procurement Manager',
            '081234567890',
            'budi@example.test',
            'Presentasi solusi dan tindak lanjut kebutuhan klien.',
            'Selesai',
        ], $export->map($activity));
    }

    public function test_mapping_falls_back_to_the_company_master_address(): void
    {
        $company = (new Company)->forceFill([
            'address' => 'Alamat master perusahaan',
        ]);

        $detail = (new SalesMissionDetail)->forceFill([
            'company_name' => 'PT Example',
            'company_pic' => 'Budi',
            'company_address' => null,
        ]);
        $detail->setRelation('company', $company);

        $activity = (new Activity)->forceFill([
            'id' => 124,
            'name' => 'NAMA SALES',
            'city' => 'Jakarta',
            'province' => 'DKI Jakarta',
            'start_datetime' => Carbon::parse('2026-08-12 10:00:00'),
            'status' => 'scheduled',
        ]);
        $activity->setRelation('salesMissionDetail', $detail);
        $activity->setRelation('teamAssignments', new Collection);

        $export = new ActivityExport(new Request);

        $this->assertSame('Alamat master perusahaan', $export->map($activity)[6]);
    }

    public function test_mapping_uses_readable_defaults_for_missing_contact_data(): void
    {
        $detail = (new SalesMissionDetail)->forceFill([
            'company_name' => 'PT Example',
            'company_pic' => 'Budi',
        ]);

        $activity = (new Activity)->forceFill([
            'id' => 125,
            'name' => 'NAMA SALES',
            'start_datetime' => Carbon::parse('2026-08-12 11:00:00'),
            'status' => 'scheduled',
        ]);
        $activity->setRelation('salesMissionDetail', $detail);
        $activity->setRelation('teamAssignments', new Collection);

        $row = (new ActivityExport(new Request))->map($activity);

        $this->assertSame('-', $row[3]);
        $this->assertSame('Belum Ditugaskan', $row[4]);
        $this->assertSame('-', $row[10]);
        $this->assertSame('-', $row[11]);
        $this->assertSame('-', $row[12]);
        $this->assertSame('-', $row[13]);
        $this->assertSame('Terjadwal', $row[14]);
    }

    public function test_export_layout_keeps_the_table_readable_in_excel(): void
    {
        $export = new ActivityExport(new Request);
        $spreadsheet = new Spreadsheet;
        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->fromArray([
            $export->headings(),
            array_fill(0, count($export->headings()), 'Sample data'),
        ]);
        $worksheet->getStyle('A1:O1')->applyFromArray($export->styles($worksheet)[1]);

        $listener = $export->registerEvents()[AfterSheet::class];
        $listener(new AfterSheet(new Sheet($worksheet), $export));

        foreach ($export->columnWidths() as $column => $width) {
            $worksheet->getColumnDimension($column)->setWidth($width);
        }

        $path = tempnam(sys_get_temp_dir(), 'sales-mission-export-').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $reloaded = IOFactory::load($path)->getActiveSheet();

        $this->assertSame('A2', $reloaded->getFreezePane());
        $this->assertSame('A1:O1', $reloaded->getAutoFilter()->getRange());
        $this->assertTrue($reloaded->getStyle('A1')->getFont()->getBold());
        $this->assertSame('FFFFFF', $reloaded->getStyle('A1')->getFont()->getColor()->getRGB());
        $this->assertSame('17365D', $reloaded->getStyle('A1')->getFill()->getStartColor()->getRGB());
        $this->assertTrue($reloaded->getStyle('N2')->getAlignment()->getWrapText());
        $this->assertSame(48.0, $reloaded->getColumnDimension('N')->getWidth());

        @unlink($path);
    }
}
