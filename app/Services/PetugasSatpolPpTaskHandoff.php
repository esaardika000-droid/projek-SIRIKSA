<?php

namespace App\Services;

use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PemantauanPetugasSatpolPpHandoff;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PetugasSatpolPpTaskHandoff
{
    public function transfer(
        int $taskId,
        int $targetPetugasId,
        User $actor,
        ?string $catatan,
        bool $allowCompleted = false,
    ): void {
        DB::transaction(function () use (
            $taskId,
            $targetPetugasId,
            $actor,
            $catatan,
            $allowCompleted,
        ): void {
            $task = PemantauanPetugasSatpolPp::query()
                ->whereKey($taskId)
                ->lockForUpdate()
                ->firstOrFail();

            if (($task->waktu_selesai !== null || $task->status_tugas === 'selesai')
                && ! $allowCompleted) {
                throw ValidationException::withMessages([
                    'tugas' => 'Tugas yang sudah selesai tidak dapat diserahterimakan.',
                ]);
            }

            if ($allowCompleted && $actor->role !== User::ROLE_ADMIN) {
                abort(403);
            }

            $currentPetugas = PetugasSatpolPp::query()
                ->whereKey($task->petugas_satpol_pp_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($actor->role === User::ROLE_PETUGAS && $currentPetugas->user_id !== $actor->id) {
                abort(404);
            }

            $targetPetugas = PetugasSatpolPp::query()
                ->whereKey($targetPetugasId)
                ->whereNotNull('user_id')
                ->whereIn('status_tugas', PetugasSatpolPp::STATUS_DAPAT_DITUGASKAN)
                ->lockForUpdate()
                ->first();

            if ($targetPetugas === null) {
                throw ValidationException::withMessages([
                    'petugas_satpol_pp_id' => 'Pilih petugas siaga/bertugas yang sudah memiliki akun login.',
                ]);
            }

            if ($actor->role === User::ROLE_PETUGAS
                && $targetPetugas->regu_bidang !== $currentPetugas->regu_bidang) {
                abort(404);
            }

            if ($targetPetugas->is($currentPetugas)) {
                throw ValidationException::withMessages([
                    'petugas_satpol_pp_id' => 'Pilih petugas lain untuk serah-terima.',
                ]);
            }

            PemantauanPetugasSatpolPpHandoff::query()->create([
                'pemantauan_petugas_satpol_pp_id' => $task->id,
                'dari_petugas_satpol_pp_id' => $currentPetugas->id,
                'ke_petugas_satpol_pp_id' => $targetPetugas->id,
                'diubah_oleh_user_id' => $actor->id,
                'dari_nama' => $currentPetugas->nama,
                'ke_nama' => $targetPetugas->nama,
                'dari_regu_bidang' => $currentPetugas->regu_bidang,
                'ke_regu_bidang' => $targetPetugas->regu_bidang,
                'catatan' => $catatan,
            ]);

            $task->forceFill(['petugas_satpol_pp_id' => $targetPetugas->id])->save();

            $targetHasActiveTasks = $targetPetugas->pemantauans()
                ->where('status_tugas', 'bertugas')
                ->exists();
            if ($targetPetugas->status_tugas !== 'nonaktif') {
                $targetPetugas->update([
                    'status_tugas' => $task->status_tugas === 'bertugas' || $targetHasActiveTasks
                        ? 'bertugas'
                        : 'siaga',
                ]);
            }

            if ($currentPetugas->status_tugas !== 'nonaktif'
                && ! $currentPetugas->pemantauans()->where('status_tugas', 'bertugas')->exists()) {
                $currentPetugas->update(['status_tugas' => 'siaga']);
            }
        });
    }
}
