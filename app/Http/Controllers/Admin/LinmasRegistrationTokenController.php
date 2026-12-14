<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LinmasRegistrationToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LinmasRegistrationTokenController extends Controller
{
    public function store(): RedirectResponse
    {
        return $this->issueToken(false);
    }

    public function replace(): RedirectResponse
    {
        return $this->issueToken(true);
    }

    private function issueToken(bool $replace): RedirectResponse
    {
        $issued = DB::transaction(function () use ($replace): bool {
            $registrationToken = LinmasRegistrationToken::query()
                ->lockForUpdate()
                ->findOrFail(1);

            if (
                (! $replace && $registrationToken->token_hash !== null)
                || ($replace && $registrationToken->token_hash === null)
            ) {
                return false;
            }

            $token = Str::random(64);
            $registrationToken->token_hash = hash('sha256', $token);
            $registrationToken->token_encrypted = $token;
            $registrationToken->save();

            return true;
        });

        if (! $issued) {
            return back()->withErrors([
                'unified_registration_token' => $replace
                    ? 'Belum ada token terpadu aktif untuk diganti.'
                    : 'Token terpadu sudah tersedia. Gunakan aksi Ganti Token Terpadu.',
            ]);
        }

        return back()->with(
            'success',
            $replace
                ? 'Token pendaftaran terpadu berhasil diganti. Link lama sudah tidak berlaku.'
                : 'Token pendaftaran terpadu berhasil dibuat.',
        );
    }
}
