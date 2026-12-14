<?php

namespace App\Http\Controllers;

use App\Models\AbsensiLinmas;
use App\Models\Kecamatan;
use App\Models\KegiatanLinmas;
use App\Models\Laporan;
use App\Models\WilayahLinmas;
use App\Services\LinmasAttendanceMapData;
use App\Services\SatpolPpMonitoringSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PublicLinmasTransparencyController extends Controller
{
    private const LEGACY_DURATION_HOURS = 2;

    private const READINESS_STATUSES = ['siaga', 'perlu_perhatian', 'belum_terdata'];

    public function index(
        Request $request,
        LinmasAttendanceMapData $attendanceMapData,
        SatpolPpMonitoringSummary $satpolPpMonitoringSummary,
    ): View {
        $validated = $request->validate([
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatans,id'],
            'status_kesiapsiagaan' => ['nullable', Rule::in(self::READINESS_STATUSES)],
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
        } elseif (filled($validated['dari'] ?? null) || filled($validated['sampai'] ?? null)) {
            $startDate = $validated['dari'] ?? $validated['sampai'];
            $endDate = $validated['sampai'] ?? $validated['dari'];
            $periodStart = Carbon::parse($startDate, $timezone)->startOfDay();
            $periodEnd = Carbon::parse($endDate, $timezone)->endOfDay();
        } else {
            $selectedMonth = now($timezone)->format('Y-m');
            $periodStart = Carbon::createFromFormat('Y-m-d', $selectedMonth.'-01', $timezone)->startOfDay();
            $periodEnd = $periodStart->copy()->endOfMonth()->endOfDay();
        }

        $periodStartUtc = $periodStart->copy()->utc();
        $periodEndUtc = $periodEnd->copy()->utc();
        $attendanceMap = $attendanceMapData->forFilters($validated, $periodStart, $periodEnd);
        $readinessWeekStart = now($timezone)->startOfWeek(Carbon::MONDAY);
        $readinessWeekEnd = $readinessWeekStart->copy()->endOfWeek(Carbon::SUNDAY);
        $readinessAreas = $this->readinessAreas($validated, $readinessWeekStart, $readinessWeekEnd);
        $filteredAreaIds = $this->filteredAreaQuery($validated)->pluck('id');
        $reportAreaFilter = fn (Builder $query): Builder => $this->applyReportAreaFilter($query, $validated);

        $attendanceByArea = AbsensiLinmas::query()
            ->whereIn('wilayah_linmas_id', $filteredAreaIds)
            ->whereBetween('waktu_absen', [$periodStartUtc, $periodEndUtc])
            ->select('wilayah_linmas_id', 'jenis_absensi')
            ->selectRaw('COUNT(*) as record_count')
            ->groupBy('wilayah_linmas_id', 'jenis_absensi')
            ->get()
            ->groupBy('wilayah_linmas_id');

        $activityAttendanceByArea = DB::table('kegiatan_linmas_personel')
            ->join(
                'kegiatan_linmas',
                'kegiatan_linmas.id',
                '=',
                'kegiatan_linmas_personel.kegiatan_linmas_id',
            )
            ->whereIn('kegiatan_linmas.wilayah_linmas_id', $filteredAreaIds)
            ->whereBetween('kegiatan_linmas.waktu_kegiatan', [$periodStartUtc, $periodEndUtc])
            ->select('kegiatan_linmas.wilayah_linmas_id')
            ->selectRaw('COUNT(*) as assigned_count')
            ->selectRaw('SUM(CASE WHEN kegiatan_linmas_personel.hadir_at IS NOT NULL THEN 1 ELSE 0 END) as attended_count')
            ->groupBy('kegiatan_linmas.wilayah_linmas_id')
            ->get()
            ->keyBy('wilayah_linmas_id');

        $incomingByArea = $reportAreaFilter(Laporan::query())
            ->whereBetween('created_at', [$periodStartUtc, $periodEndUtc])
            ->select('wilayah_linmas_id')
            ->selectRaw('COUNT(*) as report_count')
            ->groupBy('wilayah_linmas_id')
            ->get()
            ->keyBy('wilayah_linmas_id');
        $durationExpression = LaporanHandlingDuration::sqlExpression();
        $completedByArea = $reportAreaFilter(Laporan::query())
            ->where('status', 'selesai')
            ->whereNotNull('completed_at')
            ->whereBetween('completed_at', [$periodStartUtc, $periodEndUtc])
            ->select('wilayah_linmas_id')
            ->selectRaw('COUNT(*) as report_count')
            ->selectRaw("AVG({$durationExpression}) as avg_handling_seconds")
            ->groupBy('wilayah_linmas_id')
            ->get()
            ->keyBy('wilayah_linmas_id');
        $overdueByArea = $reportAreaFilter(Laporan::query())
            ->overdueForSla()
            ->select('wilayah_linmas_id')
            ->selectRaw('COUNT(*) as report_count')
            ->groupBy('wilayah_linmas_id')
            ->get()
            ->keyBy('wilayah_linmas_id');

        $activities = $this->scheduledActivities($validated, $periodStartUtc, $periodEndUtc);
        $securityRequests = $this->scheduledSecurityRequests($validated, $periodStart, $periodEnd);
        $events = $this->publicEvents($activities, $securityRequests);
        $eventAreaIds = $activities->pluck('wilayah_linmas_id')
            ->merge($securityRequests->pluck('wilayah_linmas_id'))
            ->filter()
            ->unique();
        $areaIds = collect()
            ->merge($attendanceByArea->keys())
            ->merge($activityAttendanceByArea->keys())
            ->merge($incomingByArea->keys())
            ->merge($completedByArea->keys())
            ->merge($overdueByArea->keys())
            ->merge($eventAreaIds)
            ->filter()
            ->unique()
            ->values();
        $areas = $this->areaLabels($areaIds);

        $absensiSummaries = $attendanceByArea
            ->map(function (Collection $records, int|string $areaId) use ($areas): array {
                $counts = $records->keyBy('jenis_absensi');
                $masuk = (int) ($counts->get('masuk')->record_count ?? 0);
                $pulang = (int) ($counts->get('pulang')->record_count ?? 0);
                $patroli = (int) ($counts->get('patroli')->record_count ?? 0);

                return [
                    ...$areas->get($areaId),
                    'masuk' => $masuk,
                    'pulang' => $pulang,
                    'patroli' => $patroli,
                    'total' => $masuk + $pulang + $patroli,
                ];
            })
            ->sortBy(fn (array $summary): string => $summary['kecamatan'].' '.$summary['wilayah'])
            ->values();

        $activityAttendanceSummaries = $activityAttendanceByArea
            ->map(function (object $summary, int|string $areaId) use ($areas): array {
                $assigned = (int) $summary->assigned_count;
                $attended = (int) $summary->attended_count;

                return [
                    ...$areas->get($areaId),
                    'ditugaskan' => $assigned,
                    'hadir' => $attended,
                    'persentase' => $assigned > 0 ? round($attended / $assigned * 100, 1) : null,
                ];
            })
            ->sortBy(fn (array $summary): string => $summary['kecamatan'].' '.$summary['wilayah'])
            ->values();

        $areaSummaries = $areaIds
            ->map(function (int|string $areaId) use (
                $areas,
                $incomingByArea,
                $completedByArea,
                $overdueByArea,
                $activityAttendanceByArea,
            ): array {
                $completed = $completedByArea->get($areaId);
                $activityAttendance = $activityAttendanceByArea->get($areaId);
                $assigned = (int) ($activityAttendance->assigned_count ?? 0);
                $attended = (int) ($activityAttendance->attended_count ?? 0);
                $averageSeconds = $completed?->avg_handling_seconds !== null
                    ? (float) $completed->avg_handling_seconds
                    : null;

                return [
                    ...$areas->get($areaId),
                    'laporan_masuk' => (int) ($incomingByArea->get($areaId)->report_count ?? 0),
                    'laporan_selesai' => (int) ($completed->report_count ?? 0),
                    'rata_rata_detik' => $averageSeconds,
                    'rata_rata_durasi' => LaporanHandlingDuration::format($averageSeconds),
                    'melewati_sla' => (int) ($overdueByArea->get($areaId)->report_count ?? 0),
                    'personel_ditugaskan' => $assigned,
                    'personel_hadir' => $attended,
                    'persentase_kehadiran' => $assigned > 0
                        ? round($attended / $assigned * 100, 1)
                        : null,
                ];
            })
            ->sortBy(fn (array $summary): string => $summary['kecamatan'].' '.$summary['wilayah'])
            ->values();

        $districtSummaries = $areaSummaries
            ->groupBy('kecamatan_id')
            ->map(function (Collection $summaries): array {
                $completedCount = $summaries->sum('laporan_selesai');
                $weightedSeconds = $summaries->sum(
                    fn (array $summary): float => ($summary['rata_rata_detik'] ?? 0)
                        * $summary['laporan_selesai'],
                );
                $assigned = $summaries->sum('personel_ditugaskan');
                $attended = $summaries->sum('personel_hadir');

                return [
                    'kecamatan_id' => $summaries->first()['kecamatan_id'],
                    'kecamatan' => $summaries->first()['kecamatan'],
                    'laporan_masuk' => $summaries->sum('laporan_masuk'),
                    'laporan_selesai' => $completedCount,
                    'rata_rata_durasi' => LaporanHandlingDuration::format(
                        $completedCount > 0 ? $weightedSeconds / $completedCount : null,
                    ),
                    'melewati_sla' => $summaries->sum('melewati_sla'),
                    'personel_ditugaskan' => $assigned,
                    'personel_hadir' => $attended,
                    'persentase_kehadiran' => $assigned > 0
                        ? round($attended / $assigned * 100, 1)
                        : null,
                ];
            })
            ->values();

        $totalAssigned = $activityAttendanceByArea->sum('assigned_count');
        $totalAttended = $activityAttendanceByArea->sum('attended_count');
        $totalCompleted = $completedByArea->sum('report_count');
        $totalAverageSeconds = $totalCompleted > 0
            ? $completedByArea->sum(
                fn (object $summary): float => (float) $summary->avg_handling_seconds
                    * (int) $summary->report_count,
            ) / $totalCompleted
            : null;

        return view('public.linmas-transparency.index', [
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(['id', 'nama']),
            'wilayahOptions' => isset($validated['kecamatan_id'])
                ? WilayahLinmas::query()
                    ->where('kecamatan_id', $validated['kecamatan_id'])
                    ->orderBy('jenis')
                    ->orderBy('nama')
                    ->get(['id', 'kecamatan_id', 'nama', 'jenis'])
                : collect(),
            'filters' => [
                ...$validated,
                'bulan' => $selectedMonth,
                'dari' => $periodStart->toDateString(),
                'sampai' => $periodEnd->toDateString(),
            ],
            'periodStart' => $periodStart,
            'periodEnd' => $periodEnd,
            'readinessWeekStart' => $readinessWeekStart,
            'readinessWeekEnd' => $readinessWeekEnd,
            'readinessAreas' => $readinessAreas,
            'attendanceMap' => $attendanceMap,
            'satpolPpSummary' => $satpolPpMonitoringSummary->forCurrentMonth(),
            'absensiSummaries' => $absensiSummaries,
            'activityAttendanceSummaries' => $activityAttendanceSummaries,
            'events' => $events,
            'areaSummaries' => $areaSummaries,
            'districtSummaries' => $districtSummaries,
            'stats' => [
                'absensi_qr' => $absensiSummaries->sum('total'),
                'kegiatan' => $activities->count(),
                'personel_ditugaskan' => $totalAssigned,
                'personel_hadir' => $totalAttended,
                'persentase_kehadiran' => $totalAssigned > 0
                    ? round($totalAttended / $totalAssigned * 100, 1)
                    : null,
                'laporan_masuk' => $incomingByArea->sum('report_count'),
                'laporan_selesai' => $totalCompleted,
                'rata_rata_durasi' => LaporanHandlingDuration::format($totalAverageSeconds),
                'melewati_sla' => $overdueByArea->sum('report_count'),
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
     * @return Collection<int, array{
     *     kecamatan: string,
     *     wilayah: string,
     *     jenis: string,
     *     personel_aktif: int,
     *     jadwal_minggu_ini: int,
     *     status: string
     * }>
     */
    private function readinessAreas(array $filters, Carbon $weekStart, Carbon $weekEnd): Collection
    {
        $areas = WilayahLinmas::query()
            ->select('id', 'kecamatan_id', 'nama', 'jenis')
            ->with('kecamatan:id,nama')
            ->withCount([
                'personelLinmas as active_personnel_count' => fn (Builder $query): Builder => $query
                    ->where('status', 'aktif'),
            ])
            ->when(
                $filters['kecamatan_id'] ?? null,
                fn (Builder $query, int $kecamatanId): Builder => $query
                    ->where('kecamatan_id', $kecamatanId),
            )
            ->orderBy('nama')
            ->get();

        $areaIds = $areas->modelKeys();
        $weekStartUtc = $weekStart->copy()->utc();
        $weekEndUtc = $weekEnd->copy()->utc();

        $activityCounts = KegiatanLinmas::query()
            ->whereIn('wilayah_linmas_id', $areaIds)
            ->where('waktu_kegiatan', '<=', $weekEndUtc)
            ->where(function (Builder $query) use ($weekStartUtc): void {
                $query->where('waktu_selesai', '>=', $weekStartUtc)
                    ->orWhere(function (Builder $legacyQuery) use ($weekStartUtc): void {
                        $legacyQuery->whereNull('waktu_selesai')
                            ->where(
                                'waktu_kegiatan',
                                '>=',
                                $weekStartUtc->copy()->subHours(self::LEGACY_DURATION_HOURS),
                            );
                    });
            })
            ->select('wilayah_linmas_id')
            ->selectRaw('COUNT(*) as schedule_count')
            ->groupBy('wilayah_linmas_id')
            ->pluck('schedule_count', 'wilayah_linmas_id');

        $weekStartLocal = $weekStart->format('Y-m-d\TH:i');
        $weekEndLocal = $weekEnd->format('Y-m-d\TH:i');
        $legacyStartLocal = $weekStart->copy()
            ->subHours(self::LEGACY_DURATION_HOURS)
            ->format('Y-m-d\TH:i');
        $securityRequestCounts = Laporan::query()
            ->whereIn('wilayah_linmas_id', $areaIds)
            ->whereIn('status', ['diproses', 'selesai'])
            ->whereHas(
                'layanan',
                fn (Builder $query): Builder => $query->where(
                    'nama_layanan',
                    'like',
                    'Permohonan Pengamanan Kegiatan Masyarakat%',
                ),
            )
            ->where('detail_tambahan->tanggal_jam_acara', '<=', $weekEndLocal)
            ->where(function (Builder $query) use ($weekStartLocal, $legacyStartLocal): void {
                $query->where('detail_tambahan->tanggal_jam_selesai', '>=', $weekStartLocal)
                    ->orWhere(function (Builder $legacyQuery) use ($legacyStartLocal): void {
                        $legacyQuery->whereNull('detail_tambahan->tanggal_jam_selesai')
                            ->where('detail_tambahan->tanggal_jam_acara', '>=', $legacyStartLocal);
                    });
            })
            ->select('wilayah_linmas_id')
            ->selectRaw('COUNT(*) as schedule_count')
            ->groupBy('wilayah_linmas_id')
            ->pluck('schedule_count', 'wilayah_linmas_id');

        return $areas
            ->map(function (WilayahLinmas $area) use ($activityCounts, $securityRequestCounts): array {
                $activePersonnelCount = (int) $area->active_personnel_count;
                $scheduleCount = (int) ($activityCounts->get($area->id, 0)
                    + $securityRequestCounts->get($area->id, 0));
                $status = match (true) {
                    $activePersonnelCount === 0 => 'belum_terdata',
                    $scheduleCount === 0 => 'perlu_perhatian',
                    default => 'siaga',
                };

                return [
                    'kecamatan' => $area->kecamatan->nama,
                    'wilayah' => $area->nama,
                    'jenis' => $area->jenis,
                    'personel_aktif' => $activePersonnelCount,
                    'jadwal_minggu_ini' => $scheduleCount,
                    'status' => $status,
                ];
            })
            ->when(
                $filters['status_kesiapsiagaan'] ?? null,
                fn (Collection $areas, string $status): Collection => $areas
                    ->where('status', $status),
            )
            ->values();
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
    private function scheduledActivities(array $filters, Carbon $periodStart, Carbon $periodEnd): Collection
    {
        return KegiatanLinmas::query()
            ->whereIn('wilayah_linmas_id', $this->filteredAreaQuery($filters)->pluck('id'))
            ->where('waktu_kegiatan', '<=', $periodEnd)
            ->where(function (Builder $query) use ($periodStart): void {
                $query->where('waktu_selesai', '>=', $periodStart)
                    ->orWhere(function (Builder $legacyQuery) use ($periodStart): void {
                        $legacyQuery->whereNull('waktu_selesai')
                            ->where(
                                'waktu_kegiatan',
                                '>=',
                                $periodStart->copy()->subHours(self::LEGACY_DURATION_HOURS),
                            );
                    });
            })
            ->orderBy('waktu_kegiatan')
            ->get(['id', 'wilayah_linmas_id', 'nama', 'waktu_kegiatan', 'waktu_selesai']);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function scheduledSecurityRequests(array $filters, Carbon $periodStart, Carbon $periodEnd): Collection
    {
        $startBound = $periodStart->format('Y-m-d\TH:i');
        $endBound = $periodEnd->format('Y-m-d\TH:i');
        $legacyStartBound = $periodStart->copy()
            ->subHours(self::LEGACY_DURATION_HOURS)
            ->format('Y-m-d\TH:i');

        return $this->applyReportAreaFilter(
            Laporan::query()
                ->whereHas(
                    'layanan',
                    fn (Builder $query) => $query->where(
                        'nama_layanan',
                        'like',
                        'Permohonan Pengamanan Kegiatan Masyarakat%',
                    ),
                )
                ->whereIn('status', ['diproses', 'selesai'])
                ->where('detail_tambahan->tanggal_jam_acara', '<=', $endBound)
                ->where(function (Builder $query) use ($startBound, $legacyStartBound): void {
                    $query->where('detail_tambahan->tanggal_jam_selesai', '>=', $startBound)
                        ->orWhere(function (Builder $legacyQuery) use ($legacyStartBound): void {
                            $legacyQuery->whereNull('detail_tambahan->tanggal_jam_selesai')
                                ->where('detail_tambahan->tanggal_jam_acara', '>=', $legacyStartBound);
                        });
                }),
            $filters,
        )
            ->orderBy('id')
            ->get([
                'id',
                'wilayah_linmas_id',
                'layanan_id',
                'judul_laporan',
                'status',
                'detail_tambahan',
            ]);
    }

    private function publicEvents(Collection $activities, Collection $securityRequests): Collection
    {
        $events = collect();

        foreach ($activities as $activity) {
            $start = $activity->waktu_kegiatan->copy()->timezone(AbsensiLinmas::LOCAL_TIMEZONE);
            $end = ($activity->waktu_selesai
                ?? $activity->waktu_kegiatan->copy()->addHours(self::LEGACY_DURATION_HOURS))
                ->timezone(AbsensiLinmas::LOCAL_TIMEZONE);

            $events->push([
                'wilayah_linmas_id' => $activity->wilayah_linmas_id,
                'source' => 'kegiatan',
                'type' => 'Kegiatan Linmas',
                'title' => $activity->nama,
                'status' => $this->activityStatus($start, $end),
                'start_at' => $start,
                'end_at' => $end,
            ]);
        }

        foreach ($securityRequests as $request) {
            $details = $request->detail_tambahan ?? [];
            $start = Carbon::parse($details['tanggal_jam_acara'], AbsensiLinmas::LOCAL_TIMEZONE);
            $end = filled($details['tanggal_jam_selesai'] ?? null)
                ? Carbon::parse($details['tanggal_jam_selesai'], AbsensiLinmas::LOCAL_TIMEZONE)
                : $start->copy()->addHours(self::LEGACY_DURATION_HOURS);

            $events->push([
                'wilayah_linmas_id' => $request->wilayah_linmas_id,
                'source' => 'permohonan',
                'type' => filled($details['jenis_kegiatan'] ?? null)
                    ? $details['jenis_kegiatan']
                    : 'Permohonan pengamanan',
                'title' => $request->judul_laporan,
                'status' => $request->status === 'diproses' ? 'Diproses' : 'Selesai',
                'start_at' => $start,
                'end_at' => $end,
            ]);
        }

        $areaLabels = $this->areaLabels($events->pluck('wilayah_linmas_id')->filter()->unique());

        return $events
            ->map(function (array $event) use ($areaLabels): array {
                $area = $areaLabels->get($event['wilayah_linmas_id']);

                return [
                    'source' => $event['source'],
                    'type' => $event['type'],
                    'title' => $event['title'],
                    'status' => $event['status'],
                    'start_at' => $event['start_at'],
                    'end_at' => $event['end_at'],
                    'wilayah' => $area['wilayah'] ?? 'Wilayah belum tersedia',
                    'kecamatan' => $area['kecamatan'] ?? 'Kecamatan belum tersedia',
                ];
            })
            ->sortBy(fn (array $event): int => $event['start_at']->getTimestamp())
            ->values();
    }

    private function activityStatus(Carbon $start, Carbon $end): string
    {
        $now = now(AbsensiLinmas::LOCAL_TIMEZONE);

        return $start->greaterThan($now)
            ? 'Terjadwal'
            : ($end->greaterThanOrEqualTo($now) ? 'Berlangsung' : 'Selesai');
    }

    /**
     * @param  Collection<int, int|string>  $areaIds
     * @return Collection<int, array{kecamatan_id: int, kecamatan: string, wilayah: string}>
     */
    private function areaLabels(Collection $areaIds): Collection
    {
        if ($areaIds->isEmpty()) {
            return collect();
        }

        return WilayahLinmas::query()
            ->with('kecamatan:id,nama')
            ->whereIn('id', $areaIds)
            ->get(['id', 'kecamatan_id', 'nama'])
            ->mapWithKeys(fn (WilayahLinmas $wilayah): array => [
                $wilayah->id => [
                    'kecamatan_id' => $wilayah->kecamatan_id,
                    'kecamatan' => $wilayah->kecamatan?->nama ?? 'Kecamatan belum tersedia',
                    'wilayah' => $wilayah->nama,
                ],
            ]);
    }
}
