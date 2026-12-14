<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Layanan;
use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PetugasSatpolPp;
use App\Services\PetugasSatpolPpTaskHandoff;
use App\Services\PetugasSatpolPpTaskProgressHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PemantauanPetugasSatpolPpController extends Controller
{
    public function edit(
        Request $request,
        PemantauanPetugasSatpolPp $pemantauanPetugasSatpolPp,
    ): View {
        $pemantauanPetugasSatpolPp->load('petugasSatpolPp');

        return view('admin.pemantauan-satpol-pp.edit', [
            'pemantauan' => $pemantauanPetugasSatpolPp,
            'petugasOptions' => PetugasSatpolPp::query()
                ->where(function ($query) use ($pemantauanPetugasSatpolPp): void {
                    $query->whereNotNull('user_id')
                        ->whereIn('status_tugas', PetugasSatpolPp::STATUS_DAPAT_DITUGASKAN)
                        ->orWhereKey($pemantauanPetugasSatpolPp->petugas_satpol_pp_id);
                })
                ->orderBy('regu_bidang')
                ->orderBy('nama')
                ->get(['id', 'nama', 'regu_bidang', 'status_tugas']),
            'returnFilters' => $request->only([
                'regu_bidang',
                'status_tugas',
                'status_kepatuhan',
            ]),
        ]);
    }

    public function update(
        Request $request,
        PemantauanPetugasSatpolPp $pemantauanPetugasSatpolPp,
        PetugasSatpolPpTaskHandoff $handoff,
        PetugasSatpolPpTaskProgressHistory $history,
    ): RedirectResponse {
        $validated = $request->validate([
            'petugas_satpol_pp_id' => ['required', 'integer', 'exists:petugas_satpol_pps,id'],
            'jenis_layanan_tugas' => ['required', 'string', 'max:255'],
            'status_tugas' => ['required', Rule::in(PemantauanPetugasSatpolPp::STATUS_TUGAS)],
            'waktu_mulai' => [
                'nullable',
                'date',
                Rule::requiredIf(in_array(
                    $request->input('status_tugas'),
                    ['bertugas', 'selesai'],
                    true,
                )),
            ],
            'waktu_selesai' => [
                'nullable',
                'date',
                'after:waktu_mulai',
                Rule::requiredIf($request->input('status_tugas') === 'selesai'),
            ],
            'standar_waktu_menit' => ['required', 'integer', 'between:1,10080'],
            'realisasi_waktu_menit' => [
                'nullable',
                'integer',
                'between:1,10080',
                Rule::requiredIf($request->input('status_tugas') === 'selesai'),
            ],
            'sesuai_prosedur' => ['required', 'boolean'],
            'status_biaya' => ['required', Rule::in(PemantauanPetugasSatpolPp::STATUS_BIAYA)],
            'status_kepatuhan' => ['required', Rule::in(['sesuai', 'tidak_sesuai', 'belum_selesai'])],
            'catatan' => ['nullable', 'string', 'max:5000'],
            'rekomendasi_manual' => ['nullable', 'string', 'max:5000'],
            'catatan_serah_terima' => ['nullable', 'string', 'max:2000'],
            'return_filters' => ['nullable', 'array'],
            'return_filters.regu_bidang' => ['nullable', Rule::in(PetugasSatpolPp::BIDANG_RESMI)],
            'return_filters.status_tugas' => ['nullable', Rule::in(PetugasSatpolPp::STATUS_TUGAS)],
            'return_filters.status_kepatuhan' => ['nullable', Rule::in([
                ...PemantauanPetugasSatpolPp::STATUS_KEPATUHAN,
                'belum_selesai',
            ])],
        ], [
            'standar_waktu_menit.between' => 'Standar waktu harus antara 1 menit dan 7 hari.',
            'realisasi_waktu_menit.between' => 'Realisasi waktu harus antara 1 menit dan 7 hari.',
            'waktu_selesai.after' => 'Waktu selesai harus setelah waktu mulai.',
        ]);

        $isComplete = $validated['status_tugas'] === 'selesai';
        $realisasi = $validated['realisasi_waktu_menit'] ?? null;
        $isCompliant = $validated['status_kepatuhan'] === 'sesuai';
        $meetsRequirements = (int) ($realisasi ?? 0) <= (int) $validated['standar_waktu_menit']
            && (bool) $validated['sesuai_prosedur']
            && $validated['status_biaya'] !== 'tidak_sesuai';

        if ($isComplete && $validated['status_kepatuhan'] === 'belum_selesai') {
            throw ValidationException::withMessages([
                'status_kepatuhan' => 'Tugas selesai harus berstatus sesuai standar atau perlu evaluasi.',
            ]);
        }

        if (! $isComplete && $validated['status_kepatuhan'] !== 'belum_selesai') {
            throw ValidationException::withMessages([
                'status_kepatuhan' => 'Tugas yang belum selesai harus berstatus Belum Selesai.',
            ]);
        }

        if ($validated['status_tugas'] === 'siaga'
            && (filled($validated['waktu_mulai'] ?? null)
                || filled($validated['waktu_selesai'] ?? null)
                || filled($realisasi))) {
            throw ValidationException::withMessages([
                'status_tugas' => 'Tugas siaga belum boleh memiliki waktu mulai, selesai, atau realisasi.',
            ]);
        }

        if (! $isComplete && (filled($validated['waktu_selesai'] ?? null) || filled($realisasi))) {
            throw ValidationException::withMessages([
                'status_tugas' => 'Waktu selesai dan realisasi hanya dapat diisi untuk tugas yang selesai.',
            ]);
        }

        if ($isCompliant && ! $meetsRequirements) {
            throw ValidationException::withMessages([
                'status_kepatuhan' => 'Tugas yang melampaui standar atau tidak memenuhi prosedur/biaya tidak dapat ditandai sesuai.',
            ]);
        }

        DB::transaction(function () use (
            $validated,
            $pemantauanPetugasSatpolPp,
            $request,
            $handoff,
            $isComplete,
            $realisasi,
            $isCompliant,
            $history,
        ): void {
            $task = PemantauanPetugasSatpolPp::query()
                ->whereKey($pemantauanPetugasSatpolPp->id)
                ->lockForUpdate()
                ->firstOrFail();
            $before = $history->snapshot($task);

            if ($task->status_tugas === 'selesai' && $validated['status_tugas'] !== 'selesai') {
                throw ValidationException::withMessages([
                    'status_tugas' => 'Tugas yang sudah selesai tidak dapat dibuka kembali.',
                ]);
            }

            if ($task->status_tugas === 'bertugas' && $validated['status_tugas'] === 'siaga') {
                throw ValidationException::withMessages([
                    'status_tugas' => 'Tugas yang sudah dimulai tidak dapat dikembalikan ke status siaga.',
                ]);
            }

            $currentPetugas = PetugasSatpolPp::query()
                ->whereKey($task->petugas_satpol_pp_id)
                ->lockForUpdate()
                ->firstOrFail();
            $selectedPetugasId = (int) $validated['petugas_satpol_pp_id'];

            if ($selectedPetugasId !== $currentPetugas->id) {
                $targetPetugas = PetugasSatpolPp::query()
                    ->whereKey($selectedPetugasId)
                    ->whereNotNull('user_id')
                    ->whereIn('status_tugas', PetugasSatpolPp::STATUS_DAPAT_DITUGASKAN)
                    ->lockForUpdate()
                    ->first();

                if ($targetPetugas === null) {
                    throw ValidationException::withMessages([
                        'petugas_satpol_pp_id' => 'Petugas pengganti harus memiliki akun dan berstatus siaga atau bertugas.',
                    ]);
                }
            }

            $waktuMulai = filled($validated['waktu_mulai'] ?? null)
                ? Carbon::parse($validated['waktu_mulai'], 'Asia/Jakarta')->utc()
                : null;
            $waktuSelesai = filled($validated['waktu_selesai'] ?? null)
                ? Carbon::parse($validated['waktu_selesai'], 'Asia/Jakarta')->utc()
                : null;
            $statusKepatuhan = $isComplete
                ? ($isCompliant ? 'sesuai' : 'tidak_sesuai')
                : null;
            $sesuaiBiaya = $validated['status_biaya'] !== 'tidak_sesuai';
            $durasiServerMenit = $isComplete && $waktuMulai !== null && $waktuSelesai !== null
                ? (int) ceil(
                    ($waktuSelesai->getTimestamp() - $waktuMulai->getTimestamp()) / 60,
                )
                : null;

            $task->forceFill([
                'jenis_layanan_tugas' => $validated['jenis_layanan_tugas'],
                'status_tugas' => $validated['status_tugas'],
                'waktu_mulai' => $waktuMulai,
                'waktu_selesai' => $waktuSelesai,
                'standar_waktu_menit' => $validated['standar_waktu_menit'],
                'realisasi_waktu_menit' => $realisasi,
                'realisasi_durasi_menit' => $durasiServerMenit,
                'sesuai_prosedur' => $validated['sesuai_prosedur'],
                'prosedur_sesuai' => $validated['sesuai_prosedur'],
                'sesuai_biaya' => $sesuaiBiaya,
                'status_biaya' => $validated['status_biaya'],
                'status_kepatuhan' => $statusKepatuhan,
                'catatan' => $validated['catatan'] ?? null,
                'rekomendasi_manual' => array_key_exists('rekomendasi_manual', $validated)
                    ? $validated['rekomendasi_manual']
                    : $task->rekomendasi_manual,
            ])->save();

            if ($selectedPetugasId !== $currentPetugas->id) {
                $handoff->transfer(
                    $task->id,
                    $selectedPetugasId,
                    $request->user(),
                    $validated['catatan_serah_terima'] ?? null,
                    allowCompleted: $isComplete,
                );
            } else {
                $this->synchronizePetugasStatus($currentPetugas);
            }

            $history->record(
                $task,
                (int) $request->user()->id,
                'admin_updated',
                $before,
            );
        });

        $returnFilters = array_filter(
            $validated['return_filters'] ?? [],
            fn (mixed $value): bool => filled($value),
        );

        return redirect()->route('admin.pemantauan-satpol-pp.index', $returnFilters)
            ->with('success', 'Perubahan tugas dan status kepatuhan berhasil disimpan.');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'petugas_satpol_pp_id' => ['required', 'integer', 'exists:petugas_satpol_pps,id'],
            'laporan_id' => ['nullable', 'integer', 'exists:laporans,id'],
            'laporan_keamanan_id' => ['nullable', 'integer', 'exists:laporan_keamanans,id'],
            'jenis_layanan_tugas' => ['required', 'string', 'max:255'],
            'waktu_mulai' => ['required', 'date'],
            'waktu_selesai' => ['nullable', 'date', 'after:waktu_mulai'],
            'standar_waktu_menit' => ['required', 'integer', 'between:1,10080'],
            'sesuai_prosedur' => ['required', 'boolean'],
            'status_biaya' => ['required', 'in:gratis,sesuai_standar,tidak_sesuai'],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ], [
            'standar_waktu_menit.between' => 'Standar waktu harus antara 1 menit dan 7 hari.',
            'waktu_selesai.after' => 'Waktu selesai harus setelah waktu mulai.',
        ]);

        if (filled($validated['laporan_id'] ?? null)
            && filled($validated['laporan_keamanan_id'] ?? null)) {
            throw ValidationException::withMessages([
                'laporan_id' => 'Pilih laporan pelayanan atau laporan keamanan, bukan keduanya.',
            ]);
        }

        $validated['prosedur_sesuai'] = $validated['sesuai_prosedur'];
        $validated['sesuai_biaya'] = in_array(
            $validated['status_biaya'],
            PemantauanPetugasSatpolPp::STATUS_BIAYA,
            true,
        ) && $validated['status_biaya'] !== 'tidak_sesuai';

        $waktuMulai = Carbon::parse($validated['waktu_mulai'], 'Asia/Jakarta')->utc();
        $waktuSelesai = filled($validated['waktu_selesai'] ?? null)
            ? Carbon::parse($validated['waktu_selesai'], 'Asia/Jakarta')->utc()
            : null;
        unset($validated['waktu_mulai'], $validated['waktu_selesai']);

        $pemantauan = PemantauanPetugasSatpolPp::query()->create([
            ...$validated,
            'waktu_mulai' => $waktuMulai,
            'status_tugas' => $waktuSelesai === null ? 'bertugas' : 'selesai',
        ]);

        if ($waktuSelesai !== null) {
            $pemantauan->selesaikan($waktuSelesai);
        }

        $petugas = PetugasSatpolPp::query()->findOrFail($validated['petugas_satpol_pp_id']);
        if ($petugas->status_tugas !== 'nonaktif') {
            $petugas->update([
                'status_tugas' => $waktuSelesai === null
                    || $petugas->pemantauans()->where('status_tugas', 'bertugas')->exists()
                        ? 'bertugas'
                        : 'siaga',
            ]);
        }

        return redirect()->route('admin.pemantauan-satpol-pp.index')
            ->with('success', $waktuSelesai
                ? 'Log pemantauan tersimpan dan status kepatuhan dihitung otomatis.'
                : 'Tugas pemantauan aktif berhasil dicatat.');
    }

    public function complete(
        Request $request,
        PemantauanPetugasSatpolPp $pemantauanPetugasSatpolPp,
        PetugasSatpolPpTaskProgressHistory $history,
    ): RedirectResponse {
        DB::transaction(function () use (
            $request,
            $pemantauanPetugasSatpolPp,
            $history,
        ): void {
            $task = PemantauanPetugasSatpolPp::query()
                ->whereKey($pemantauanPetugasSatpolPp->id)
                ->lockForUpdate()
                ->firstOrFail();
            $before = $history->snapshot($task);
            $task->selesaikan(now('Asia/Jakarta')->utc());
            $history->record(
                $task,
                (int) $request->user()->id,
                'completed',
                $before,
            );

            $petugas = $task->petugasSatpolPp;
            if ($petugas->status_tugas !== 'nonaktif'
                && ! $petugas->pemantauans()->where('status_tugas', 'bertugas')->exists()) {
                $petugas->update(['status_tugas' => 'siaga']);
            }
        });

        return redirect()->route('admin.pemantauan-satpol-pp.index')
            ->with('success', 'Tugas selesai. Durasi realisasi dan status kepatuhan telah dihitung.');
    }

    public function assign(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'petugas_satpol_pp_id' => [
                'required',
                'integer',
                Rule::exists('petugas_satpol_pps', 'id')->where(
                    fn ($query) => $query
                        ->whereNotNull('user_id')
                        ->whereIn('status_tugas', PetugasSatpolPp::STATUS_DAPAT_DITUGASKAN),
                ),
            ],
            'layanan_id' => [
                'required',
                'integer',
                Rule::exists('layanans', 'id')->where(
                    fn ($query) => $query->where('is_active', true)->whereNotNull('standar_waktu_menit'),
                ),
            ],
            'prioritas' => ['required', Rule::in(PemantauanPetugasSatpolPp::PRIORITAS)],
            'catatan_tindak_lanjut' => ['nullable', 'string', 'max:5000'],
        ], [
            'petugas_satpol_pp_id.exists' => 'Pilih petugas siaga/bertugas yang sudah memiliki akun login.',
            'layanan_id.exists' => 'Pilih layanan aktif yang sudah memiliki SLA numerik.',
        ]);

        $petugas = PetugasSatpolPp::query()
            ->whereKey($validated['petugas_satpol_pp_id'])
            ->whereNotNull('user_id')
            ->whereIn('status_tugas', PetugasSatpolPp::STATUS_DAPAT_DITUGASKAN)
            ->firstOrFail();
        $layanan = Layanan::query()
            ->whereKey($validated['layanan_id'])
            ->where('is_active', true)
            ->whereNotNull('standar_waktu_menit')
            ->firstOrFail();

        PemantauanPetugasSatpolPp::query()->create([
            'petugas_satpol_pp_id' => $petugas->id,
            'assigned_by_user_id' => $request->user()->id,
            'layanan_id' => $layanan->id,
            'jenis_layanan_tugas' => $layanan->nama_layanan,
            'status_tugas' => 'siaga',
            'prioritas' => $validated['prioritas'],
            'catatan_tindak_lanjut' => $validated['catatan_tindak_lanjut'] ?? null,
            'standar_waktu_menit' => $layanan->standar_waktu_menit,
            'deadline_at' => now()->addMinutes($layanan->standar_waktu_menit),
            'sesuai_prosedur' => false,
            'prosedur_sesuai' => false,
            'sesuai_biaya' => false,
            'status_biaya' => 'gratis',
        ]);

        return redirect()->route('admin.pemantauan-satpol-pp.index')
            ->with('success', 'Tugas berhasil dibuat dengan SLA dan tenggat otomatis.');
    }

    public function handover(
        Request $request,
        PemantauanPetugasSatpolPp $pemantauanPetugasSatpolPp,
        PetugasSatpolPpTaskHandoff $handoff,
    ): RedirectResponse {
        $validated = $request->validate([
            'petugas_satpol_pp_id' => ['required', 'integer', 'exists:petugas_satpol_pps,id'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        $handoff->transfer(
            $pemantauanPetugasSatpolPp->id,
            (int) $validated['petugas_satpol_pp_id'],
            $request->user(),
            $validated['catatan'] ?? null,
        );

        return redirect()->route('admin.pemantauan-satpol-pp.index')
            ->with('success', 'Serah-terima tugas berhasil dicatat dalam riwayat.');
    }

    private function synchronizePetugasStatus(PetugasSatpolPp $petugas): void
    {
        if ($petugas->status_tugas === 'nonaktif') {
            return;
        }

        $hasActiveTasks = $petugas->pemantauans()
            ->where('status_tugas', 'bertugas')
            ->exists();
        $petugas->update([
            'status_tugas' => $hasActiveTasks ? 'bertugas' : 'siaga',
        ]);
    }
}
