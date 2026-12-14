<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'code_hash',
    'code_encrypted',
    'petugas_satpol_pp_id',
    'created_by_user_id',
    'is_active',
    'expires_at',
    'used_at',
])]
#[Hidden(['code_hash', 'code_encrypted'])]
class PetugasActivationCode extends Model
{
    protected function casts(): array
    {
        return [
            'code_encrypted' => 'encrypted',
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function petugasSatpolPp(): BelongsTo
    {
        return $this->belongsTo(PetugasSatpolPp::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function statusLabel(): string
    {
        if ($this->used_at !== null) {
            return 'Terpakai';
        }

        if (! $this->is_active) {
            return 'Nonaktif';
        }

        if ($this->expires_at->lessThanOrEqualTo(now())) {
            return 'Kedaluwarsa';
        }

        return 'Aktif';
    }
}
