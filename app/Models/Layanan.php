<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Layanan extends Model
{
    protected $fillable = [
        'nama_layanan',
        'deskripsi',
        'persyaratan',
        'waktu_proses',
        'standar_waktu_menit',
        'biaya_layanan',
        'dasar_hukum',
        'prosedur',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'standar_waktu_menit' => 'integer',
        ];
    }

    public function laporans(): HasMany
    {
        return $this->hasMany(Laporan::class);
    }

    public function submissionFormType(): ?string
    {
        return match (true) {
            str_starts_with($this->nama_layanan, 'Pengaduan Gangguan Trantibum') => 'trantibum',
            str_starts_with($this->nama_layanan, 'Laporan Pelanggaran Perda') => 'perda',
            str_starts_with($this->nama_layanan, 'Laporan Keamanan Lingkungan & Ronda') => 'satlinmas',
            str_starts_with($this->nama_layanan, 'Permohonan Pengamanan Kegiatan Masyarakat') => 'pengamanan',
            str_starts_with($this->nama_layanan, 'Permohonan Informasi & Konsultasi Regulasi Daerah') => 'ppid',
            default => null,
        };
    }
}
