<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DemoCredentialsWarning
{
    /**
     * @var array<string, string>
     */
    private const DEFAULT_ACCOUNTS = [
        'admin@siriksa.test' => 'password',
        'petugas-ketertiban@siriksa.test' => 'SatpolDemo!2026',
        'petugas-penegakan@siriksa.test' => 'SatpolDemo!2026',
        'petugas-tindak-cepat@siriksa.test' => 'SatpolDemo!2026',
    ];

    public function hasActiveDefaultCredentials(): bool
    {
        return User::query()
            ->whereIn('email', array_keys(self::DEFAULT_ACCOUNTS))
            ->get(['email', 'password'])
            ->contains(fn (User $user): bool => Hash::check(
                self::DEFAULT_ACCOUNTS[$user->email],
                $user->password,
            ));
    }
}
