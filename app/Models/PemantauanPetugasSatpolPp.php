<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class PemantauanPetugasSatpolPp extends Model
{
    public const STATUS_TUGAS = ['siaga', 'bertugas', 'selesai'];

    public const STATUS_KEPATUHAN = ['sesuai', 'tidak_sesuai'];

    public const PRIORITAS = ['rendah', 'sedang', 'tinggi'];

    public const STATUS_BIAYA = ['gratis', 'sesuai_standar', 'tidak_sesuai'];

    protected $fillable = [
        'petugas_satpol_pp_id',
        'laporan_id',
        'laporan_keamanan_id',
        'layanan_id',
        'assigned_by_user_id',
        'jenis_layanan_tugas',
        'deskripsi_tugas',
        'checklist_sop',
        'status_tugas',
        'prioritas',
        'catatan_tindak_lanjut',
        'bukti_lapangan_path',
        'waktu_mulai',
        'deadline_at',
        'standar_waktu_menit',
        'realisasi_waktu_menit',
        'sesuai_prosedur',
        'sesuai_biaya',
        'prosedur_sesuai',
        'status_biaya',
        'catatan',
        'catatan_lapangan',
        'rekomendasi_manual',
        'demo_key',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $pemantauan): void {
            if ($pemantauan->status_tugas === null) {
                $pemantauan->status_tugas = $pemantauan->waktu_selesai !== null
                    ? 'selesai'
                    : ($pemantauan->waktu_mulai !== null ? 'bertugas' : 'siaga');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'deadline_at' => 'datetime',
            'checklist_sop' => 'array',
            'realisasi_waktu_menit' => 'integer',
            'sesuai_prosedur' => 'boolean',
            'sesuai_biaya' => 'boolean',
            'prosedur_sesuai' => 'boolean',
        ];
    }

    public function petugasSatpolPp(): BelongsTo
    {
        return $this->belongsTo(PetugasSatpolPp::class, 'petugas_satpol_pp_id');
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class);
    }

    public function laporanKeamanan(): BelongsTo
    {
        return $this->belongsTo(LaporanKeamanan::class);
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }

    public function handoffs(): HasMany
    {
        return $this->hasMany(
            PemantauanPetugasSatpolPpHandoff::class,
            'pemantauan_petugas_satpol_pp_id',
        )->orderBy('created_at');
    }

    public function progressHistories(): HasMany
    {
        return $this->hasMany(
            PemantauanPetugasSatpolPpProgressHistory::class,
            'pemantauan_petugas_satpol_pp_id',
        )->latest('created_at')->latest('id');
    }

    public function mulai(Carbon $waktuMulai): void
    {
        if ($this->status_tugas !== 'siaga' || $this->waktu_mulai !== null) {
            throw ValidationException::withMessages([
                'tugas' => 'Tugas ini sudah dimulai atau tidak lagi berstatus siaga.',
            ]);
        }

        $this->forceFill([
            'waktu_mulai' => $waktuMulai,
            'status_tugas' => 'bertugas',
        ])->save();
    }

    public function selesaikan(Carbon $waktuSelesai, ?int $realisasiWaktuMenit = null): void
    {
        if ($this->waktu_selesai !== null) {
            throw ValidationException::withMessages([
                'waktu_selesai' => 'Pemantauan ini sudah diselesaikan.',
            ]);
        }

        if ($this->waktu_mulai === null) {
            throw ValidationException::withMessages([
                'waktu_mulai' => 'Tugas harus dimulai sebelum dapat diselesaikan.',
            ]);
        }

        if ($waktuSelesai->lessThanOrEqualTo($this->waktu_mulai)) {
            throw ValidationException::withMessages([
                'waktu_selesai' => 'Waktu selesai harus setelah waktu mulai.',
            ]);
        }

        $durasiServerMenit = (int) ceil(
            ($waktuSelesai->getTimestamp() - $this->waktu_mulai->getTimestamp()) / 60,
        );
        $realisasiWaktuMenit ??= $durasiServerMenit;
        $biayaSesuai = $this->sesuai_biaya;

        $this->forceFill([
            'waktu_selesai' => $waktuSelesai,
            'status_tugas' => 'selesai',
            'realisasi_waktu_menit' => $realisasiWaktuMenit,
            'realisasi_durasi_menit' => $durasiServerMenit,
            'status_kepatuhan' => $realisasiWaktuMenit <= $this->standar_waktu_menit
                && $this->sesuai_prosedur
                && $biayaSesuai
                    ? 'sesuai'
                    : 'tidak_sesuai',
        ])->save();
    }
}
