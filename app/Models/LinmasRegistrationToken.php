<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LinmasRegistrationToken extends Model
{
    protected $fillable = [
        'token_hash',
        'token_encrypted',
    ];

    protected $hidden = [
        'token_hash',
        'token_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'token_encrypted' => 'encrypted',
        ];
    }
}
