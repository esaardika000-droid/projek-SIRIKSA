<?php

namespace App\Services;

use App\Models\FormSubmissionToken;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class FormSubmissionTokenManager
{
    public function issue(Request $request, string $purpose): string
    {
        $token = Str::random(64);

        FormSubmissionToken::query()->create([
            'token_hash' => hash('sha256', $token),
            'purpose' => $purpose,
            'user_id' => $request->user()?->id,
            'expires_at' => now()->addHour(),
        ]);

        return $token;
    }

    public function consume(Request $request, string $purpose): void
    {
        $token = $request->input('form_token');
        if (! is_string($token) || strlen($token) !== 64) {
            $this->reject();
        }

        $submissionToken = FormSubmissionToken::query()
            ->whereKey(hash('sha256', $token))
            ->lockForUpdate()
            ->first();

        if (! $submissionToken
            || $submissionToken->purpose !== $purpose
            || $submissionToken->consumed_at !== null
            || $submissionToken->expires_at->isPast()
            || ($submissionToken->user_id === null ? null : (int) $submissionToken->user_id)
                !== $request->user()?->id) {
            $this->reject();
        }

        $submissionToken->forceFill(['consumed_at' => now()])->save();
    }

    private function reject(): never
    {
        throw ValidationException::withMessages([
            'form_token' => 'Formulir ini sudah dikirim, kedaluwarsa, atau tidak valid. Muat ulang halaman untuk mencoba kembali.',
        ]);
    }
}
