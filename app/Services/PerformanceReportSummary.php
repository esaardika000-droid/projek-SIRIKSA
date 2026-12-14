<?php

namespace App\Services;

use App\Http\Controllers\LaporanHandlingDuration;
use App\Models\AbsensiLinmas;
use App\Models\Laporan;
use App\Models\PemantauanPetugasSatpolPp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PerformanceReportSummary
{
    /**
     * @return array{
     *     period_start: Carbon,
     *     period_end: Carbon,
     *     report_count: int,
     *     completed_report_count: int,
     *     average_report_duration: string,
     *     completed_monitoring_count: int,
     *     compliant_monitoring_count: int,
     *     compliance_rate: ?float,
     *     linmas_attendance_count: int,
     *     service_rows: Collection<int, object>,
     *     officer_rows: Collection<int, object>
     * }
     */
    public function summarize(Carbon $periodStart, Carbon $periodEnd, ?int $kecamatanId): array
    {
        $periodStartUtc = $periodStart->copy()->utc();
        $periodEndUtc = $periodEnd->copy()->utc();
        $incomingReports = $this->reportsQuery($kecamatanId)
            ->whereBetween('created_at', [$periodStartUtc, $periodEndUtc]);
        $completedReports = $this->reportsQuery($kecamatanId)
            ->where('status', 'selesai')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$periodStartUtc, $periodEndUtc]);
        $durationExpression = LaporanHandlingDuration::sqlExpression();
        $completedReportStats = (clone $completedReports)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("AVG({$durationExpression}) as average_seconds")
            ->first();

        $monitoringQuery = PemantauanPetugasSatpolPp::query()
            ->whereNotNull('waktu_selesai')
            ->whereBetween('waktu_selesai', [$periodStartUtc, $periodEndUtc])
            ->when($kecamatanId, fn (Builder $query) => $query->whereHas(
                'petugasSatpolPp.wilayahLinmas',
                fn (Builder $areaQuery) => $areaQuery->where('kecamatan_id', $kecamatanId),
            ));
        $monitoringStats = (clone $monitoringQuery)
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN status_kepatuhan = 'sesuai' AND realisasi_waktu_menit <= standar_waktu_menit THEN 1 ELSE 0 END) as compliant")
            ->first();

        $serviceRows = (clone $monitoringQuery)
            ->select('layanan_id', 'jenis_layanan_tugas')
            ->selectRaw('AVG(standar_waktu_menit) as standard_minutes')
            ->selectRaw('AVG(realisasi_waktu_menit) as average_minutes')
            ->selectRaw('COUNT(*) as service_count')
            ->selectRaw("SUM(CASE WHEN status_kepatuhan = 'sesuai' AND realisasi_waktu_menit <= standar_waktu_menit THEN 0 ELSE 1 END) as noncompliant_count")
            ->groupBy('layanan_id', 'jenis_layanan_tugas')
            ->orderBy('jenis_layanan_tugas')
            ->get()
            ->map(fn (PemantauanPetugasSatpolPp $row): object => (object) [
                'name' => $row->jenis_layanan_tugas,
                'standard_minutes' => round((float) $row->standard_minutes, 1),
                'average_minutes' => round((float) $row->average_minutes, 1),
                'count' => (int) $row->service_count,
                'compliant' => (int) $row->noncompliant_count === 0,
            ]);

        $officerRows = (clone $monitoringQuery)
            ->with(['petugasSatpolPp.wilayahLinmas.kecamatan'])
            ->select('petugas_satpol_pp_id')
            ->selectRaw('COUNT(*) as task_count')
            ->selectRaw('AVG(realisasi_waktu_menit) as average_minutes')
            ->selectRaw("SUM(CASE WHEN status_kepatuhan = 'sesuai' AND realisasi_waktu_menit <= standar_waktu_menit THEN 1 ELSE 0 END) as compliant_count")
            ->groupBy('petugas_satpol_pp_id')
            ->orderBy('petugas_satpol_pp_id')
            ->get()
            ->map(fn (PemantauanPetugasSatpolPp $row): object => (object) [
                'name' => $row->petugasSatpolPp->nama,
                'team' => $row->petugasSatpolPp->regu_bidang,
                'district' => $row->petugasSatpolPp->wilayahLinmas?->kecamatan?->nama ?? 'Tidak ditentukan',
                'task_count' => (int) $row->task_count,
                'average_minutes' => round((float) $row->average_minutes, 1),
                'compliant_count' => (int) $row->compliant_count,
            ]);

        $monitoringCount = (int) $monitoringStats->total;

        return [
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'report_count' => (int) $incomingReports->count(),
            'completed_report_count' => (int) $completedReportStats->total,
            'average_report_duration' => LaporanHandlingDuration::format(
                $completedReportStats->average_seconds !== null
                    ? (float) $completedReportStats->average_seconds
                    : null,
            ),
            'completed_monitoring_count' => $monitoringCount,
            'compliant_monitoring_count' => (int) $monitoringStats->compliant,
            'compliance_rate' => $monitoringCount > 0
                ? round(((int) $monitoringStats->compliant / $monitoringCount) * 100, 1)
                : null,
            'linmas_attendance_count' => AbsensiLinmas::query()
                ->where('jenis_absensi', 'masuk')
                ->whereBetween('waktu_absen', [$periodStartUtc, $periodEndUtc])
                ->when($kecamatanId, fn (Builder $query) => $query->where('kecamatan_id', $kecamatanId))
                ->count(),
            'service_rows' => $serviceRows,
            'officer_rows' => $officerRows,
        ];
    }

    private function reportsQuery(?int $kecamatanId): Builder
    {
        return Laporan::query()->when(
            $kecamatanId,
            fn (Builder $query) => $query->whereHas(
                'wilayahLinmas',
                fn (Builder $areaQuery) => $areaQuery->where('kecamatan_id', $kecamatanId),
            ),
        );
    }
}
