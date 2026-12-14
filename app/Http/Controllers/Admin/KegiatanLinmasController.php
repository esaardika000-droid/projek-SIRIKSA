<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbsensiLinmas;
use App\Models\Kecamatan;
use App\Models\KegiatanLinmas;
use App\Models\PersonelLinmas;
use App\Models\WilayahLinmas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KegiatanLinmasController extends Controller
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
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $kegiatans = KegiatanLinmas::query()
            ->with(['wilayahLinmas.kecamatan'])
            ->withCount('personelLinmas')
            ->when(
                $filters['kecamatan_id'] ?? null,
                fn ($query, $id) => $query->whereHas(
                    'wilayahLinmas',
                    fn ($wilayahQuery) => $wilayahQuery->where('kecamatan_id', $id),
                ),
            )
            ->when(
                $filters['wilayah_linmas_id'] ?? null,
                fn ($query, $id) => $query->where('wilayah_linmas_id', $id),
            )
            ->when(
                $filters['q'] ?? null,
                fn ($query, $term) => $query->where('nama', 'like', '%'.$term.'%'),
            )
            ->when(
                $filters['dari'] ?? null,
                fn ($query, $date) => $query->where(
                    'waktu_kegiatan',
                    '>=',
                    Carbon::parse($date, AbsensiLinmas::LOCAL_TIMEZONE)->startOfDay()->utc(),
                ),
            )
            ->when(
                $filters['sampai'] ?? null,
                fn ($query, $date) => $query->where(
                    'waktu_kegiatan',
                    '<=',
                    Carbon::parse($date, AbsensiLinmas::LOCAL_TIMEZONE)->endOfDay()->utc(),
                ),
            )
            ->latest('waktu_kegiatan')
            ->paginate(15)
            ->withQueryString();

        return view('admin.linmas.kegiatan.index', [
            'kegiatans' => $kegiatans,
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'wilayahOptions' => isset($filters['kecamatan_id'])
                ? WilayahLinmas::query()
                    ->where('kecamatan_id', $filters['kecamatan_id'])
                    ->orderBy('jenis')
                    ->orderBy('nama')
                    ->get()
                : collect(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.linmas.kegiatan.form', $this->formData(new KegiatanLinmas));
    }

    public function store(Request $request): RedirectResponse
    {
        [$attributes, $personelIds] = $this->validatedData($request);

        $kegiatan = DB::transaction(function () use ($attributes, $personelIds): KegiatanLinmas {
            $kegiatan = KegiatanLinmas::query()->create($attributes);
            $kegiatan->personelLinmas()->attach($personelIds);

            return $kegiatan;
        });

        return redirect()->route('admin.kegiatan-linmas.qr', $kegiatan)
            ->with('success', 'Jadwal kegiatan dan QR absensi berhasil dibuat.');
    }

    public function show(KegiatanLinmas $kegiatanLinmas): View
    {
        $kegiatanLinmas->load(['wilayahLinmas.kecamatan', 'personelLinmas']);

        return view('admin.linmas.kegiatan.qr', [
            'kegiatan' => $kegiatanLinmas,
            'qrUrl' => route('public.kegiatan-linmas.absensi.show', $kegiatanLinmas->qr_token),
        ]);
    }

    public function edit(KegiatanLinmas $kegiatanLinmas): View
    {
        $kegiatanLinmas->load(['personelLinmas', 'wilayahLinmas.kecamatan']);

        return view('admin.linmas.kegiatan.form', $this->formData($kegiatanLinmas));
    }

    public function update(Request $request, KegiatanLinmas $kegiatanLinmas): RedirectResponse
    {
        [$attributes, $personelIds] = $this->validatedData($request, $kegiatanLinmas);
        $currentPersonelIds = $kegiatanLinmas->personelLinmas()
            ->pluck('personel_linmas.id')
            ->map(static fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();
        $newPersonelIds = collect($personelIds)
            ->map(static fn ($id): int => (int) $id)
            ->sort()
            ->values()
            ->all();
        $hasAttendance = DB::table('kegiatan_linmas_personel')
            ->where('kegiatan_linmas_id', $kegiatanLinmas->id)
            ->whereNotNull('hadir_at')
            ->exists();
        $existingEnd = $kegiatanLinmas->waktu_selesai
            ?? $kegiatanLinmas->waktu_kegiatan->copy()->addHours(2);

        if ($hasAttendance && (
            (int) $attributes['wilayah_linmas_id'] !== $kegiatanLinmas->wilayah_linmas_id
            || ! Carbon::parse($attributes['waktu_kegiatan'])->equalTo($kegiatanLinmas->waktu_kegiatan)
            || ! Carbon::parse($attributes['waktu_selesai'])->equalTo($existingEnd)
            || $newPersonelIds !== $currentPersonelIds
        )) {
            throw ValidationException::withMessages([
                'personel_linmas_ids' => 'Wilayah, jadwal, dan roster tidak dapat diubah setelah absensi pertama tercatat.',
            ]);
        }

        DB::transaction(function () use ($attributes, $newPersonelIds, $kegiatanLinmas, $hasAttendance): void {
            $kegiatanLinmas->update($attributes);

            if (! $hasAttendance) {
                $kegiatanLinmas->personelLinmas()->sync($newPersonelIds);
            }
        });

        return redirect()->route('admin.kegiatan-linmas.index')
            ->with('success', 'Jadwal kegiatan berhasil diperbarui.');
    }

    public function destroy(KegiatanLinmas $kegiatanLinmas): RedirectResponse
    {
        $hasAttendance = DB::table('kegiatan_linmas_personel')
            ->where('kegiatan_linmas_id', $kegiatanLinmas->id)
            ->whereNotNull('hadir_at')
            ->exists();

        if ($hasAttendance) {
            return back()->withErrors([
                'kegiatan' => 'Kegiatan dengan absensi yang sudah tercatat tidak dapat dihapus.',
            ]);
        }

        $kegiatanLinmas->delete();

        return redirect()->route('admin.kegiatan-linmas.index')
            ->with('success', 'Jadwal kegiatan berhasil dihapus.');
    }

    /**
     * @return array{
     *     kegiatan: KegiatanLinmas,
     *     kecamatans: \Illuminate\Database\Eloquent\Collection<int, Kecamatan>,
     *     personels: \Illuminate\Database\Eloquent\Collection<int, PersonelLinmas>,
     *     selectedPersonelIds: list<int>
     * }
     */
    private function formData(KegiatanLinmas $kegiatan): array
    {
        return [
            'kegiatan' => $kegiatan,
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'personels' => PersonelLinmas::query()
                ->where(function ($query) use ($kegiatan): void {
                    $query->where('status', 'aktif');
                    if ($kegiatan->exists) {
                        $query->orWhereIn(
                            'id',
                            $kegiatan->personelLinmas()->select('personel_linmas.id'),
                        );
                    }
                })
                ->with('wilayahLinmas')
                ->orderBy('nama')
                ->get(),
            'selectedPersonelIds' => $kegiatan->exists
                ? $kegiatan->personelLinmas->modelKeys()
                : [],
        ];
    }

    /**
     * @return array{array<string, mixed>, list<int>}
     */
    private function validatedData(Request $request, ?KegiatanLinmas $kegiatan = null): array
    {
        $existingPersonelIds = $kegiatan
            ? $kegiatan->personelLinmas()->pluck('personel_linmas.id')->all()
            : [];

        $validated = $request->validate([
            'kecamatan_id' => ['required', 'integer', 'exists:kecamatans,id'],
            'wilayah_linmas_id' => [
                'required',
                'integer',
                Rule::exists('wilayah_linmas', 'id')->where('kecamatan_id', $request->input('kecamatan_id')),
            ],
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'waktu_kegiatan' => ['required', 'date'],
            'waktu_selesai' => ['required', 'date', 'after:waktu_kegiatan'],
            'personel_linmas_ids' => ['required', 'array', 'min:1'],
            'personel_linmas_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('personel_linmas', 'id')->where(
                    function ($query) use ($request, $existingPersonelIds): void {
                        $query->where('wilayah_linmas_id', $request->input('wilayah_linmas_id'))
                            ->where(function ($statusQuery) use ($existingPersonelIds): void {
                                $statusQuery->where('status', 'aktif');
                                if ($existingPersonelIds !== []) {
                                    $statusQuery->orWhereIn('id', $existingPersonelIds);
                                }
                            });
                    },
                ),
            ],
        ], [
            'personel_linmas_ids.required' => 'Pilih setidaknya satu personel wajib hadir.',
            'personel_linmas_ids.*.exists' => 'Personel wajib berstatus aktif dan terdaftar pada wilayah kegiatan.',
        ]);

        $personelIds = array_map('intval', $validated['personel_linmas_ids']);
        unset($validated['personel_linmas_ids']);
        unset($validated['kecamatan_id']);
        $validated['waktu_kegiatan'] = Carbon::parse(
            $validated['waktu_kegiatan'],
            AbsensiLinmas::LOCAL_TIMEZONE,
        )->utc();
        $validated['waktu_selesai'] = Carbon::parse(
            $validated['waktu_selesai'],
            AbsensiLinmas::LOCAL_TIMEZONE,
        )->utc();

        return [$validated, $personelIds];
    }
}
