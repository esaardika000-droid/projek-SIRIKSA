<?php

namespace App\Services;

use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PetugasSatpolPp;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;

class SatpolPpMonitoringSummary
{
    /**
     * @return array{
     *     total_petugas: int,
     *     siaga: int,
     *     bertugas: int,
     *     total_pemantauan_selesai: int,
     *     total_sesuai: int,
     *     rata_rata_realisasi_menit: ?float,
     *     rata_rata_standar_menit: ?float,
     *     tingkat_kepatuhan: ?float,
     *     periode_mulai: Carbon,
     *     periode_selesai: Carbon
     * }
     */
    public function forCurrentMonth(?string $reguBidang = null): array
    {
        $timezone = 'Asia/Jakarta';
        $periodeMulai = now($timezone)->startOfMonth();
        $periodeSelesai = now($timezone)->endOfMonth();

        $petugasQuery = PetugasSatpolPp::query()
            ->when($reguBidang, fn (Builder $query) => $query->where('regu_bidang', $reguBidang));

        $pemantauan = PemantauanPetugasSatpolPp::query()
            ->whereNotNull('waktu_selesai')
            ->whereBetween('waktu_selesai', [
                $periodeMulai->copy()->utc(),
                $periodeSelesai->copy()->utc(),
            ])
            ->when($reguBidang, fn (Builder $query) => $query->whereHas(
                'petugasSatpolPp',
                fn (Builder $petugasQuery) => $petugasQuery->where('regu_bidang', $reguBidang),
            ))
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('AVG(realisasi_waktu_menit) as rata_rata_realisasi')
            ->selectRaw('AVG(standar_waktu_menit) as rata_rata_standar')
            ->selectRaw("SUM(CASE WHEN status_kepatuhan = 'sesuai' THEN 1 ELSE 0 END) as total_sesuai")
            ->first();

        $totalSelesai = (int) $pemantauan->total;

        return [
            'total_petugas' => (int) $petugasQuery->count(),
            'siaga' => (int) (clone $petugasQuery)->where('status_tugas', 'siaga')->count(),
            'bertugas' => (int) (clone $petugasQuery)->where('status_tugas', 'bertugas')->count(),
            'total_pemantauan_selesai' => $totalSelesai,
            'total_sesuai' => (int) $pemantauan->total_sesuai,
            'rata_rata_realisasi_menit' => $pemantauan->rata_rata_realisasi !== null
                ? round((float) $pemantauan->rata_rata_realisasi, 1)
                : null,
            'rata_rata_standar_menit' => $pemantauan->rata_rata_standar !== null
                ? round((float) $pemantauan->rata_rata_standar, 1)
                : null,
            'tingkat_kepatuhan' => $totalSelesai > 0
                ? round(((int) $pemantauan->total_sesuai / $totalSelesai) * 100, 1)
                : null,
            'periode_mulai' => $periodeMulai,
            'periode_selesai' => $periodeSelesai,
        ];
    }

    /**
     * @return array{
     *     groups: SupportCollection<string, SupportCollection<int, object>>,
     *     overall: SupportCollection<int, object>
     * }
     */
    public function officerPerformanceSummary(): array
    {
        $periodeMulai = now('Asia/Jakarta')->startOfMonth()->utc();
        $periodeSelesai = now('Asia/Jakarta')->endOfMonth()->utc();

        $petugas = PetugasSatpolPp::query()
            ->with([
                'pemantauans' => function (HasMany $query) use ($periodeMulai, $periodeSelesai): void {
                    $query->where(function (Builder $taskQuery) use ($periodeMulai, $periodeSelesai): void {
                        $taskQuery->where('status_tugas', '!=', 'selesai')
                            ->orWhereNull('waktu_selesai')
                            ->orWhereBetween('waktu_selesai', [$periodeMulai, $periodeSelesai]);
                    })
                        ->orderByDesc('updated_at')
                        ->orderByDesc('id')
                        ->select([
                            'id',
                            'petugas_satpol_pp_id',
                            'status_tugas',
                            'created_at',
                            'deadline_at',
                            'waktu_mulai',
                            'waktu_selesai',
                            'standar_waktu_menit',
                            'realisasi_waktu_menit',
                            'status_kepatuhan',
                            'sesuai_prosedur',
                            'prosedur_sesuai',
                            'sesuai_biaya',
                            'status_biaya',
                            'catatan',
                            'catatan_lapangan',
                            'rekomendasi_manual',
                        ]);
                },
            ])
            ->orderBy('regu_bidang')
            ->orderBy('nama')
            ->get(['id', 'nama', 'regu_bidang']);

        $overall = $petugas
            ->map(fn (PetugasSatpolPp $petugas): object => $this->summarizeOfficer($petugas))
            ->values();
        $groups = collect(PetugasSatpolPp::BIDANG_RESMI)
            ->mapWithKeys(fn (string $bidang): array => [$bidang => $overall
                ->where('regu_bidang', $bidang)
                ->values()]);
        $unmappedOfficers = $overall
            ->reject(fn (object $officer): bool => in_array(
                $officer->regu_bidang,
                PetugasSatpolPp::BIDANG_RESMI,
                true,
            ))
            ->values();

        if ($unmappedOfficers->isNotEmpty()) {
            $groups->put('Bidang belum ditentukan', $unmappedOfficers);
        }

        return [
            'groups' => $groups,
            'overall' => $overall,
        ];
    }

