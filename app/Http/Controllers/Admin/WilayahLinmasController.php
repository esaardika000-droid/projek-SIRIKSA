<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use App\Models\LinmasRegistrationToken;
use App\Models\WilayahLinmas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WilayahLinmasController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatans,id'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);
        $canManageUsers = $request->user()->can('manage-users');
        $unifiedRegistrationToken = $canManageUsers
            ? LinmasRegistrationToken::query()->find(1)
            : null;

        return response()->view('admin.linmas.wilayah.index', [
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'canManageUsers' => $canManageUsers,
            'unifiedRegistrationTokenActive' => $unifiedRegistrationToken?->token_hash !== null,
            'unifiedRegistrationLink' => $unifiedRegistrationToken?->token_hash !== null
                && $unifiedRegistrationToken->token_encrypted !== null
                ? route('public.linmas-registration-unified.create', ['token' => $unifiedRegistrationToken->token_encrypted])
                : null,
            'wilayah' => WilayahLinmas::query()
                ->with('kecamatan')
                ->withCount('personelLinmas')
                ->when($filters['kecamatan_id'] ?? null, fn ($query, $id) => $query->where('kecamatan_id', $id))
                ->when($filters['q'] ?? null, fn ($query, $term) => $query->where('nama', 'like', '%'.$term.'%'))
                ->orderBy('nama')
                ->paginate(25)
                ->withQueryString(),
        ])->header('Cache-Control', 'no-store, private');
    }

    public function edit(WilayahLinmas $wilayahLinma): View
    {
        $wilayahLinma->load('kecamatan');

        return view('admin.linmas.wilayah.edit', ['wilayah' => $wilayahLinma]);
    }

    public function update(Request $request, WilayahLinmas $wilayahLinma): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('wilayah_linmas', 'nama')
                    ->where(fn ($query) => $query
                        ->where('kecamatan_id', $wilayahLinma->kecamatan_id)
                        ->where('jenis', $wilayahLinma->jenis))
                    ->ignore($wilayahLinma->id),
            ],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ]);

        $wilayahLinma->update($validated);

        return redirect()->route('admin.wilayah-linmas.index')
            ->with('success', 'Data wilayah berhasil diperbarui.');
    }
}
