<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbsensiLinmas;
use App\Models\Kecamatan;
use App\Models\KegiatanLinmas;
use App\Models\Laporan;
use App\Models\WilayahLinmas;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class JadwalOperasionalController extends Controller
{
    private const LEGACY_DURATION_HOURS = 2;

    public function index(Request $request): View
    {
        $filters = $request->validate([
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
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
        ]);

        $today = now(AbsensiLinmas::LOCAL_TIMEZONE);
        $startDate = $filters['dari'] ?? $filters['sampai'] ?? $today->copy()->startOfMonth()->toDateString();
        $endDate = $filters['sampai'] ?? $filters['dari'] ?? $today->copy()->endOfMonth()->toDateString();
        $periodStart = Carbon::parse($startDate, AbsensiLinmas::LOCAL_TIMEZONE)->startOfDay();
        $periodEnd = Carbon::parse($endDate, AbsensiLinmas::LOCAL_TIMEZONE)->endOfDay();
        $periodStartUtc = $periodStart->copy()->utc();
        $periodEndUtc = $periodEnd->copy()->utc();

        $kegiatanQuery = KegiatanLinmas::query()
            ->with('wilayahLinmas.kecamatan')
            ->where('waktu_kegiatan', '<=', $periodEndUtc)
            ->where(function ($query) use ($periodStartUtc): void {
                $query->where('waktu_selesai', '>=', $periodStartUtc)
                    ->orWhere(function ($legacyQuery) use ($periodStartUtc): void {
                        $legacyQuery->whereNull('waktu_selesai')
                            ->where(
                                'waktu_kegiatan',
                                '>=',
                                $periodStartUtc->copy()->subHours(self::LEGACY_DURATION_HOURS),
                            );
                    });
            });

        $reportStartBound = $periodStart->format('Y-m-d\TH:i');
        $reportEndBound = $periodEnd->format('Y-m-d\TH:i');
        $legacyReportStartBound = $periodStart->copy()
            ->subHours(self::LEGACY_DURATION_HOURS)
            ->format('Y-m-d\TH:i');

        $reportQuery = Laporan::query()
            ->with(['layanan', 'wilayahLinmas.kecamatan'])
            ->whereHas(
                'layanan',
                fn ($query) => $query->where(
                    'nama_layanan',
                    'like',
                    'Permohonan Pengamanan Kegiatan Masyarakat%',
                ),
            )
            ->where('detail_tambahan->tanggal_jam_acara', '<=', $reportEndBound)
            ->where(function ($query) use ($reportStartBound, $legacyReportStartBound): void {
                $query->where('detail_tambahan->tanggal_jam_selesai', '>=', $reportStartBound)
                    ->orWhere(function ($legacyQuery) use ($legacyReportStartBound): void {
                        $legacyQuery->whereNull('detail_tambahan->tanggal_jam_selesai')
                            ->where('detail_tambahan->tanggal_jam_acara', '>=', $legacyReportStartBound);
                    });
            });

        foreach ([$kegiatanQuery, $reportQuery] as $query) {
            $query
                ->when(
                    $filters['kecamatan_id'] ?? null,
                    fn ($builder, $id) => $builder->whereHas(
                        'wilayahLinmas',
                        fn ($wilayahQuery) => $wilayahQuery->where('kecamatan_id', $id),
                    ),
                )
                ->when(
                    $filters['wilayah_linmas_id'] ?? null,
                    fn ($builder, $id) => $builder->where('wilayah_linmas_id', $id),
                );
        }

        $events = collect();

        foreach ($kegiatanQuery->get() as $kegiatan) {
            $start = $kegiatan->waktu_kegiatan->copy()->timezone(AbsensiLinmas::LOCAL_TIMEZONE);
            $end = ($kegiatan->waktu_selesai ?? $kegiatan->waktu_kegiatan->copy()->addHours(self::LEGACY_DURATION_HOURS))
                ->timezone(AbsensiLinmas::LOCAL_TIMEZONE);

            $events->push([
                'key' => 'kegiatan-'.$kegiatan->id,
                'source' => 'kegiatan',
                'source_label' => 'Kegiatan Linmas',
                'title' => $kegiatan->nama,
                'status' => null,
                'status_label' => null,
                'wilayah_linmas_id' => $kegiatan->wilayah_linmas_id,
                'wilayah' => $kegiatan->wilayahLinmas,
                'start_at' => $start,
                'end_at' => $end,
                'estimated_end' => $kegiatan->waktu_selesai === null,
                'url' => route('admin.kegiatan-linmas.edit', $kegiatan),
            ]);
        }

        foreach ($reportQuery->get() as $laporan) {
            $start = Carbon::parse(
                $laporan->detail_tambahan['tanggal_jam_acara'],
                AbsensiLinmas::LOCAL_TIMEZONE,
            );
            $end = filled($laporan->detail_tambahan['tanggal_jam_selesai'] ?? null)
                ? Carbon::parse($laporan->detail_tambahan['tanggal_jam_selesai'], AbsensiLinmas::LOCAL_TIMEZONE)
                : $start->copy()->addHours(self::LEGACY_DURATION_HOURS);

            $events->push([
                'key' => 'laporan-'.$laporan->id,
                'source' => 'laporan',
                'source_label' => 'Permohonan pengamanan',
                'title' => $laporan->judul_laporan,
                'status' => $laporan->status,
                'status_label' => match ($laporan->status) {
                    'menunggu' => 'Menunggu',
                    'diproses' => 'Diproses',
                    'selesai' => 'Selesai',
                    'ditolak' => 'Ditolak',
                    default => $laporan->status,
                },
                'wilayah_linmas_id' => $laporan->wilayah_linmas_id,
                'wilayah' => $laporan->wilayahLinmas,
                'start_at' => $start,
                'end_at' => $end,
                'estimated_end' => blank($laporan->detail_tambahan['tanggal_jam_selesai'] ?? null),
                'url' => route('admin.laporan.show', $laporan),
            ]);
        }

        $events = $events->sortBy(fn (array $event): int => $event['start_at']->getTimestamp())->values();
        $conflictingKeys = [];

        foreach ($events->filter(
            fn (array $event): bool => $event['wilayah_linmas_id'] !== null,
        )->groupBy('wilayah_linmas_id') as $areaEvents) {
            $areaEvents = $areaEvents->values();
            $eventCount = $areaEvents->count();

            for ($index = 0; $index < $eventCount; $index++) {
                $event = $areaEvents[$index];

                for ($candidateIndex = $index + 1; $candidateIndex < $eventCount; $candidateIndex++) {
                    $candidate = $areaEvents[$candidateIndex];

                    if ($candidate['start_at']->greaterThanOrEqualTo($event['end_at'])) {
                        break;
                    }

                    if ($candidate['end_at']->greaterThan($event['start_at'])) {
                        $conflictingKeys[$event['key']] = true;
                        $conflictingKeys[$candidate['key']] = true;
                    }
                }
            }
        }

        $events = $events->map(fn (array $event): array => [
            ...$event,
            'has_conflict' => isset($conflictingKeys[$event['key']]),
        ]);

        $wilayahOptions = WilayahLinmas::query()
            ->with('kecamatan')
            ->when(
                $filters['kecamatan_id'] ?? null,
                fn ($query, $id) => $query->where('kecamatan_id', $id),
            )
            ->when(
                $filters['wilayah_linmas_id'] ?? null,
                fn ($query, $id) => $query->whereKey($id),
            )
            ->orderBy('nama')
            ->get();
        $scheduledAreaIds = $events->pluck('wilayah_linmas_id')->unique();
        $unscheduledAreas = $wilayahOptions
            ->reject(fn (WilayahLinmas $wilayah): bool => $scheduledAreaIds->contains($wilayah->id))
            ->values();

        return view('admin.jadwal-operasional.index', [
            'events' => $events,
            'conflictCount' => count($conflictingKeys),
            'unscheduledAreas' => $unscheduledAreas,
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'wilayahOptions' => isset($filters['kecamatan_id'])
                ? WilayahLinmas::query()
                    ->where('kecamatan_id', $filters['kecamatan_id'])
                    ->orderBy('jenis')
                    ->orderBy('nama')
                    ->get()
                : collect(),
            'filters' => [
                ...$filters,
                'dari' => $startDate,
                'sampai' => $endDate,
            ],
        ]);
    }
}
