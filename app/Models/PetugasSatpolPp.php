<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PetugasSatpolPp extends Model
{
    public const BIDANG_RESMI = [
        'Ketertiban Umum dan Ketentraman Masyarakat (Tibumtranmas)',
        'Penegakan Produk Hukum Daerah (Perda)',
        'Perlindungan Masyarakat (Linmas)',
    ];

    public const STATUS_TUGAS = ['siaga', 'bertugas', 'selesai', 'nonaktif'];

    public const STATUS_DAPAT_DITUGASKAN = ['siaga', 'bertugas'];

    protected $fillable = [
        'nama',
        'nip_nrp',
        'user_id',
        'regu_bidang',
        'wilayah_linmas_id',
        'status_tugas',
        'lokasi_terakhir',
        'catatan',
    ];

    public function wilayahLinmas(): BelongsTo
    {
        return $this->belongsTo(WilayahLinmas::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pemantauans(): HasMany
    {
        return $this->hasMany(PemantauanPetugasSatpolPp::class, 'petugas_satpol_pp_id');
    }

    public function receivedHandoffs(): HasMany
    {
        return $this->hasMany(PemantauanPetugasSatpolPpHandoff::class, 'ke_petugas_satpol_pp_id');
    }

    public function sentHandoffs(): HasMany
    {
        return $this->hasMany(PemantauanPetugasSatpolPpHandoff::class, 'dari_petugas_satpol_pp_id');
    }
}
