<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query\Builder as QueryBuilder;

class AbsensiLinmas extends Model
{
    public const JENIS_ABSENSI = ['masuk', 'pulang', 'patroli'];

    public const LOCAL_TIMEZONE = 'Asia/Jakarta';

    protected $fillable = [
        'kecamatan_id',
        'wilayah_linmas_id',
        'personel_linmas_id',
        'nama_personel',
        'jenis_absensi',
        'waktu_absen',
        'catatan_lokasi',
        'foto_bukti',
    ];

    protected function casts(): array
    {
        return [
            'waktu_absen' => 'datetime',
        ];
    }

    public function scopeCurrentMasuk(Builder $query): Builder
    {
        return $query
            ->where('jenis_absensi', 'masuk')
            ->whereNotExists(function (QueryBuilder $query): void {
                $query->selectRaw('1')
                    ->from('absensi_linmas as pulang')
                    ->where('pulang.jenis_absensi', 'pulang')
                    ->whereColumn('pulang.wilayah_linmas_id', 'absensi_linmas.wilayah_linmas_id')
                    ->where(function (QueryBuilder $sequence): void {
                        $sequence->whereColumn('pulang.waktu_absen', '>', 'absensi_linmas.waktu_absen')
                            ->orWhere(function (QueryBuilder $sameTimestamp): void {
                                $sameTimestamp
                                    ->whereColumn('pulang.waktu_absen', '=', 'absensi_linmas.waktu_absen')
                                    ->whereColumn('pulang.id', '>', 'absensi_linmas.id');
                            });
                    });

                $this->whereMatchingPersonel($query, 'pulang');
            })
            ->whereNotExists(function (QueryBuilder $query): void {
                $query->selectRaw('1')
                    ->from('absensi_linmas as masuk_berikutnya')
                    ->where('masuk_berikutnya.jenis_absensi', 'masuk')
                    ->whereColumn('masuk_berikutnya.wilayah_linmas_id', 'absensi_linmas.wilayah_linmas_id')
                    ->where(function (QueryBuilder $sequence): void {
                        $sequence->whereColumn('masuk_berikutnya.waktu_absen', '>', 'absensi_linmas.waktu_absen')
                            ->orWhere(function (QueryBuilder $sameTimestamp): void {
                                $sameTimestamp
                                    ->whereColumn('masuk_berikutnya.waktu_absen', '=', 'absensi_linmas.waktu_absen')
                                    ->whereColumn('masuk_berikutnya.id', '>', 'absensi_linmas.id');
                            });
                    });

                $this->whereMatchingPersonel($query, 'masuk_berikutnya');
            });
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function wilayahLinmas(): BelongsTo
    {
        return $this->belongsTo(WilayahLinmas::class);
    }

    public function personelLinmas(): BelongsTo
    {
        return $this->belongsTo(PersonelLinmas::class);
    }

    private function whereMatchingPersonel(QueryBuilder $query, string $tableAlias): void
    {
        $query->where(function (QueryBuilder $personelMatch) use ($tableAlias): void {
            $personelMatch->where(function (QueryBuilder $registeredPersonel) use ($tableAlias): void {
                $registeredPersonel
                    ->whereNotNull('absensi_linmas.personel_linmas_id')
                    ->whereColumn(
                        $tableAlias.'.personel_linmas_id',
                        'absensi_linmas.personel_linmas_id',
                    );
            })->orWhere(function (QueryBuilder $manualPersonel) use ($tableAlias): void {
                $manualPersonel
                    ->whereNull('absensi_linmas.personel_linmas_id')
                    ->whereNull($tableAlias.'.personel_linmas_id')
                    ->whereColumn(
                        $tableAlias.'.nama_personel',
                        'absensi_linmas.nama_personel',
                    );
            });
        });
    }
}
