<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LayananController extends Controller
{
    public function index(): View
    {
        return view('admin.services.index', [
            'layanans' => Layanan::query()->withCount('laporans')->latest()->paginate(10),
        ]);
    }

    public function create(): View
    {
        return view('admin.services.form', ['layanan' => new Layanan]);
    }

    public function store(Request $request): RedirectResponse
    {
        Layanan::query()->create($this->validatedData($request));

        return redirect()->route('admin.layanan.index')->with('success', 'Standar pelayanan berhasil ditambahkan.');
    }

    public function edit(Layanan $layanan): View
    {
        return view('admin.services.form', compact('layanan'));
    }

    public function update(Request $request, Layanan $layanan): RedirectResponse
    {
        $layanan->update($this->validatedData($request));

        return redirect()->route('admin.layanan.index')->with('success', 'Standar pelayanan berhasil diperbarui.');
    }

    public function destroy(Layanan $layanan): RedirectResponse
    {
        if ($layanan->laporans()->exists()) {
            return back()->withErrors([
                'layanan' => 'Layanan tidak dapat dihapus karena sudah memiliki riwayat laporan. Nonaktifkan layanan sebagai gantinya.',
            ]);
        }

        $layanan->delete();

        return redirect()->route('admin.layanan.index')->with('success', 'Standar pelayanan berhasil dihapus.');
    }

    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'nama_layanan' => ['required', 'string', 'max:255'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'persyaratan' => ['required', 'string', 'max:10000'],
            'waktu_proses' => ['required', 'string', 'max:255'],
            'standar_waktu_menit' => ['nullable', 'integer', 'between:1,10080'],
            'biaya_layanan' => ['required', 'string', 'max:255'],
            'dasar_hukum' => ['nullable', 'string', 'max:255'],
            'prosedur' => ['required', 'string', 'max:10000'],
            'is_active' => ['required', 'boolean'],
        ]);

        $validated['is_active'] = (bool) $validated['is_active'];
        $validated['standar_waktu_menit'] = filled($validated['standar_waktu_menit'] ?? null)
            ? (int) $validated['standar_waktu_menit']
            : null;

        return $validated;
    }
}
