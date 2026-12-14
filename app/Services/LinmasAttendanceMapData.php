<?php

namespace App\Services;

use App\Models\AbsensiLinmas;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class LinmasAttendanceMapData
{
    /**
     * @param  array<string, mixed>  $filters
     * @return array{
     *     markers: Collection<int, array{
     *         wilayahId: int,
     *         latitude: float,
     *         longitude: float,
     *         wilayah: string,
     *         kecamatan: string,
     *         waktuMasuk: string
     *     }>,
     *     areas: Collection<int, array{
     *         wilayahId: int,
     *         wilayah: string,
     *         kecamatan: string,
     *         jumlah: int,
     *         hasCoordinates: bool
     *     }>,
     *     total: int
     * }
     */
    public function forFilters(
        array $filters,
        ?Carbon $periodStart = null,
        ?Carbon $periodEnd = null,
    ): array {
        $periodStart ??= filled($filters['dari'] ?? null)
            ? Carbon::parse($filters['dari'], AbsensiLinmas::LOCAL_TIMEZONE)->startOfDay()
            : null;
        $periodEnd ??= filled($filters['sampai'] ?? null)
            ? Carbon::parse($filters['sampai'], AbsensiLinmas::LOCAL_TIMEZONE)->endOfDay()
            : null;

        $attendance = AbsensiLinmas::query()
            ->select([
                'kecamatan_id',
                'wilayah_linmas_id',
                'personel_linmas_id',
                'nama_personel',
                'jenis_absensi',
                'waktu_absen',
            ])
            ->with([
                'wilayahLinmas:id,kecamatan_id,nama,jenis,latitude,longitude',
                'wilayahLinmas.kecamatan:id,nama',
            ])
            ->currentMasuk()
            ->when(
                $filters['kecamatan_id'] ?? null,
                fn ($query, $id) => $query->where('kecamatan_id', $id),
            )
            ->when(
                $filters['wilayah_linmas_id'] ?? null,
                fn ($query, $id) => $query->where('wilayah_linmas_id', $id),
            )
            ->when(
                $periodStart,
                fn ($query) => $query->where('waktu_absen', '>=', $periodStart->copy()->utc()),
            )
            ->when(
                $periodEnd,
                fn ($query) => $query->where('waktu_absen', '<=', $periodEnd->copy()->utc()),
            )
            ->latest('waktu_absen')
            ->get();

        $markers = $attendance
            ->filter(fn (AbsensiLinmas $record): bool => $record->wilayahLinmas->latitude !== null
                && $record->wilayahLinmas->longitude !== null)
            ->map(fn (AbsensiLinmas $record): array => [
                'wilayahId' => $record->wilayah_linmas_id,
                'latitude' => $record->wilayahLinmas->latitude,
                'longitude' => $record->wilayahLinmas->longitude,
                'wilayah' => ($record->wilayahLinmas->jenis === 'desa' ? 'Desa ' : 'Kelurahan ').$record->wilayahLinmas->nama,
                'kecamatan' => $record->wilayahLinmas->kecamatan->nama,
                'waktuMasuk' => $record->waktu_absen->timezone(AbsensiLinmas::LOCAL_TIMEZONE)->format('d/m/Y H:i').' WIB',
            ])
            ->values();

        $areas = $attendance
            ->groupBy('wilayah_linmas_id')
            ->map(function (Collection $records, int|string $wilayahId): array {
                $wilayah = $records->first()->wilayahLinmas;

                return [
                    'wilayahId' => (int) $wilayahId,
                    'wilayah' => ($wilayah->jenis === 'desa' ? 'Desa ' : 'Kelurahan ').$wilayah->nama,
                    'kecamatan' => $wilayah->kecamatan->nama,
                    'jumlah' => $records->count(),
                    'hasCoordinates' => $wilayah->latitude !== null && $wilayah->longitude !== null,
                ];
            })
            ->values();

        return [
            'markers' => $markers,
            'areas' => $areas,
            'total' => $attendance->count(),
        ];
    }
}
