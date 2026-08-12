<?php

namespace App\Exports\Sales;

use App\Models\Activity;
use Carbon\Carbon;

class SalesMissionExportColumns
{
    public const HEADINGS = [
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
    ];

    public static function map(Activity $activity): array
    {
        $detail = $activity->salesMissionDetail;
        $assignedTeams = $activity->teamAssignments
            ?->pluck('team.name')
            ->filter()
            ->unique()
            ->values()
            ->implode(', ');

        return [
            $activity->id,
            $activity->start_datetime
                ? Carbon::parse($activity->start_datetime)->format('d-m-Y H:i')
                : '-',
            self::value($activity->name),
            self::value($activity->department?->name),
            $assignedTeams ?: 'Belum Ditugaskan',
            self::value($detail?->company_name),
            self::value($detail?->company_address ?: $detail?->company?->address),
            self::value($activity->city),
            self::value($activity->province),
            self::value($detail?->company_pic),
            self::value($detail?->company_position),
            self::value($detail?->company_contact),
            self::value($detail?->company_email),
            self::value($activity->description),
            self::statusLabel($activity->status),
        ];
    }

    private static function value(mixed $value): mixed
    {
        return filled($value) ? $value : '-';
    }

    private static function statusLabel(?string $status): string
    {
        return match (strtolower((string) $status)) {
            'scheduled' => 'Terjadwal',
            'ongoing' => 'Berlangsung',
            'completed' => 'Selesai',
            'cancelled', 'canceled' => 'Dibatalkan',
            default => self::value($status),
        };
    }
}
