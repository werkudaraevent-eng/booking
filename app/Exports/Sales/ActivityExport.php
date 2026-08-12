<?php

namespace App\Exports\Sales;

use App\Models\Activity;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ActivityExport implements FromQuery, WithColumnWidths, WithEvents, WithHeadings, WithMapping, WithStyles
{
    protected $request;

    public function __construct($request)
    {
        $this->request = $request;
    }

    public function query()
    {
        $request = $this->request;
        $query = Activity::query()
            ->where('activity_type', 'Sales Mission')
            ->whereHas('salesMissionDetail')
            ->with(['department', 'salesMissionDetail.company', 'teamAssignments.team']);

        // Join dengan sales_mission_details untuk sorting/filtering
        $query->join('sales_mission_details', 'activities.id', '=', 'sales_mission_details.activity_id');

        // Filter by search
        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->whereHas('salesMissionDetail', function ($sq) use ($searchTerm) {
                    $sq->where('sales_mission_details.company_name', 'like', "%{$searchTerm}%")
                        ->orWhere('sales_mission_details.company_pic', 'like', "%{$searchTerm}%")
                        ->orWhere('sales_mission_details.company_contact', 'like', "%{$searchTerm}%");
                })
                    ->orWhere('activities.description', 'like', "%{$searchTerm}%")
                    ->orWhere('activities.name', 'like', "%{$searchTerm}%")
                    ->orWhere('activities.city', 'like', "%{$searchTerm}%")
                    ->orWhere('activities.province', 'like', "%{$searchTerm}%");
            });
        }

        // Filter by assignment status
        if ($request->filled('assignment_status')) {
            $assignmentStatus = $request->assignment_status;
            if ($assignmentStatus === 'assigned') {
                $query->whereHas('teamAssignments');
            } elseif ($assignmentStatus === 'not_assigned') {
                $query->whereDoesntHave('teamAssignments');
            }
        }

        // Filter by Location (City)
        if ($request->filled('filter_location')) {
            $query->where('activities.city', $request->filter_location);
        }

        // Filter by a single date (start_date)
        if ($request->filled('start_date')) {
            $selectedDate = Carbon::parse($request->start_date)->toDateString();
            $query->whereDate('activities.start_datetime', $selectedDate);
        }

        // Sorting logic
        $sortBy = $request->input('sort_by', 'activities.start_datetime');
        $sortDirection = $request->input('sort_direction', 'desc');

        $allowedSortColumns = [
            'sales_mission_details.company_name',
            'sales_mission_details.company_pic',
            'activities.city',
            'activities.start_datetime',
        ];
        if (in_array($sortBy, $allowedSortColumns) && in_array(strtolower($sortDirection), ['asc', 'desc'])) {
            $query->orderBy($sortBy, $sortDirection);
        } else {
            $query->orderBy('activities.start_datetime', 'desc');
        }

        // Select activities.* untuk menghindari kolom ambigu
        $query->select('activities.*');

        return $query;
    }

    public function headings(): array
    {
        return SalesMissionExportColumns::HEADINGS;
    }

    public function map($activity): array
    {
        return SalesMissionExportColumns::map($activity);
    }

    public function columnWidths(): array
    {
        return [
            'A' => 10,
            'B' => 20,
            'C' => 28,
            'D' => 24,
            'E' => 24,
            'F' => 30,
            'G' => 42,
            'H' => 20,
            'I' => 20,
            'J' => 24,
            'K' => 22,
            'L' => 20,
            'M' => 30,
            'N' => 48,
            'O' => 16,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '17365D'],
                ],
                'alignment' => [
                    'horizontal' => 'center',
                    'vertical' => 'center',
                    'wrapText' => true,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(1, $sheet->getHighestRow());
                $range = 'A1:O'.$lastRow;

                $sheet->freezePane('A2');
                $sheet->setAutoFilter('A1:O1');
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getStyle($range)->getAlignment()
                    ->setVertical('top')
                    ->setWrapText(true);
                $sheet->getStyle($range)->getBorders()->getAllBorders()
                    ->setBorderStyle('thin')
                    ->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('D9E2F3'));

                if ($lastRow > 1) {
                    $sheet->getStyle('A2:O'.$lastRow)->getAlignment()->setHorizontal('left');
                    $sheet->getStyle('A2:B'.$lastRow)->getAlignment()->setHorizontal('center');
                    $sheet->getStyle('O2:O'.$lastRow)->getAlignment()->setHorizontal('center');
                }
            },
        ];
    }
}
