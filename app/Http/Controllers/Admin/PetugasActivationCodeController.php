<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PetugasActivationCode;
use App\Models\PetugasSatpolPp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PetugasActivationCodeController extends Controller
{
    public function index(): View
    {
        return view('admin.petugas-activation-codes.index', [
            'activationCodes' => PetugasActivationCode::query()
                ->with([
                    'createdBy:id,name',
                    'petugasSatpolPp:id,nama,nip_nrp',
                ])
                ->latest('id')
                ->paginate(15),
            'petugasProfiles' => PetugasSatpolPp::query()
                ->whereNull('user_id')
                ->whereNotNull('nip_nrp')
                ->orderBy('nama')
                ->get(['id', 'nama', 'nip_nrp']),
            'defaultExpiresAt' => now()->addDays(7)->format('Y-m-d\TH:i'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'petugas_satpol_pp_id' => ['nullable', 'integer', 'exists:petugas_satpol_pps,id'],
            'expires_at' => ['required', 'date', 'after:now'],
        ], [
            'expires_at.after' => 'Masa berlaku kode harus berada di waktu mendatang.',
        ]);

        if (filled($validated['petugas_satpol_pp_id'] ?? null)) {
            $profileIsAvailable = PetugasSatpolPp::query()
                ->whereKey($validated['petugas_satpol_pp_id'])
                ->whereNull('user_id')
                ->whereNotNull('nip_nrp')
                ->exists();

            if (! $profileIsAvailable) {
                throw ValidationException::withMessages([
                    'petugas_satpol_pp_id' => 'Pilih profil petugas yang belum memiliki akun dan memiliki NIP/NRP.',
                ]);
            }
        }

        $code = Str::upper(Str::random(40));

        $activationCode = PetugasActivationCode::query()->create([
            'code_hash' => hash('sha256', $code),
            'code_encrypted' => $code,
            'petugas_satpol_pp_id' => $validated['petugas_satpol_pp_id'] ?? null,
            'created_by_user_id' => $request->user()->id,
            'is_active' => true,
            'expires_at' => $validated['expires_at'],
        ]);

        return redirect()->route('admin.petugas-activation-codes.index')
            ->with('success', 'Kode aktivasi berhasil dibuat.')
            ->with('issuedActivationCodeId', $activationCode->id);
    }
}
