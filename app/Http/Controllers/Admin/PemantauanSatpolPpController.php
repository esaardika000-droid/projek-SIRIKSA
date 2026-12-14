<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\LaporanKeamanan;
use App\Models\Layanan;
use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PetugasSatpolPp;
use App\Services\SatpolPpMonitoringSummary;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PemantauanSatpolPpController extends Controller
{
    public function index(Request $request, SatpolPpMonitoringSummary $summary): View
    {
        $reguBidangOptions = collect(PetugasSatpolPp::BIDANG_RESMI);
        $filters = $request->validate([
            'regu_bidang' => ['nullable', Rule::in($reguBidangOptions->all())],
            'status_tugas' => ['nullable', Rule::in(PetugasSatpolPp::STATUS_TUGAS)],
            'status_kepatuhan' => ['nullable', Rule::in([
                ...PemantauanPetugasSatpolPp::STATUS_KEPATUHAN,
                'belum_selesai',
            ])],
        ]);
        $reguBidang = $filters['regu_bidang'] ?? null;
        $periodeMulai = now('Asia/Jakarta')->startOfMonth()->utc();
        $periodeSelesai = now('Asia/Jakarta')->endOfMonth()->utc();

        $petugas = PetugasSatpolPp::query()
            ->withCount([
                'pemantauans as tugas_aktif_count' => fn (Builder $query) => $query
                    ->whereNull('waktu_selesai'),
                'pemantauans as tugas_selesai_count' => fn (Builder $query) => $query
                    ->whereNotNull('waktu_selesai')
                    ->whereBetween('waktu_selesai', [$periodeMulai, $periodeSelesai]),
            ])
            ->when(
                $reguBidang,
                fn (Builder $query, string $team) => $query->where('regu_bidang', $team),
            )
            ->when(
                $filters['status_tugas'] ?? null,
                fn (Builder $query, string $status) => $query->where('status_tugas', $status),
            )
            ->orderBy('nama')
            ->get();

        $pemantauans = PemantauanPetugasSatpolPp::query()
            ->with([
                'petugasSatpolPp',
                'laporan',
                'laporanKeamanan',
                'handoffs',
            ])
            ->where(function (Builder $query) use ($periodeMulai, $periodeSelesai): void {
                $query->whereNull('waktu_selesai')
                    ->orWhereBetween('waktu_selesai', [$periodeMulai, $periodeSelesai]);
            })
            ->whereHas(
                'petugasSatpolPp',
                fn (Builder $query) => $query->when(
                    $reguBidang,
                    fn (Builder $petugasQuery, string $team) => $petugasQuery->where('regu_bidang', $team),
                ),
            )
            ->when(
                ($filters['status_kepatuhan'] ?? null) === 'belum_selesai',
                fn (Builder $query) => $query->whereNull('waktu_selesai'),
            )
            ->when(
                isset($filters['status_kepatuhan'])
                    && $filters['status_kepatuhan'] !== 'belum_selesai',
                fn (Builder $query) => $query->where(
                    'status_kepatuhan',
                    $filters['status_kepatuhan'],
                ),
            )
            ->latest('waktu_mulai')
            ->paginate(25)
            ->withQueryString();
        $pemantauans->getCollection()->each(function (PemantauanPetugasSatpolPp $task) use ($summary): void {
            $task->setAttribute('performance_indicator', $summary->taskIndicator($task));
        });

        return view('admin.pemantauan-satpol-pp.index', [
            'reguBidangOptions' => $reguBidangOptions,
            'petugas' => $petugas,
            'assignablePetugas' => PetugasSatpolPp::query()
                ->whereNotNull('user_id')
                ->whereIn('status_tugas', PetugasSatpolPp::STATUS_DAPAT_DITUGASKAN)
                ->orderBy('regu_bidang')
                ->orderBy('nama')
                ->get(['id', 'nama', 'regu_bidang']),
            'layanans' => Layanan::query()
                ->where('is_active', true)
                ->whereNotNull('standar_waktu_menit')
                ->orderBy('nama_layanan')
                ->get(['id', 'nama_layanan', 'standar_waktu_menit']),
            'pemantauans' => $pemantauans,
            'stats' => $summary->forCurrentMonth($reguBidang),
            'serviceComplianceRows' => $summary->serviceComplianceRows($reguBidang),
            'officerPerformanceSummary' => $summary->officerPerformanceSummary(),
            'taskPerformanceSummary' => $summary->taskPerformanceSummary(),
            'filters' => $filters,
            'laporans' => Laporan::query()
                ->whereIn('status', Laporan::OPEN_STATUSES)
                ->latest()
                ->limit(30)
                ->get(['id', 'nomor_tiket', 'judul_laporan']),
            'laporanKeamanans' => LaporanKeamanan::query()
                ->where('status', 'baru')
                ->latest()
                ->limit(30)
                ->get(['id', 'nomor_tiket', 'jenis_kejadian']),
        ]);
    }
}
