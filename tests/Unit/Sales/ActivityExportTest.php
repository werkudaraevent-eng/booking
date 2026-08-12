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
use Tests\TestCase;

class ActivityExportTest extends TestCase
{
    public function test_headings_describe_the_exported_sales_mission_values(): void
    {
        $export = new ActivityExport(new Request);

        $this->assertSame([
            'ID',
            'Nama Sales / Team',
            'Nama Perusahaan',
            'PIC Perusahaan',
            'Alamat Kantor',
            'Kota',
            'Provinsi',
            'Tanggal Mulai',
            'Status',
            'Ditugaskan ke Tim',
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
            'company_address' => 'Jl. Kunjungan No. 10',
        ]);
        $detail->setRelation('company', $company);

        $team = (new Team)->forceFill(['name' => 'Sales Team Alpha']);
        $assignment = new TeamAssignment;
        $assignment->setRelation('team', $team);

        $activity = (new Activity)->forceFill([
            'id' => 123,
            'name' => 'NAMA SALES',
            'city' => 'Jakarta Selatan',
            'province' => 'DKI Jakarta',
            'start_datetime' => Carbon::parse('2026-08-12 09:30:00'),
            'status' => 'completed',
        ]);
        $activity->setRelation('salesMissionDetail', $detail);
        $activity->setRelation('teamAssignments', new Collection([$assignment]));

        $export = new ActivityExport(new Request);

        $this->assertSame([
            123,
            'NAMA SALES',
            'PT Example',
            'Budi',
            'Jl. Kunjungan No. 10',
            'Jakarta Selatan',
            'DKI Jakarta',
            '12-08-2026 09:30',
            'completed',
            'Sales Team Alpha',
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

        $this->assertSame('Alamat master perusahaan', $export->map($activity)[4]);
    }
}
