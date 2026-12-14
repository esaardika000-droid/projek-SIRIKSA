<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kecamatan extends Model
{
    protected $fillable = ['nama'];

    public function wilayahLinmas(): HasMany
    {
        return $this->hasMany(WilayahLinmas::class);
    }

    public function absensiLinmas(): HasMany
    {
        return $this->hasMany(AbsensiLinmas::class);
    }

    public function beritaKeamanan(): HasMany
    {
        return $this->hasMany(BeritaKeamanan::class);
    }
}
