<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BeritaKeamanan;
use App\Models\Kecamatan;
use App\Models\WilayahLinmas;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BeritaKeamananController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(BeritaKeamanan::STATUS_OPTIONS))],
        ]);
        $statusFilter = $filters['status'] ?? null;
        $berita = BeritaKeamanan::query()
            ->with(['kecamatan', 'wilayahLinmas.kecamatan'])
            ->withCount('komentars')
            ->when($statusFilter, fn ($query, $status) => $query->where('status', $status))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [BeritaKeamanan::STATUS_PENDING])
            ->latest()
            ->paginate(15);
        $pendingCount = BeritaKeamanan::query()
            ->where('status', BeritaKeamanan::STATUS_PENDING)
            ->count();

        return view('admin.berita-keamanan.index', [
            'berita' => $berita,
            'pendingCount' => $pendingCount,
            'statusFilter' => $statusFilter,
            'statuses' => BeritaKeamanan::STATUS_OPTIONS,
        ]);
    }

    public function create(): View
    {
        return view('admin.berita-keamanan.form', $this->formData(new BeritaKeamanan));
    }

    public function store(Request $request): RedirectResponse
    {
        $attributes = $this->validatedData($request);
        $photo = $attributes['foto'] ?? null;
        unset($attributes['foto']);

        if ($photo !== null) {
            $path = $photo->store('keamanan/berita', 'local');
            if ($path === false) {
                throw new RuntimeException('Foto berita keamanan gagal disimpan.');
            }
            $attributes['foto'] = $path;
        }

        $attributes['status'] = $attributes['is_published']
            ? BeritaKeamanan::STATUS_PUBLISHED
            : BeritaKeamanan::STATUS_DRAFT;
        $berita = BeritaKeamanan::query()->create($attributes);

        return redirect()->route('admin.berita-keamanan.show', $berita)
            ->with('success', 'Berita keamanan berhasil dibuat.');
    }

    public function show(BeritaKeamanan $beritaKeamanan): View
    {
        $beritaKeamanan->load([
            'kecamatan',
            'wilayahLinmas.kecamatan',
            'komentars' => fn (HasMany $query) => $query->latest(),
        ]);

        return view('admin.berita-keamanan.show', ['berita' => $beritaKeamanan]);
    }

    public function edit(BeritaKeamanan $beritaKeamanan): View
    {
        return view('admin.berita-keamanan.form', $this->formData($beritaKeamanan));
    }

    public function update(Request $request, BeritaKeamanan $beritaKeamanan): RedirectResponse
    {
        $attributes = $this->validatedData($request);
        $photo = $attributes['foto'] ?? null;
        unset($attributes['foto']);
        $oldPhoto = $beritaKeamanan->foto;
        $newPhotoPath = null;

        if ($photo !== null) {
            $newPhotoPath = $photo->store('keamanan/berita', 'local');
            if ($newPhotoPath === false) {
                throw new RuntimeException('Foto berita keamanan gagal disimpan.');
            }
            $attributes['foto'] = $newPhotoPath;
        }

        if ($beritaKeamanan->status === BeritaKeamanan::STATUS_PENDING) {
            unset($attributes['is_published']);
        } elseif ($beritaKeamanan->isCitizenSubmission()
            && $beritaKeamanan->status !== BeritaKeamanan::STATUS_PUBLISHED) {
            $attributes['is_published'] = false;
        } else {
            $attributes['status'] = $attributes['is_published']
                ? BeritaKeamanan::STATUS_PUBLISHED
                : BeritaKeamanan::STATUS_DRAFT;
        }

        $beritaKeamanan->update($attributes);

        if ($newPhotoPath !== null && $oldPhoto !== null) {
            Storage::disk('local')->delete($oldPhoto);
        }

        return redirect()->route('admin.berita-keamanan.show', $beritaKeamanan)
            ->with('success', 'Berita keamanan berhasil diperbarui.');
    }

    public function approve(BeritaKeamanan $beritaKeamanan): RedirectResponse
    {
        $this->moderateSubmission($beritaKeamanan, true);

        return redirect()->route('admin.berita-keamanan.show', $beritaKeamanan)
            ->with('success', 'Berita warga disetujui dan berhasil diterbitkan.');
    }

    public function reject(BeritaKeamanan $beritaKeamanan): RedirectResponse
    {
        $this->moderateSubmission($beritaKeamanan, false);

        return redirect()->route('admin.berita-keamanan.show', $beritaKeamanan)
            ->with('success', 'Kiriman berita warga ditolak.');
    }

    public function destroy(BeritaKeamanan $beritaKeamanan): RedirectResponse
    {
        $photo = $beritaKeamanan->foto;
        $beritaKeamanan->delete();

        if ($photo !== null) {
            Storage::disk('local')->delete($photo);
        }

        return redirect()->route('admin.berita-keamanan.index')
            ->with('success', 'Berita keamanan berhasil dihapus.');
    }

    public function photo(BeritaKeamanan $beritaKeamanan): StreamedResponse
    {
        abort_unless($beritaKeamanan->foto, 404);
        abort_unless(Storage::disk('local')->exists($beritaKeamanan->foto), 404);

        return Storage::disk('local')->response(
            $beritaKeamanan->foto,
            null,
            ['X-Content-Type-Options' => 'nosniff'],
        );
    }

    /**
     * @return array{berita: BeritaKeamanan, kecamatans: Collection, wilayahOptions: Collection, categories: array<int, string>}
     */
    private function formData(BeritaKeamanan $berita): array
    {
        $kecamatanId = old('kecamatan_id', $berita->kecamatan_id);

        return [
            'berita' => $berita,
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'wilayahOptions' => $kecamatanId
                ? WilayahLinmas::query()
                    ->where('kecamatan_id', $kecamatanId)
                    ->orderBy('jenis')
                    ->orderBy('nama')
                    ->get()
                : collect(),
            'categories' => BeritaKeamanan::KATEGORI,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request): array
    {
        $attributes = $request->validate([
            'kecamatan_id' => ['required', 'integer', 'exists:kecamatans,id'],
            'wilayah_linmas_id' => [
                'nullable',
                'integer',
                Rule::exists('wilayah_linmas', 'id')->where(
                    'kecamatan_id',
                    $request->input('kecamatan_id'),
                ),
            ],
            'judul' => ['required', 'string', 'max:180'],
            'kategori' => ['required', Rule::in(BeritaKeamanan::KATEGORI)],
            'isi_berita' => ['required', 'string', 'min:10', 'max:50000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'is_published' => ['sometimes', 'boolean'],
        ]);

        $attributes['is_published'] = $request->boolean('is_published');

        return $attributes;
    }

    private function moderateSubmission(BeritaKeamanan $beritaKeamanan, bool $approve): void
    {
        DB::transaction(function () use ($beritaKeamanan, $approve): void {
            $submission = BeritaKeamanan::query()->lockForUpdate()->findOrFail($beritaKeamanan->id);
            abort_unless($submission->status === BeritaKeamanan::STATUS_PENDING, 404);

            $submission->forceFill([
                'status' => $approve
                    ? BeritaKeamanan::STATUS_PUBLISHED
                    : BeritaKeamanan::STATUS_REJECTED,
                'is_published' => $approve,
            ])->save();
        });
    }
}
