<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PersonelLinmas extends Model
{
    public const STATUSES = ['aktif', 'nonaktif', 'menunggu_verifikasi', 'ditolak'];

    public const MANUAL_STATUSES = ['aktif', 'nonaktif'];

    public const REVIEW_STATUSES = ['menunggu_verifikasi', 'ditolak'];

    protected $fillable = [
        'wilayah_linmas_id',
        'nama',
        'jabatan_peran',
        'no_hp_posko',
        'tanggal_lahir',
        'sehat_jasmani',
        'siap_bertugas',
        'status',
        'catatan_penolakan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_lahir' => 'date',
            'sehat_jasmani' => 'boolean',
            'siap_bertugas' => 'boolean',
        ];
    }

    protected function usia(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->tanggal_lahir?->age);
    }

    public function wilayahLinmas(): BelongsTo
    {
        return $this->belongsTo(WilayahLinmas::class);
    }

    public function absensiLinmas(): HasMany
    {
        return $this->hasMany(AbsensiLinmas::class);
    }

    public function kegiatanLinmas(): BelongsToMany
    {
        return $this->belongsToMany(KegiatanLinmas::class, 'kegiatan_linmas_personel')
            ->withPivot('hadir_at')
            ->withTimestamps();
    }
}