    /**
     * @return array{
     *     groups: SupportCollection<string, SupportCollection<int, object>>,
     *     overall: SupportCollection<int, object>
     * }
     */
    public function taskPerformanceSummary(): array
    {
        $periodeMulai = now('Asia/Jakarta')->startOfMonth()->utc();
        $periodeSelesai = now('Asia/Jakarta')->endOfMonth()->utc();

        $tasks = PemantauanPetugasSatpolPp::query()
            ->with('petugasSatpolPp')
            ->where(function (Builder $query) use ($periodeMulai, $periodeSelesai): void {
                $query->whereNull('waktu_selesai')
                    ->orWhereBetween('waktu_selesai', [$periodeMulai, $periodeSelesai]);
            })
            ->latest('waktu_mulai')
            ->orderByDesc('id')
            ->get()
            ->map(function (PemantauanPetugasSatpolPp $task): object {
                $indicator = $this->taskIndicator($task);

                return (object) [
                    'id' => (int) $task->id,
                    'petugas_nama' => $task->petugasSatpolPp->nama,
                    'regu_bidang' => $task->petugasSatpolPp->regu_bidang,
                    'jenis_layanan_tugas' => $task->jenis_layanan_tugas,
                    'status_tugas' => $task->status_tugas,
                    'standar_waktu_menit' => (int) $task->standar_waktu_menit,
                    'realisasi_waktu_menit' => $task->realisasi_waktu_menit,
                    'status_kepatuhan' => $task->status_kepatuhan,
                    'catatan_lapangan' => $task->catatan_lapangan,
                    'rekomendasi_manual' => $task->rekomendasi_manual,
                    'rekomendasi_otomatis' => $indicator['rekomendasi'],
                    'status_warna' => $indicator['status_warna'],
                    'label_indikator' => $indicator['label'],
                ];
            })
            ->values();

        $groups = collect(PetugasSatpolPp::BIDANG_RESMI)
            ->mapWithKeys(fn (string $bidang): array => [
                $bidang => $tasks
                    ->where('regu_bidang', $bidang)
                    ->values(),
            ]);

        return [
            'groups' => $groups,
            'overall' => $tasks,
        ];
    }

    private function summarizeOfficer(PetugasSatpolPp $petugas): object
    {
        $tasks = $petugas->pemantauans;
        $activeTasks = $tasks->filter(
            fn (PemantauanPetugasSatpolPp $task): bool => $task->status_tugas !== 'selesai'
                || $task->waktu_selesai === null,
        );
        $completedTasks = $tasks->reject(
            fn (PemantauanPetugasSatpolPp $task): bool => $task->status_tugas !== 'selesai'
                || $task->waktu_selesai === null,
        );
        $assessments = $tasks->mapWithKeys(
            fn (PemantauanPetugasSatpolPp $task): array => [
                $task->id => $this->taskIndicator($task),
            ],
        );
        $riskStatuses = $assessments->pluck('status_warna');
        $redTasks = $riskStatuses->filter(fn (string $status): bool => $status === 'merah')->count();
        $yellowTasks = $riskStatuses->filter(fn (string $status): bool => $status === 'kuning')->count();
        $nonCompliantTasks = $riskStatuses->filter(fn (string $status): bool => $status === 'merah')->count();
        $manualRecommendations = $tasks
            ->pluck('rekomendasi_manual')
            ->filter(fn (?string $value): bool => filled($value))
            ->unique()
            ->values();
        $manualNotes = $tasks
            ->pluck('catatan_lapangan')
            ->filter(fn (?string $value): bool => filled($value))
            ->unique()
            ->values();

        if ($redTasks > 0) {
            $statusWarna = 'merah';
            $rekomendasi = 'Lakukan evaluasi alur penindakan dan pendampingan teknis SOP; periksa tugas yang melewati tenggat atau tidak sesuai prosedur.';
        } elseif ($yellowTasks > 0) {
            $statusWarna = 'kuning';
            $rekomendasi = 'Optimalkan koordinasi lapangan agar durasi tidak melewati standar.';
        } elseif ($activeTasks->isNotEmpty()) {
            $statusWarna = 'berjalan';
            $rekomendasi = 'Tugas masih dalam batas pemantauan; perbarui progres hingga selesai.';
        } elseif ($completedTasks->isEmpty()) {
            $statusWarna = 'belum_ada_data';
            $rekomendasi = 'Belum ada tugas pada periode penilaian.';
        } else {
            $statusWarna = 'hijau';
            $rekomendasi = 'Pertahankan kecepatan respons dan kepatuhan SOP.';
        }

        return (object) [
            'petugas_id' => (int) $petugas->id,
            'nama' => $petugas->nama,
            'regu_bidang' => filled($petugas->regu_bidang) ? $petugas->regu_bidang : 'Belum ditentukan',
            'jumlah_tugas_selesai' => $completedTasks->count(),
            'jumlah_tugas_aktif' => $activeTasks->count(),
            'jumlah_tugas_tidak_sesuai' => $nonCompliantTasks,
            'jumlah_tugas_mendekati_standar' => $yellowTasks,
            'status_warna' => $statusWarna,
            'catatan_manual' => $manualNotes->last(),
            'rekomendasi_manual' => $manualRecommendations->last(),
            'rekomendasi' => $rekomendasi,
        ];
    }

