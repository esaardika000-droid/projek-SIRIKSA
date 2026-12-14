<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Laporan extends Model
{
    public const STATUSES = ['menunggu', 'diproses', 'selesai', 'ditolak'];

    public const OPEN_STATUSES = ['menunggu', 'diproses'];

    public const SLA_HOURS = 24;

    protected $fillable = [
        'nomor_tiket',
        'layanan_id',
        'wilayah_linmas_id',
        'nama_pelapor',
        'kontak_pelapor',
        'judul_laporan',
        'uraian_laporan',
        'alamat_lokasi',
        'detail_tambahan',
        'file_persyaratan',
        'status',
        'catatan_petugas',
        'file_hasil',
        'completed_at',
        'deadline_at',
    ];

    protected function casts(): array
    {
        return [
            'detail_tambahan' => 'array',
            'completed_at' => 'datetime',
            'deadline_at' => 'datetime',
        ];
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class);
    }

    public function wilayahLinmas(): BelongsTo
    {
        return $this->belongsTo(WilayahLinmas::class);
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class);
    }

    public function pemantauans(): HasMany
    {
        return $this->hasMany(PemantauanPetugasSatpolPp::class);
    }

    public function scopeOverdueForSla(Builder $query): Builder
    {
        return $query
            ->whereIn('status', self::OPEN_STATUSES)
            ->where(function (Builder $deadlineQuery): void {
                $deadlineQuery
                    ->where(function (Builder $configuredDeadlineQuery): void {
                        $configuredDeadlineQuery
                            ->whereNotNull('deadline_at')
                            ->where('deadline_at', '<', now());
                    })
                    ->orWhere(function (Builder $legacyDeadlineQuery): void {
                        $legacyDeadlineQuery
                            ->whereNull('deadline_at')
                            ->where('created_at', '<', now()->subHours(self::SLA_HOURS));
                    });
            });
    }

    public function isOverdueForSla(): bool
    {
        return in_array($this->status, self::OPEN_STATUSES, true)
            && ($this->deadline_at
                ? $this->deadline_at->isPast()
                : $this->created_at->lessThan(now()->subHours(self::SLA_HOURS)));
    }
}
