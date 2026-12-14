<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BeritaKeamanan extends Model
{
    public const STATUS_DRAFT = 'draf';

    public const STATUS_PENDING = 'menunggu_persetujuan';

    public const STATUS_PUBLISHED = 'terbit';

    public const STATUS_REJECTED = 'ditolak';

    public const STATUS_OPTIONS = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_PENDING => 'Menunggu Persetujuan',
        self::STATUS_PUBLISHED => 'Terbit',
        self::STATUS_REJECTED => 'Ditolak',
    ];

    public const KATEGORI = [
        'Kejadian',
        'Kewaspadaan',
        'Patroli',
        'Lainnya',
    ];

    protected $fillable = [
        'kecamatan_id',
        'wilayah_linmas_id',
        'judul',
        'kategori',
        'isi_berita',
        'foto',
        'is_published',
        'status',
        'is_anonymous',
        'nama_pengirim',
        'kontak_pengirim',
    ];

    protected $hidden = [
        'kontak_pengirim',
    ];

    protected $attributes = [
        'status' => self::STATUS_DRAFT,
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'is_anonymous' => 'boolean',
            'kontak_pengirim' => 'encrypted',
        ];
    }

    public function isCitizenSubmission(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_REJECTED], true)
            || $this->is_anonymous
            || $this->nama_pengirim !== null
            || $this->kontak_pengirim !== null;
    }

    public function publicSubmitterLabel(): ?string
    {
        if (! $this->isCitizenSubmission()) {
            return null;
        }

        return $this->is_anonymous
            ? 'Anonim'
            : ($this->nama_pengirim ?: 'Warga');
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function wilayahLinmas(): BelongsTo
    {
        return $this->belongsTo(WilayahLinmas::class);
    }

    public function komentars(): HasMany
    {
        return $this->hasMany(KomentarBeritaKeamanan::class);
    }
}