    /**
     * @return array{
     *     status_warna: string,
     *     label: string,
     *     rekomendasi: string,
     *     sla_status: string,
     *     sisa_menit: ?int,
     *     melewati_tenggat: bool
     * }
     */
    public function taskIndicator(
        PemantauanPetugasSatpolPp $task,
        ?Carbon $evaluatedAt = null,
    ): array {
        $evaluatedAt ??= now();
        $standar = (int) $task->standar_waktu_menit;
        $realisasi = $task->realisasi_waktu_menit;
        $isCompleted = $task->status_tugas === 'selesai' && $task->waktu_selesai !== null;

        if ($isCompleted) {
            if (! $this->taskHasCompliantProcedureAndFee($task) || $realisasi === null || $standar <= 0) {
                return [
                    'status_warna' => 'merah',
                    'label' => 'Merah — Perlu evaluasi',
                    'rekomendasi' => 'Lakukan evaluasi alur penindakan dan pendampingan teknis SOP.',
                    ...$this->slaMetadata('selesai', null),
                ];
            }

            if ($realisasi > $standar * 1.2) {
                return [
                    'status_warna' => 'merah',
                    'label' => 'Merah — Perlu evaluasi',
                    'rekomendasi' => 'Evaluasi penyebab keterlambatan dan perbaiki alur penanganan.',
                    ...$this->slaMetadata('selesai', null),
                ];
            }

            if ($realisasi > $standar) {
                return [
                    'status_warna' => 'kuning',
                    'label' => 'Kuning — Perlu perhatian',
                    'rekomendasi' => 'Optimalkan koordinasi lapangan agar durasi tidak melewati standar.',
                    ...$this->slaMetadata('selesai', null),
                ];
            }

            return [
                'status_warna' => 'hijau',
                'label' => 'Hijau — Baik',
                'rekomendasi' => 'Pertahankan kecepatan respons dan kepatuhan SOP.',
                ...$this->slaMetadata('selesai', null),
            ];
        }

        if ($task->status_tugas === 'selesai') {
            return [
                'status_warna' => 'merah',
                'label' => 'Merah — Perlu evaluasi',
                'rekomendasi' => 'Lengkapi waktu penyelesaian dan realisasi tugas.',
                ...$this->slaMetadata('tidak_terdata', null),
            ];
        }

        if ($standar <= 0) {
            return [
                'status_warna' => 'merah',
                'label' => 'Merah — Perlu evaluasi',
                'rekomendasi' => 'Tetapkan standar waktu sebelum tugas dipantau.',
                ...$this->slaMetadata('tidak_terdata', null),
            ];
        }

        $deadline = $task->deadline_at
            ?? ($task->waktu_mulai ?? $task->created_at)?->copy()->addMinutes($standar);

        if ($deadline === null) {
            return [
                'status_warna' => 'berjalan',
                'label' => 'Berjalan',
                'rekomendasi' => 'Pastikan tenggat tugas tercatat dan perbarui progres lapangan.',
                ...$this->slaMetadata('tidak_terdata', null),
            ];
        }

        $sisaDetik = $evaluatedAt->diffInSeconds($deadline, false);
        if ($sisaDetik < 0) {
            $sisaMenit = (int) floor($sisaDetik / 60);

            return [
                'status_warna' => 'merah',
                'label' => 'Merah — Melewati tenggat',
                'rekomendasi' => 'Segera selesaikan tugas dan evaluasi penyebab keterlambatan.',
                ...$this->slaMetadata('melewati_tenggat', $sisaMenit),
            ];
        }

        if ($sisaDetik <= $standar * 60 * 0.2) {
            $sisaMenit = (int) ceil($sisaDetik / 60);

            return [
                'status_warna' => 'kuning',
                'label' => 'Kuning — Mendekati tenggat',
                'rekomendasi' => 'Optimalkan koordinasi lapangan agar tugas selesai sebelum tenggat.',
                ...$this->slaMetadata('mendekati_tenggat', $sisaMenit),
            ];
        }

        $sisaMenit = (int) ceil($sisaDetik / 60);

        return [
            'status_warna' => 'berjalan',
            'label' => 'Berjalan',
            'rekomendasi' => 'Tugas berjalan dalam batas SLA; perbarui progres secara berkala.',
            ...$this->slaMetadata('dalam_batas', $sisaMenit),
        ];
    }

