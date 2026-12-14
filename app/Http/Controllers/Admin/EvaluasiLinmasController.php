<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LaporanHandlingDuration;
use App\Models\AbsensiLinmas;
use App\Models\Kecamatan;
use App\Models\KegiatanLinmas;
use App\Models\Laporan;
use App\Models\PersonelLinmas;
use App\Models\WilayahLinmas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EvaluasiLinmasController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatans,id'],
            'wilayah_linmas_id' => [
                'nullable',
                'integer',
                Rule::exists('wilayah_linmas', 'id')->where(
                    fn ($query) => $request->filled('kecamatan_id')
                        ? $query->where('kecamatan_id', $request->input('kecamatan_id'))
                        : $query,
                ),
            ],
            'bulan' => ['nullable', 'date_format:Y-m'],
            'dari' => ['nullable', 'required_with:sampai', 'date'],
            'sampai' => ['nullable', 'required_with:dari', 'date', 'after_or_equal:dari'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        if (filled($validated['bulan'] ?? null)
            && (filled($validated['dari'] ?? null) || filled($validated['sampai'] ?? null))) {
            throw ValidationException::withMessages([
                'bulan' => 'Pilih bulan atau rentang tanggal, bukan keduanya.',
            ]);
        }

        $timezone = AbsensiLinmas::LOCAL_TIMEZONE;
        $selectedMonth = $validated['bulan'] ?? null;

        if ($selectedMonth) {
            $periodStart = Carbon::createFromFormat('Y-m-d', $selectedMonth.'-01', $timezone)->startOfDay();
            $periodEnd = $periodStart->copy()->endOfMonth()->endOfDay();
        } elseif (filled($validated['dari'] ?? null)) {
            $periodStart = Carbon::parse($validated['dari'], $timezone)->startOfDay();
            $periodEnd = Carbon::parse($validated['sampai'], $timezone)->endOfDay();
        } else {
            $selectedMonth = now($timezone)->format('Y-m');
            $periodStart = Carbon::createFromFormat('Y-m-d', $selectedMonth.'-01', $timezone)->startOfDay();
            $periodEnd = $periodStart->copy()->endOfMonth()->endOfDay();
        }

        $periodStartUtc = $periodStart->copy()->utc();
        $periodEndUtc = $periodEnd->copy()->utc();
        $areaIds = $this->filteredAreaQuery($validated)->pluck('id');
        $wilayahs = $this->filteredAreaQuery($validated)
            ->with('kecamatan')
            ->orderBy('kecamatan_id')
            ->orderBy('nama')
            ->get();

        $incomingQuery = $this->applyReportAreaFilter(Laporan::query(), $validated)
            ->whereBetween('created_at', [$periodStartUtc, $periodEndUtc]);
        $completedQuery = $this->applyReportAreaFilter(Laporan::query(), $validated)
            ->where('status', 'selesai')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$periodStartUtc, $periodEndUtc]);
        $durationExpression = LaporanHandlingDuration::sqlExpression();

        $incomingByArea = (clone $incomingQuery)
            ->select('wilayah_linmas_id')
            ->selectRaw('COUNT(*) as report_count')
            ->groupBy('wilayah_linmas_id')
            ->get()
            ->keyBy('wilayah_linmas_id');
        $completedByArea = (clone $completedQuery)
            ->select('wilayah_linmas_id')
            ->selectRaw('COUNT(*) as report_count')
            ->selectRaw("AVG({$durationExpression}) as avg_handling_seconds")
            ->groupBy('wilayah_linmas_id')
            ->get()
            ->keyBy('wilayah_linmas_id');
        $completedTotals = (clone $completedQuery)
            ->selectRaw('COUNT(*) as report_count')
            ->selectRaw("AVG({$durationExpression}) as avg_handling_seconds")
            ->first();

        $attendanceByArea = DB::table('kegiatan_linmas_personel')
            ->join(
                'kegiatan_linmas',
                'kegiatan_linmas.id',
                '=',
                'kegiatan_linmas_personel.kegiatan_linmas_id',
            )
            ->whereBetween('kegiatan_linmas.waktu_kegiatan', [$periodStartUtc, $periodEndUtc])
            ->whereIn('kegiatan_linmas.wilayah_linmas_id', $areaIds)
            ->select('kegiatan_linmas.wilayah_linmas_id')
            ->selectRaw('COUNT(*) as assigned_count')
            ->selectRaw('SUM(CASE WHEN kegiatan_linmas_personel.hadir_at IS NOT NULL THEN 1 ELSE 0 END) as attended_count')
            ->groupBy('kegiatan_linmas.wilayah_linmas_id')
            ->get()
            ->keyBy('wilayah_linmas_id');

        $areaSummaries = $wilayahs->map(function (WilayahLinmas $wilayah) use (
            $incomingByArea,
            $completedByArea,
            $attendanceByArea,
        ): array {
            $incoming = $incomingByArea->get($wilayah->id);
            $completed = $completedByArea->get($wilayah->id);
            $attendance = $attendanceByArea->get($wilayah->id);
            $assignedCount = (int) ($attendance->assigned_count ?? 0);
            $attendedCount = (int) ($attendance->attended_count ?? 0);
            $averageSeconds = $completed?->avg_handling_seconds !== null
                ? (float) $completed->avg_handling_seconds
                : null;

            return [
                'wilayah' => $wilayah,
                'kecamatan_id' => $wilayah->kecamatan_id,
                'laporan_masuk' => (int) ($incoming->report_count ?? 0),
                'laporan_selesai' => (int) ($completed->report_count ?? 0),
                'rata_rata_detik' => $averageSeconds,
                'rata_rata_durasi' => LaporanHandlingDuration::format($averageSeconds),
                'personel_ditugaskan' => $assignedCount,
                'personel_hadir' => $attendedCount,
                'persentase_kehadiran' => $assignedCount > 0
                    ? round($attendedCount / $assignedCount * 100, 1)
                    : null,
            ];
        });

        $districtSummaries = $areaSummaries
            ->groupBy('kecamatan_id')
            ->map(function ($summaries): array {
                $completedCount = $summaries->sum('laporan_selesai');
                $weightedSeconds = $summaries->sum(
                    fn (array $summary): float => ($summary['rata_rata_detik'] ?? 0)
                        * $summary['laporan_selesai'],
                );
                $assignedCount = $summaries->sum('personel_ditugaskan');
                $attendedCount = $summaries->sum('personel_hadir');
                $averageSeconds = $completedCount > 0
                    ? $weightedSeconds / $completedCount
                    : null;

                return [
                    'kecamatan' => $summaries->first()['wilayah']->kecamatan,
                    'laporan_masuk' => $summaries->sum('laporan_masuk'),
                    'laporan_selesai' => $completedCount,
                    'rata_rata_durasi' => LaporanHandlingDuration::format($averageSeconds),
                    'personel_ditugaskan' => $assignedCount,
                    'personel_hadir' => $attendedCount,
                    'persentase_kehadiran' => $assignedCount > 0
                        ? round($attendedCount / $assignedCount * 100, 1)
                        : null,
                ];
            })
            ->values();

        $personels = PersonelLinmas::query()
            ->with(['wilayahLinmas.kecamatan'])
            ->withCount([
                'kegiatanLinmas as kegiatan_ditugaskan_count' => fn ($query) => $this
                    ->applyActivityAreaFilter($query, $validated)
                    ->whereBetween('kegiatan_linmas.waktu_kegiatan', [$periodStartUtc, $periodEndUtc]),
                'kegiatanLinmas as kegiatan_dihadiri_count' => fn ($query) => $this
                    ->applyActivityAreaFilter($query, $validated)
                    ->whereBetween('kegiatan_linmas.waktu_kegiatan', [$periodStartUtc, $periodEndUtc])
                    ->whereNotNull('kegiatan_linmas_personel.hadir_at'),
            ])
            ->whereHas('wilayahLinmas', function ($query) use ($validated): void {
                $query->when(
                    $validated['kecamatan_id'] ?? null,
                    fn ($areaQuery, $id) => $areaQuery->where('kecamatan_id', $id),
                )->when(
                    $validated['wilayah_linmas_id'] ?? null,
                    fn ($areaQuery, $id) => $areaQuery->whereKey($id),
                );
            })
            ->when(
                $validated['q'] ?? null,
                fn ($query, $term) => $query->where('nama', 'like', '%'.$term.'%'),
            )
            ->orderBy('nama')
            ->paginate(30)
            ->withQueryString();

        $personels->getCollection()->each(function (PersonelLinmas $personel): void {
            $assignedCount = (int) $personel->kegiatan_ditugaskan_count;
            $attendedCount = (int) $personel->kegiatan_dihadiri_count;
            $personel->setAttribute(
                'persentase_kehadiran',
                $assignedCount > 0 ? round($attendedCount / $assignedCount * 100, 1) : null,
            );
        });

        $totalAssigned = $attendanceByArea->sum('assigned_count');
        $totalAttended = $attendanceByArea->sum('attended_count');
        $totalActivities = $this->applyActivityAreaFilter(
            KegiatanLinmas::query(),
            $validated,
        )->whereBetween('waktu_kegiatan', [$periodStartUtc, $periodEndUtc])->count();
        $kecamatanId = $validated['kecamatan_id'] ?? null;

        return view('admin.linmas.evaluasi.index', [
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'wilayahOptions' => $kecamatanId
                ? WilayahLinmas::query()
                    ->where('kecamatan_id', $kecamatanId)
                    ->orderBy('jenis')
                    ->orderBy('nama')
                    ->get()
                : collect(),
            'filters' => $validated,
            'selectedMonth' => $selectedMonth,
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'personels' => $personels,
            'areaSummaries' => $areaSummaries,
            'districtSummaries' => $districtSummaries,
            'stats' => [
                'kegiatan' => $totalActivities,
                'penugasan' => $totalAssigned,
                'kehadiran' => $totalAttended,
                'persentase_kehadiran' => $totalAssigned > 0
                    ? round($totalAttended / $totalAssigned * 100, 1)
                    : null,
                'laporan_masuk' => (clone $incomingQuery)->count(),
                'laporan_selesai' => (int) $completedTotals->report_count,
                'rata_rata_durasi' => LaporanHandlingDuration::format(
                    $completedTotals->avg_handling_seconds !== null
                        ? (float) $completedTotals->avg_handling_seconds
                        : null,
                ),
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredAreaQuery(array $filters): Builder
    {
        return WilayahLinmas::query()
            ->when(
                $filters['kecamatan_id'] ?? null,
                fn ($query, $id) => $query->where('kecamatan_id', $id),
            )
            ->when(
                $filters['wilayah_linmas_id'] ?? null,
                fn ($query, $id) => $query->whereKey($id),
            );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyReportAreaFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(
                $filters['wilayah_linmas_id'] ?? null,
                fn ($builder, $id) => $builder->where('wilayah_linmas_id', $id),
            )
            ->when(
                $filters['kecamatan_id'] ?? null,
                fn ($builder, $id) => $builder->whereHas(
                    'wilayahLinmas',
                    fn ($areaQuery) => $areaQuery->where('kecamatan_id', $id),
                ),
            );
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyActivityAreaFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when(
                $filters['wilayah_linmas_id'] ?? null,
                fn ($builder, $id) => $builder->where('wilayah_linmas_id', $id),
            )
            ->when(
                $filters['kecamatan_id'] ?? null,
                fn ($builder, $id) => $builder->whereHas(
                    'wilayahLinmas',
                    fn ($areaQuery) => $areaQuery->where('kecamatan_id', $id),
                ),
            );
    }
}
