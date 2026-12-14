<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KomentarBeritaKeamanan extends Model
{
    protected $fillable = [
        'berita_keamanan_id',
        'nama_pengirim',
        'isi_komentar',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
        ];
    }

    public function beritaKeamanan(): BelongsTo
    {
        return $this->belongsTo(BeritaKeamanan::class);
    }
}