    /**
     * @return array{sla_status: string, sisa_menit: ?int, melewati_tenggat: bool}
     */
    private function slaMetadata(string $status, ?int $remainingMinutes): array
    {
        return [
            'sla_status' => $status,
            'sisa_menit' => $remainingMinutes,
            'melewati_tenggat' => $status === 'melewati_tenggat',
        ];
    }

    private function taskHasCompliantProcedureAndFee(PemantauanPetugasSatpolPp $task): bool
    {
        $sesuaiProsedur = $task->sesuai_prosedur ?? $task->prosedur_sesuai;
        $sesuaiBiaya = $task->status_biaya !== null
            ? $task->status_biaya !== 'tidak_sesuai'
            : $task->sesuai_biaya;

        return $sesuaiProsedur === true && $sesuaiBiaya === true;
    }

    /**
     * @return Collection<int, PemantauanPetugasSatpolPp>
     */
    public function dashboardRows(?string $reguBidang = null, int $limit = 10): Collection
    {
        $periodeMulai = now('Asia/Jakarta')->startOfMonth()->utc();
        $periodeSelesai = now('Asia/Jakarta')->endOfMonth()->utc();

        return PemantauanPetugasSatpolPp::query()
            ->with('petugasSatpolPp')
            ->where(function (Builder $query) use ($periodeMulai, $periodeSelesai): void {
                $query->whereNull('waktu_selesai')
                    ->orWhereBetween('waktu_selesai', [$periodeMulai, $periodeSelesai]);
            })
            ->whereHas('petugasSatpolPp', fn (Builder $query) => $query->when(
                $reguBidang,
                fn (Builder $petugasQuery) => $petugasQuery->where('regu_bidang', $reguBidang),
            ))
            ->latest('waktu_mulai')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return SupportCollection<int, object>
     */
    public function serviceComplianceRows(?string $reguBidang = null): SupportCollection
    {
        $periodeMulai = now('Asia/Jakarta')->startOfMonth()->utc();
        $periodeSelesai = now('Asia/Jakarta')->endOfMonth()->utc();

        return PemantauanPetugasSatpolPp::query()
            ->whereNotNull('waktu_selesai')
            ->whereBetween('waktu_selesai', [$periodeMulai, $periodeSelesai])
            ->when($reguBidang, fn (Builder $query) => $query->whereHas(
                'petugasSatpolPp',
                fn (Builder $petugasQuery) => $petugasQuery->where('regu_bidang', $reguBidang),
            ))
            ->select('layanan_id', 'jenis_layanan_tugas')
            ->selectRaw('AVG(standar_waktu_menit) as standar_waktu_menit')
            ->selectRaw('AVG(realisasi_waktu_menit) as rata_rata_realisasi_menit')
            ->selectRaw('COUNT(*) as jumlah_layanan')
            ->selectRaw(
                "SUM(CASE WHEN status_kepatuhan = 'sesuai' AND realisasi_waktu_menit <= standar_waktu_menit THEN 0 ELSE 1 END) as jumlah_tidak_sesuai",
            )
            ->groupBy('layanan_id', 'jenis_layanan_tugas')
            ->orderBy('jenis_layanan_tugas')
            ->get()
            ->map(function (PemantauanPetugasSatpolPp $row): object {
                return (object) [
                    'nama_layanan' => $row->jenis_layanan_tugas,
                    'standar_waktu_menit' => round((float) $row->standar_waktu_menit, 1),
                    'rata_rata_realisasi_menit' => round((float) $row->rata_rata_realisasi_menit, 1),
                    'jumlah_layanan' => (int) $row->jumlah_layanan,
                    'sesuai_standar' => (int) $row->jumlah_tidak_sesuai === 0,
                ];
            });
    }
}
