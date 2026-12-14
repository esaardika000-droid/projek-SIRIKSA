<?php

namespace App\Services;

use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PemantauanPetugasSatpolPpProgressHistory;

class PetugasSatpolPpTaskProgressHistory
{
    /**
     * @var list<string>
     */
    private const TRACKED_FIELDS = [
        'status_tugas',
        'waktu_mulai',
        'waktu_selesai',
        'realisasi_waktu_menit',
        'realisasi_durasi_menit',
        'sesuai_prosedur',
        'status_biaya',
        'status_kepatuhan',
        'catatan_lapangan',
        'rekomendasi_manual',
    ];

    /**
     * @return array<string, mixed>
     */
    public function snapshot(PemantauanPetugasSatpolPp $task): array
    {
        $snapshot = [];

        foreach (self::TRACKED_FIELDS as $field) {
            $value = $task->getAttribute($field);
            $snapshot[$field] = $value instanceof \DateTimeInterface
                ? $value->format('Y-m-d H:i:s')
                : $value;
        }

        return $snapshot;
    }

    /**
     * @param  array<string, mixed>  $before
     */
    public function record(
        PemantauanPetugasSatpolPp $task,
        ?int $actorUserId,
        string $action,
        array $before,
    ): void {
        $after = $this->snapshot($task);
        if ($before === $after) {
            return;
        }

        PemantauanPetugasSatpolPpProgressHistory::query()->create([
            'pemantauan_petugas_satpol_pp_id' => $task->id,
            'actor_user_id' => $actorUserId,
            'action' => $action,
            'before' => $before,
            'after' => $after,
        ]);
    }
}
