<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\PetugasActivationCode;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PetugasActivationController extends Controller
{
    public function create(): View
    {
        return view('petugas.activation');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'activation_code' => Str::upper(trim((string) $request->input('activation_code'))),
            'nip_nrp' => trim((string) $request->input('nip_nrp')),
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'activation_code' => ['required', 'string', 'max:80'],
            'nip_nrp' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $codeHash = hash('sha256', $validated['activation_code']);
            $activationCode = PetugasActivationCode::query()
                ->where('code_hash', $codeHash)
                ->lockForUpdate()
                ->first();

            if ($activationCode === null) {
                throw ValidationException::withMessages([
                    'activation_code' => 'Kode aktivasi tidak ditemukan atau tidak valid.',
                ]);
            }

            if ($activationCode->used_at !== null) {
                throw ValidationException::withMessages([
                    'activation_code' => 'Kode aktivasi sudah digunakan.',
                ]);
            }

            if (! $activationCode->is_active) {
                throw ValidationException::withMessages([
                    'activation_code' => 'Kode aktivasi sudah dinonaktifkan.',
                ]);
            }

            if ($activationCode->expires_at->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages([
                    'activation_code' => 'Kode aktivasi sudah kedaluwarsa.',
                ]);
            }

            $petugas = $activationCode->petugas_satpol_pp_id !== null
                ? PetugasSatpolPp::query()
                    ->whereKey($activationCode->petugas_satpol_pp_id)
                    ->lockForUpdate()
                    ->first()
                : PetugasSatpolPp::query()
                    ->where('nip_nrp', $validated['nip_nrp'])
                    ->lockForUpdate()
                    ->first();

            if ($petugas === null || ! hash_equals((string) $petugas->nip_nrp, $validated['nip_nrp'])) {
                throw ValidationException::withMessages([
                    'nip_nrp' => 'Nomor identitas tidak cocok dengan profil petugas untuk kode ini.',
                ]);
            }

            if ($petugas->status_tugas === 'nonaktif') {
                throw ValidationException::withMessages([
                    'nip_nrp' => 'Profil petugas tidak aktif dan tidak dapat diaktivasi.',
                ]);
            }

            if ($petugas->user_id !== null) {
                throw ValidationException::withMessages([
                    'nip_nrp' => 'Profil petugas ini sudah terhubung dengan akun.',
                ]);
            }

            $user = User::query()
                ->whereRaw('LOWER(email) = ?', [$validated['email']])
                ->lockForUpdate()
                ->first();

            if ($user !== null) {
                if ($user->role !== User::ROLE_PETUGAS) {
                    throw ValidationException::withMessages([
                        'email' => 'Email tersebut telah digunakan oleh akun non-petugas.',
                    ]);
                }

                if ($user->petugasSatpolPp()->exists()) {
                    throw ValidationException::withMessages([
                        'email' => 'Akun petugas tersebut sudah terhubung ke profil lain.',
                    ]);
                }

                if (! Hash::check($validated['password'], $user->password)) {
                    throw ValidationException::withMessages([
                        'password' => 'Kata sandi akun petugas yang sudah ada tidak sesuai.',
                    ]);
                }
            } else {
                $user = User::query()->create([
                    'name' => $petugas->nama,
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'role' => User::ROLE_PETUGAS,
                ]);
            }

            $petugas->user()->associate($user);
            $petugas->save();

            $activationCode->forceFill([
                'is_active' => false,
                'used_at' => now(),
            ])->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('petugas.tugas.index')
            ->with('success', 'Akun petugas berhasil diaktifkan. Selamat bertugas.');
    }
}
