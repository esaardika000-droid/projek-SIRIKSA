<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class WilayahLinmas extends Model
{
    public const JENIS = ['desa', 'kelurahan'];

    protected $fillable = ['kecamatan_id', 'kode', 'nama', 'jenis', 'latitude', 'longitude'];

    protected $hidden = ['registration_token_hash', 'registration_token_encrypted'];

    protected function casts(): array
    {
        return [
            'registration_token_encrypted' => 'encrypted',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $wilayah): void {
            if (blank($wilayah->qr_token)) {
                $wilayah->qr_token = Str::random(64);
            }
        });
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function personelLinmas(): HasMany
    {
        return $this->hasMany(PersonelLinmas::class);
    }

    public function laporanKeamanan(): HasMany
    {
        return $this->hasMany(LaporanKeamanan::class);
    }

    public function beritaKeamanan(): HasMany
    {
        return $this->hasMany(BeritaKeamanan::class);
    }

    public function absensiLinmas(): HasMany
    {
        return $this->hasMany(AbsensiLinmas::class);
    }

    public function kegiatanLinmas(): HasMany
    {
        return $this->hasMany(KegiatanLinmas::class);
    }
}
