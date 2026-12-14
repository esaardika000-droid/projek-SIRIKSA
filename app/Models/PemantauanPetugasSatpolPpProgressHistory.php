<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemantauanPetugasSatpolPpProgressHistory extends Model
{
    protected $fillable = [
        'pemantauan_petugas_satpol_pp_id',
        'actor_user_id',
        'action',
        'before',
        'after',
    ];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
        ];
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(
            PemantauanPetugasSatpolPp::class,
            'pemantauan_petugas_satpol_pp_id',
        );
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
