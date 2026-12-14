<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\BeritaKeamanan;
use App\Models\KomentarBeritaKeamanan;
use App\Models\Laporan;
use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PetugasSatpolPp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogObserver
{
    private static ?\WeakMap $before = null;

    public function updating(Model $model): void
    {
        $definition = $this->definition($model);
        if ($definition === null) {
            return;
        }

        self::$before ??= new \WeakMap;
        $snapshot = [];
        foreach ($definition['fields'] as $field) {
            $snapshot[$field] = $model->getOriginal($field);
        }
        self::$before[$model] = $snapshot;
    }

    public function created(Model $model): void
    {
        $definition = $this->definition($model);
        $actorId = Auth::id();

        if ($definition === null || ! $definition['audit_creation'] || $actorId === null) {
            return;
        }

        AuditLog::query()->create([
            'actor_user_id' => $actorId,
            'action' => 'created',
            'auditable_type' => $definition['type'],
            'auditable_id' => $model->getKey(),
            'before' => null,
            'after' => $this->snapshot($model, $definition['fields']),
        ]);
    }

    public function updated(Model $model): void
    {
        $definition = $this->definition($model);
        $actorId = Auth::id();
        $before = self::$before?->offsetExists($model) ? self::$before[$model] : [];
        if (self::$before?->offsetExists($model)) {
            unset(self::$before[$model]);
        }

        if ($definition === null || $actorId === null) {
            return;
        }

        $changedFields = array_values(array_intersect(
            array_keys($model->getChanges()),
            $definition['fields'],
        ));
        if ($changedFields === []) {
            return;
        }

        AuditLog::query()->create([
            'actor_user_id' => $actorId,
            'action' => 'updated',
            'auditable_type' => $definition['type'],
            'auditable_id' => $model->getKey(),
            'before' => array_intersect_key($before, array_flip($changedFields)),
            'after' => $this->snapshot($model, $changedFields),
        ]);
    }

    /**
     * @return array{type: string, fields: list<string>, audit_creation: bool}|null
     */
    private function definition(Model $model): ?array
    {
        return match (true) {
            $model instanceof Laporan => [
                'type' => 'laporan',
                'fields' => ['status'],
                'audit_creation' => true,
            ],
            $model instanceof PetugasSatpolPp => [
                'type' => 'petugas_satpol_pp',
                'fields' => [
                    'nama',
                    'regu_bidang',
                    'wilayah_linmas_id',
                    'status_tugas',
                    'lokasi_terakhir',
                ],
                'audit_creation' => true,
            ],
            $model instanceof PemantauanPetugasSatpolPp => [
                'type' => 'pemantauan_petugas_satpol_pp',
                'fields' => [
                    'petugas_satpol_pp_id',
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
                ],
                'audit_creation' => false,
            ],
            $model instanceof BeritaKeamanan => [
                'type' => 'berita_keamanan',
                'fields' => ['is_published', 'status'],
                'audit_creation' => true,
            ],
            $model instanceof KomentarBeritaKeamanan => [
                'type' => 'komentar_berita_keamanan',
                'fields' => ['is_visible'],
                'audit_creation' => false,
            ],
            default => null,
        };
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function snapshot(Model $model, array $fields): array
    {
        $snapshot = [];
        foreach ($fields as $field) {
            $snapshot[$field] = $model->getAttribute($field);
        }

        return $snapshot;
    }
}
