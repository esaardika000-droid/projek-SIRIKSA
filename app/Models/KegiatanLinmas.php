<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class KegiatanLinmas extends Model
{
    protected $fillable = [
        'wilayah_linmas_id',
        'nama',
        'deskripsi',
        'waktu_kegiatan',
        'waktu_selesai',
        'qr_token',
    ];

    protected function casts(): array
    {
        return [
            'waktu_kegiatan' => 'datetime',
            'waktu_selesai' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $kegiatan): void {
            if (blank($kegiatan->qr_token)) {
                $kegiatan->qr_token = Str::random(64);
            }
        });
    }

    public function wilayahLinmas(): BelongsTo
    {
        return $this->belongsTo(WilayahLinmas::class);
    }

    public function personelLinmas(): BelongsToMany
    {
        return $this->belongsToMany(PersonelLinmas::class, 'kegiatan_linmas_personel')
            ->withPivot('hadir_at')
            ->withTimestamps();
    }
}
