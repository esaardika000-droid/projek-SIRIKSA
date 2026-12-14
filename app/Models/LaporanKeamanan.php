<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanKeamanan extends Model
{
    public const KATEGORI_KEJADIAN = [
        'Kecolongan',
        'Gangguan Ketertiban',
        'Pencurian',
        'Gangguan Keamanan',
        'Lainnya',
    ];

    protected $fillable = [
        'nomor_tiket',
        'wilayah_linmas_id',
        'jenis_kejadian',
        'waktu_kejadian',
        'lokasi_detail',
        'uraian',
        'file_bukti',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'waktu_kejadian' => 'datetime',
        ];
    }

    public function wilayahLinmas(): BelongsTo
    {
        return $this->belongsTo(WilayahLinmas::class);
    }
}
