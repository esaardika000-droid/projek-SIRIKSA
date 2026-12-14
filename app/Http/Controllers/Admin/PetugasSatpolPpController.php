<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PetugasSatpolPp;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PetugasSatpolPpController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.pemantauan-satpol-pp.index');
    }

    public function create(): View
    {
        return view('admin.pemantauan-satpol-pp.petugas-form', $this->formData(new PetugasSatpolPp));
    }

    public function store(Request $request): RedirectResponse
    {
        PetugasSatpolPp::query()->create($this->validatedData($request));

        return redirect()->route('admin.pemantauan-satpol-pp.index')
            ->with('success', 'Data petugas Satpol PP berhasil ditambahkan.');
    }

    public function edit(PetugasSatpolPp $petugasSatpolPp): View
    {
        return view(
            'admin.pemantauan-satpol-pp.petugas-form',
            $this->formData($petugasSatpolPp),
        );
    }

    public function update(
        Request $request,
        PetugasSatpolPp $petugasSatpolPp,
    ): RedirectResponse {
        $petugasSatpolPp->update($this->validatedData($request, $petugasSatpolPp));

        return redirect()->route('admin.pemantauan-satpol-pp.index')
            ->with('success', 'Data petugas Satpol PP berhasil diperbarui.');
    }

    /**
     * @return array{petugasSatpolPp: PetugasSatpolPp, users: Collection, reguBidangOptions: \Illuminate\Support\Collection<int, string>}
     */
    private function formData(PetugasSatpolPp $petugas): array
    {
        return [
            'petugasSatpolPp' => $petugas,
            'users' => User::query()
                ->where('role', User::ROLE_PETUGAS)
                ->where(function ($query) use ($petugas): void {
                    $query->whereDoesntHave('petugasSatpolPp');
                    if ($petugas->user_id !== null) {
                        $query->orWhere('id', $petugas->user_id);
                    }
                })
                ->orderBy('name')
                ->get(['id', 'name', 'email']),
            'reguBidangOptions' => collect(PetugasSatpolPp::BIDANG_RESMI),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?PetugasSatpolPp $petugas = null): array
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'nip_nrp' => [
                'nullable',
                'string',
                'max:40',
                Rule::unique('petugas_satpol_pps', 'nip_nrp')->ignore($petugas?->id),
            ],
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('role', User::ROLE_PETUGAS),
                Rule::unique('petugas_satpol_pps', 'user_id')->ignore($petugas?->id),
            ],
            'regu_bidang' => ['required', 'string', Rule::in(PetugasSatpolPp::BIDANG_RESMI)],
            'kecamatan_id' => ['nullable', 'integer', 'exists:kecamatans,id'],
            'wilayah_linmas_id' => [
                'nullable',
                'integer',
                Rule::exists('wilayah_linmas', 'id')->where(
                    fn ($query) => $request->filled('kecamatan_id')
                        ? $query->where('kecamatan_id', $request->input('kecamatan_id'))
                        : $query,
                ),
            ],
            'status_tugas' => ['required', Rule::in(PetugasSatpolPp::STATUS_TUGAS)],
            'lokasi_terakhir' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ], [
            'wilayah_linmas_id.exists' => 'Wilayah tugas harus berada di kecamatan yang dipilih.',
            'nip_nrp.unique' => 'NIP/NRP tersebut sudah terdaftar.',
            'user_id.exists' => 'Akun yang dipilih harus memiliki peran Petugas.',
            'user_id.unique' => 'Akun tersebut sudah terhubung dengan profil petugas lain.',
            'wilayah_linmas_id.exists' => 'Wilayah tugas harus berada di kecamatan yang dipilih.',
        ]);

        unset($validated['kecamatan_id']);

        return $validated;
    }
}
