<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PersonelLinmas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PersonelLinmasVerificationController extends Controller
{
    public function approve(PersonelLinmas $personelLinma): RedirectResponse
    {
        $updated = PersonelLinmas::query()
            ->whereKey($personelLinma->getKey())
            ->where('status', 'menunggu_verifikasi')
            ->update([
                'status' => 'aktif',
                'catatan_penolakan' => null,
                'updated_at' => now(),
            ]);

        if ($updated !== 1) {
            return back()->withErrors([
                'personel' => 'Hanya pendaftar yang menunggu verifikasi yang dapat diterima.',
            ]);
        }

        return back()->with('success', 'Pendaftar Linmas berhasil diterima dan diaktifkan.');
    }

    public function reject(Request $request, PersonelLinmas $personelLinma): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_penolakan' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = PersonelLinmas::query()
            ->whereKey($personelLinma->getKey())
            ->where('status', 'menunggu_verifikasi')
            ->update([
                'status' => 'ditolak',
                'catatan_penolakan' => $validated['catatan_penolakan'] ?? null,
                'updated_at' => now(),
            ]);

        if ($updated !== 1) {
            return back()->withErrors([
                'personel' => 'Hanya pendaftar yang menunggu verifikasi yang dapat ditolak.',
            ]);
        }

        return back()->with('success', 'Pendaftaran Linmas ditolak.');
    }
}
