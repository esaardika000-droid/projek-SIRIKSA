<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use App\Models\PersonelLinmas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PersonelLinmasController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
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
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(PersonelLinmas::STATUSES)],
        ]);

        return view('admin.linmas.personel.index', [
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'statusCounts' => PersonelLinmas::query()
                ->select('status')
                ->selectRaw('COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
            'wilayahOptions' => isset($filters['kecamatan_id'])
                ? Kecamatan::query()
                    ->findOrFail($filters['kecamatan_id'])
                    ->wilayahLinmas()
                    ->orderBy('jenis')
                    ->orderBy('nama')
                    ->get()
                : collect(),
            'personel' => PersonelLinmas::query()
                ->with('wilayahLinmas.kecamatan')
                ->when($filters['wilayah_linmas_id'] ?? null, fn ($query, $id) => $query->where('wilayah_linmas_id', $id))
                ->when($filters['kecamatan_id'] ?? null, fn ($query, $id) => $query->whereHas(
                    'wilayahLinmas',
                    fn ($wilayahQuery) => $wilayahQuery->where('kecamatan_id', $id),
                ))
                ->when($filters['q'] ?? null, fn ($query, $term) => $query->where('nama', 'like', '%'.$term.'%'))
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->orderBy('nama')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.linmas.personel.form', [
            'personel' => new PersonelLinmas,
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        PersonelLinmas::query()->create($this->validatedData($request));

        return redirect()->route('admin.personel-linmas.index')
            ->with('success', 'Personel Linmas berhasil ditambahkan.');
    }

    public function edit(PersonelLinmas $personelLinma): View
    {
        return view('admin.linmas.personel.form', [
            'personel' => $personelLinma->load('wilayahLinmas.kecamatan'),
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
        ]);
    }

    public function update(Request $request, PersonelLinmas $personelLinma): RedirectResponse
    {
        $validated = $this->validatedData($request, $personelLinma);

        if (
            (int) $validated['wilayah_linmas_id'] !== $personelLinma->wilayah_linmas_id
            && $personelLinma->kegiatanLinmas()->exists()
        ) {
            return back()->withErrors([
                'wilayah_linmas_id' => 'Wilayah personel tidak dapat diubah selama personel masih terdaftar pada jadwal kegiatan.',
            ])->withInput();
        }

        $personelLinma->update($validated);

        return redirect()->route('admin.personel-linmas.index')
            ->with('success', 'Data personel Linmas berhasil diperbarui.');
    }

    public function destroy(PersonelLinmas $personelLinma): RedirectResponse
    {
        if ($personelLinma->status === 'menunggu_verifikasi') {
            return back()->withErrors([
                'personel' => 'Pendaftar yang menunggu verifikasi harus diterima atau ditolak terlebih dahulu.',
            ]);
        }

        if ($personelLinma->kegiatanLinmas()->exists()) {
            return back()->withErrors([
                'personel' => 'Personel tidak dapat dihapus selama masih terdaftar pada jadwal kegiatan.',
            ]);
        }

        $personelLinma->delete();

        return redirect()->route('admin.personel-linmas.index')
            ->with('success', 'Personel Linmas berhasil dihapus.');
    }

    private function validatedData(Request $request, ?PersonelLinmas $personel = null): array
    {
        $availableStatuses = $personel && in_array($personel->status, PersonelLinmas::REVIEW_STATUSES, true)
            ? [$personel->status]
            : PersonelLinmas::MANUAL_STATUSES;

        $validated = $request->validate([
            'kecamatan_id' => ['required', 'integer', 'exists:kecamatans,id'],
            'wilayah_linmas_id' => [
                'required',
                'integer',
                Rule::exists('wilayah_linmas', 'id')->where('kecamatan_id', $request->input('kecamatan_id')),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'jabatan_peran' => ['required', 'string', 'max:255'],
            'no_hp_posko' => ['nullable', 'string', 'max:32'],
            'status' => ['required', Rule::in($availableStatuses)],
        ]);

        unset($validated['kecamatan_id']);

        return $validated;
    }
}
