<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PetugasSatpolPp;
use App\Services\FormSubmissionTokenManager;
use App\Services\PetugasSatpolPpTaskHandoff;
use App\Services\PetugasSatpolPpTaskProgressHistory;
use App\Services\SatpolPpMonitoringSummary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class TugasSayaController extends Controller
{
    public function index(
        Request $request,
        FormSubmissionTokenManager $tokenManager,
        SatpolPpMonitoringSummary $summary,
    ): View {
        $petugas = $request->user()->petugasSatpolPp;
        $filters = $request->validate([
            'status_tugas' => ['nullable', Rule::in(PemantauanPetugasSatpolPp::STATUS_TUGAS)],
        ]);
        $tasks = $petugas
            ? PemantauanPetugasSatpolPp::query()
                ->whereHas(
                    'petugasSatpolPp',
                    fn ($query) => $query->where('regu_bidang', $petugas->regu_bidang),
                )
                ->with([
                    'petugasSatpolPp',
                    'layanan',
                    'laporan',
                    'handoffs',
                    'progressHistories.actor',
                ])
                ->when(
                    $filters['status_tugas'] ?? null,
                    fn ($query, string $status) => $query->where('status_tugas', $status),
                )
                ->latest()
                ->paginate(20)
                ->withQueryString()
            : collect();

        $formTokens = [];
        if ($petugas && method_exists($tasks, 'getCollection')) {
            foreach ($tasks->getCollection() as $task) {
                $isAssignedToCurrentPetugas = (int) $task->petugas_satpol_pp_id === (int) $petugas->id;
                $task->setAttribute('is_assigned_to_current_petugas', $isAssignedToCurrentPetugas);
                $task->setAttribute('performance_indicator', $summary->taskIndicator($task));

                if (! $isAssignedToCurrentPetugas) {
                    continue;
                }

                if ($task->status_tugas === 'siaga') {
                    $formTokens[$task->id]['start'] = $tokenManager->issue(
                        $request,
                        'petugas.task.start:'.$task->id,
                    );
                }
                if ($task->status_tugas === 'bertugas') {
                    $formTokens[$task->id]['complete'] = $tokenManager->issue(
                        $request,
                        'petugas.task.complete:'.$task->id,
                    );
                }
                if ($task->status_tugas !== 'selesai') {
                    $formTokens[$task->id]['handover'] = $tokenManager->issue(
                        $request,
                        'petugas.task.handover:'.$task->id,
                    );
                    $formTokens[$task->id]['progress'] = $tokenManager->issue(
                        $request,
                        'petugas.task.progress:'.$task->id,
                    );
                }
            }
        }

        return view('petugas.tugas.index', [
            'petugas' => $petugas,
            'tasks' => $tasks,
            'formTokens' => $formTokens,
            'filters' => $filters,
            'taskSummary' => $petugas
                ? [
                    'aktif' => $petugas->pemantauans()
                        ->whereIn('status_tugas', ['siaga', 'bertugas'])
                        ->count(),
                    'selesai' => $petugas->pemantauans()
                        ->where('status_tugas', 'selesai')
                        ->count(),
                ]
                : ['aktif' => 0, 'selesai' => 0],
            'assignablePetugas' => $petugas
                ? PetugasSatpolPp::query()
                    ->where('id', '!=', $petugas->id)
                    ->whereNotNull('user_id')
                    ->where('regu_bidang', $petugas->regu_bidang)
                    ->whereIn('status_tugas', PetugasSatpolPp::STATUS_DAPAT_DITUGASKAN)
                    ->orderBy('regu_bidang')
                    ->orderBy('nama')
                    ->get(['id', 'nama', 'regu_bidang'])
                : collect(),
        ]);
    }

    public function start(
        Request $request,
        PemantauanPetugasSatpolPp $pemantauanPetugasSatpolPp,
        FormSubmissionTokenManager $tokenManager,
        PetugasSatpolPpTaskProgressHistory $history,
    ): RedirectResponse {
        $petugas = $request->user()->petugasSatpolPp;
        abort_unless($petugas, 403, 'Akun ini belum ditautkan ke profil petugas.');

        DB::transaction(function () use (
            $request,
            $petugas,
            $pemantauanPetugasSatpolPp,
            $tokenManager,
            $history,
        ): void {
            $task = $petugas->pemantauans()
                ->whereKey($pemantauanPetugasSatpolPp->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedPetugas = PetugasSatpolPp::query()
                ->whereKey($petugas->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPetugas->status_tugas === 'nonaktif') {
                throw ValidationException::withMessages([
                    'tugas' => 'Profil petugas sedang nonaktif dan tidak dapat memulai tugas.',
                ]);
            }

            $before = $history->snapshot($task);
            $tokenManager->consume(
                $request,
                'petugas.task.start:'.$pemantauanPetugasSatpolPp->id,
            );
            $task->mulai(now());
            $history->record(
                $task,
                (int) $request->user()->id,
                'started',
                $before,
            );
            $lockedPetugas->update(['status_tugas' => 'bertugas']);
        });

        return redirect()->route('petugas.tugas.index')
            ->with('success', 'Tugas dimulai. Waktu check-in dicatat oleh server.');
    }

    public function complete(
        Request $request,
        PemantauanPetugasSatpolPp $pemantauanPetugasSatpolPp,
        FormSubmissionTokenManager $tokenManager,
        PetugasSatpolPpTaskProgressHistory $history,
    ): RedirectResponse {
        $petugas = $request->user()->petugasSatpolPp;
        abort_unless($petugas, 403, 'Akun ini belum ditautkan ke profil petugas.');

        $validated = $request->validate([
            'bukti_lapangan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'sesuai_prosedur' => ['required', 'boolean'],
            'status_biaya' => ['required', Rule::in(PemantauanPetugasSatpolPp::STATUS_BIAYA)],
            'realisasi_waktu_menit' => ['required', 'integer', 'between:1,10080'],
            'catatan_lapangan' => ['nullable', 'string', 'max:5000'],
        ], [
            'bukti_lapangan.mimes' => 'Bukti harus berupa PDF, JPG, JPEG, atau PNG.',
            'bukti_lapangan.max' => 'Ukuran bukti lapangan maksimal 10 MB.',
            'realisasi_waktu_menit.between' => 'Realisasi waktu harus antara 1 menit dan 7 hari.',
        ]);

        $newEvidencePath = null;
        DB::transaction(function () use (
            $petugas,
            $pemantauanPetugasSatpolPp,
            $validated,
            $request,
            $tokenManager,
            $history,
            &$newEvidencePath,
        ): void {
            $task = $petugas->pemantauans()
                ->whereKey($pemantauanPetugasSatpolPp->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($task->status_tugas !== 'bertugas' || $task->waktu_mulai === null) {
                throw ValidationException::withMessages([
                    'tugas' => 'Mulai tangani tugas sebelum mengirim hasil penyelesaian.',
                ]);
            }

            if ($task->waktu_selesai !== null) {
                throw ValidationException::withMessages([
                    'tugas' => 'Tugas ini sudah diselesaikan.',
                ]);
            }

            $waktuSelesai = now();
            if ($waktuSelesai->lessThanOrEqualTo($task->waktu_mulai)) {
                throw ValidationException::withMessages([
                    'tugas' => 'Tunggu sebentar setelah check-in sebelum menutup tugas.',
                ]);
            }

            $tokenManager->consume(
                $request,
                'petugas.task.complete:'.$pemantauanPetugasSatpolPp->id,
            );
            if ($request->hasFile('bukti_lapangan')) {
                $newEvidencePath = $request->file('bukti_lapangan')->store(
                    'satpol-pp/bukti-lapangan',
                    'local',
                );
                if ($newEvidencePath === false) {
                    throw new RuntimeException('Bukti lapangan gagal disimpan.');
                }
            }

            $before = $history->snapshot($task);
            $sesuaiProsedur = (bool) $validated['sesuai_prosedur'];
            $sesuaiBiaya = $validated['status_biaya'] !== 'tidak_sesuai';
            $task->forceFill([
                'bukti_lapangan_path' => $newEvidencePath ?? $task->bukti_lapangan_path,
                'catatan_lapangan' => array_key_exists('catatan_lapangan', $validated)
                    ? $validated['catatan_lapangan']
                    : $task->catatan_lapangan,
                'sesuai_prosedur' => $sesuaiProsedur,
                'prosedur_sesuai' => $sesuaiProsedur,
                'sesuai_biaya' => $sesuaiBiaya,
                'status_biaya' => $validated['status_biaya'],
            ])->save();
            $task->selesaikan($waktuSelesai, (int) $validated['realisasi_waktu_menit']);
            $history->record(
                $task,
                (int) $request->user()->id,
                'completed',
                $before,
            );

            $lockedPetugas = PetugasSatpolPp::query()
                ->whereKey($petugas->id)
                ->lockForUpdate()
                ->firstOrFail();
            if ($lockedPetugas->status_tugas !== 'nonaktif'
                && ! $lockedPetugas->pemantauans()->where('status_tugas', 'bertugas')->exists()) {
                $lockedPetugas->update(['status_tugas' => 'siaga']);
            }
        });

        return redirect()->route('petugas.tugas.index')
            ->with('success', 'Tugas selesai. Realisasi petugas dan durasi server dicatat terpisah bersama kepatuhan SOP dan biaya.');
    }

    public function updateProgress(
        Request $request,
        PemantauanPetugasSatpolPp $pemantauanPetugasSatpolPp,
        FormSubmissionTokenManager $tokenManager,
        PetugasSatpolPpTaskProgressHistory $history,
    ): RedirectResponse {
        $petugas = $request->user()->petugasSatpolPp;
        abort_unless($petugas, 403, 'Akun ini belum ditautkan ke profil petugas.');

        $validated = $request->validate([
            'status_tugas' => ['required', Rule::in(['bertugas', 'selesai'])],
            'realisasi_waktu_menit' => [
                'nullable',
                'integer',
                'between:1,10080',
                Rule::requiredIf($request->input('status_tugas') === 'selesai'),
            ],
            'catatan_lapangan' => ['nullable', 'string', 'max:5000'],
            'sesuai_prosedur' => [
                'nullable',
                'boolean',
                Rule::requiredIf($request->input('status_tugas') === 'selesai'),
            ],
            'status_biaya' => [
                'nullable',
                Rule::in(PemantauanPetugasSatpolPp::STATUS_BIAYA),
                Rule::requiredIf($request->input('status_tugas') === 'selesai'),
            ],
            'bukti_lapangan' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ], [
            'realisasi_waktu_menit.between' => 'Realisasi waktu harus antara 1 menit dan 7 hari.',
            'bukti_lapangan.mimes' => 'Bukti harus berupa PDF, JPG, JPEG, atau PNG.',
            'bukti_lapangan.max' => 'Ukuran bukti lapangan maksimal 10 MB.',
        ]);

        $newEvidencePath = null;
        DB::transaction(function () use (
            $request,
            $petugas,
            $pemantauanPetugasSatpolPp,
            $validated,
            $tokenManager,
            $history,
            &$newEvidencePath,
        ): void {
            $task = $petugas->pemantauans()
                ->whereKey($pemantauanPetugasSatpolPp->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($task->status_tugas === 'selesai') {
                throw ValidationException::withMessages([
                    'status_tugas' => 'Tugas yang sudah selesai tidak dapat dibuka kembali.',
                ]);
            }

            if ($task->status_tugas === 'siaga'
                && $validated['status_tugas'] === 'selesai') {
                throw ValidationException::withMessages([
                    'status_tugas' => 'Tugas siaga harus dimulai menjadi Bertugas sebelum diselesaikan.',
                ]);
            }

            $tokenManager->consume(
                $request,
                'petugas.task.progress:'.$pemantauanPetugasSatpolPp->id,
            );

            if ($request->hasFile('bukti_lapangan')) {
                $newEvidencePath = $request->file('bukti_lapangan')->store(
                    'satpol-pp/bukti-lapangan',
                    'local',
                );
                if ($newEvidencePath === false) {
                    throw new RuntimeException('Bukti lapangan gagal disimpan.');
                }
            }

            $originalStatus = $task->status_tugas;
            $before = $history->snapshot($task);

            if ($task->status_tugas === 'siaga') {
                $task->mulai(now());
            }

            $updates = [
                'bukti_lapangan_path' => $newEvidencePath ?? $task->bukti_lapangan_path,
            ];

            if (array_key_exists('realisasi_waktu_menit', $validated)) {
                $updates['realisasi_waktu_menit'] = $validated['realisasi_waktu_menit'];
            }

            if (array_key_exists('catatan_lapangan', $validated)) {
                $updates['catatan_lapangan'] = $validated['catatan_lapangan'];
            }

            if (array_key_exists('sesuai_prosedur', $validated)) {
                $updates['sesuai_prosedur'] = (bool) $validated['sesuai_prosedur'];
                $updates['prosedur_sesuai'] = (bool) $validated['sesuai_prosedur'];
            }

            if (array_key_exists('status_biaya', $validated)) {
                $updates['status_biaya'] = $validated['status_biaya'];
                $updates['sesuai_biaya'] = $validated['status_biaya'] !== 'tidak_sesuai';
            }

            $task->forceFill($updates)->save();

            if ($validated['status_tugas'] === 'selesai') {
                $waktuSelesai = now();
                if ($waktuSelesai->lessThanOrEqualTo($task->waktu_mulai)) {
                    throw ValidationException::withMessages([
                        'status_tugas' => 'Tunggu sebentar setelah check-in sebelum menutup tugas.',
                    ]);
                }

                $task->selesaikan(
                    $waktuSelesai,
                    (int) $validated['realisasi_waktu_menit'],
                );
            }

            $history->record(
                $task,
                (int) $request->user()->id,
                $validated['status_tugas'] === 'selesai'
                    ? 'completed'
                    : ($originalStatus === 'siaga' ? 'started' : 'progress_updated'),
                $before,
            );

            $lockedPetugas = PetugasSatpolPp::query()
                ->whereKey($petugas->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPetugas->status_tugas !== 'nonaktif') {
                $hasActiveTasks = $lockedPetugas->pemantauans()
                    ->whereIn('status_tugas', ['siaga', 'bertugas'])
                    ->exists();
                $lockedPetugas->update([
                    'status_tugas' => $hasActiveTasks ? 'bertugas' : 'siaga',
                ]);
            }
        });

        return redirect()->route('petugas.tugas.index')
            ->with('success', 'Progres tugas berhasil diperbarui.');
    }

    public function downloadEvidence(
        Request $request,
        PemantauanPetugasSatpolPp $pemantauanPetugasSatpolPp,
    ) {
        $petugas = $request->user()->petugasSatpolPp;
        abort_unless($petugas, 403, 'Akun ini belum ditautkan ke profil petugas.');

        $task = $petugas->pemantauans()->findOrFail($pemantauanPetugasSatpolPp->id);
        abort_unless(
            $task->bukti_lapangan_path
                && Storage::disk('local')->exists($task->bukti_lapangan_path),
            404,
        );

        return Storage::disk('local')->download($task->bukti_lapangan_path);
    }

    public function handover(
        Request $request,
        PemantauanPetugasSatpolPp $pemantauanPetugasSatpolPp,
        PetugasSatpolPpTaskHandoff $handoff,
        FormSubmissionTokenManager $tokenManager,
    ): RedirectResponse {
        $petugas = $request->user()->petugasSatpolPp;
        abort_unless($petugas, 403, 'Akun ini belum ditautkan ke profil petugas.');

        $validated = $request->validate([
            'petugas_satpol_pp_id' => [
                'required',
                'integer',
                Rule::exists('petugas_satpol_pps', 'id')->where(
                    fn ($query) => $query
                        ->where('regu_bidang', $petugas->regu_bidang)
                        ->whereNotNull('user_id')
                        ->whereIn('status_tugas', PetugasSatpolPp::STATUS_DAPAT_DITUGASKAN),
                ),
            ],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use (
            $request,
            $pemantauanPetugasSatpolPp,
            $handoff,
            $tokenManager,
            $validated,
        ): void {
            $tokenManager->consume(
                $request,
                'petugas.task.handover:'.$pemantauanPetugasSatpolPp->id,
            );
            $handoff->transfer(
                $pemantauanPetugasSatpolPp->id,
                (int) $validated['petugas_satpol_pp_id'],
                $request->user(),
                $validated['catatan'] ?? null,
            );
        });

        return redirect()->route('petugas.tugas.index')
            ->with('success', 'Serah-terima tugas berhasil dicatat dalam riwayat.');
    }
}
