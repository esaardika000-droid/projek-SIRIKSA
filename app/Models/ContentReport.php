<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ContentReport extends Model
{
    public const STATUSES = ['pending', 'reviewed', 'ignored', 'hidden'];

    public const REASONS = [
        'informasi_tidak_tepat',
        'data_pribadi',
        'spam',
        'konten_tidak_pantas',
        'lainnya',
    ];

    protected $fillable = [
        'reportable_type',
        'reportable_id',
        'reason',
        'details',
        'status',
        'reviewed_by_user_id',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }
}
