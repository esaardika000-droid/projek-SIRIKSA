<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemantauanPetugasSatpolPpHandoff extends Model
{
    protected $fillable = [
        'pemantauan_petugas_satpol_pp_id',
        'dari_petugas_satpol_pp_id',
        'ke_petugas_satpol_pp_id',
        'diubah_oleh_user_id',
        'dari_nama',
        'ke_nama',
        'dari_regu_bidang',
        'ke_regu_bidang',
        'catatan',
    ];

    public function pemantauan(): BelongsTo
    {
        return $this->belongsTo(PemantauanPetugasSatpolPp::class, 'pemantauan_petugas_satpol_pp_id');
    }

    public function dariPetugas(): BelongsTo
    {
        return $this->belongsTo(PetugasSatpolPp::class, 'dari_petugas_satpol_pp_id');
    }

    public function kePetugas(): BelongsTo
    {
        return $this->belongsTo(PetugasSatpolPp::class, 'ke_petugas_satpol_pp_id');
    }

    public function diubahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh_user_id');
    }
}
