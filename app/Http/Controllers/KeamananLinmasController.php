<?php

namespace App\Http\Controllers;

use App\Models\BeritaKeamanan;
use App\Models\Kecamatan;
use App\Models\LaporanKeamanan;
use App\Models\PersonelLinmas;
use App\Models\WilayahLinmas;
use App\Services\FormSubmissionTokenManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class KeamananLinmasController extends Controller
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
        ]);
        $kecamatanId = $filters['kecamatan_id'] ?? null;
        $personelQuery = PersonelLinmas::query()
            ->with('wilayahLinmas.kecamatan')
            ->where('status', 'aktif')
            ->when($kecamatanId, fn ($query, $id) => $query->whereHas(
                'wilayahLinmas',
                fn ($wilayahQuery) => $wilayahQuery->where('kecamatan_id', $id),
            ))
            ->when(
                $filters['wilayah_linmas_id'] ?? null,
                fn ($query, $wilayahId) => $query->where('wilayah_linmas_id', $wilayahId),
            )
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where('nama', 'like', '%'.$term.'%'))
            ->orderBy('nama');
        $berita = BeritaKeamanan::query()
            ->with(['kecamatan', 'wilayahLinmas.kecamatan'])
            ->where('is_published', true)
            ->when(
                $kecamatanId,
                fn ($query, $id) => $query->where('kecamatan_id', $id),
            )
            ->when(
                $filters['wilayah_linmas_id'] ?? null,
                fn ($query, $wilayahId) => $query->where('wilayah_linmas_id', $wilayahId),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(8, ['*'], 'berita_page')
            ->withQueryString();

        return view('public.keamanan.index', [
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'wilayahOptions' => $kecamatanId
                ? WilayahLinmas::query()->where('kecamatan_id', $kecamatanId)->orderBy('jenis')->orderBy('nama')->get()
                : collect(),
            'selectedKecamatanId' => $kecamatanId,
            'selectedWilayahId' => $filters['wilayah_linmas_id'] ?? null,
            'filters' => $filters,
            'personel' => $personelQuery->paginate(20)->withQueryString(),
            'berita' => $berita,
        ]);
    }

    public function areas(Kecamatan $kecamatan)
    {
        return response()->json(
            $kecamatan->wilayahLinmas()
                ->orderBy('jenis')
                ->orderBy('nama')
                ->get(['id', 'nama', 'jenis']),
        );
    }

    public function createSecurityReport(
        Request $request,
        FormSubmissionTokenManager $tokenManager,
    ): View {
        return view('public.keamanan.reports.create', [
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'categories' => LaporanKeamanan::KATEGORI_KEJADIAN,
            'formToken' => $tokenManager->issue($request, 'public.security-report.create'),
        ]);
    }

    public function storeSecurityReport(
        Request $request,
        FormSubmissionTokenManager $tokenManager,
    ): RedirectResponse {
        $validated = $request->validate([
            'kecamatan_id' => ['required', 'integer', 'exists:kecamatans,id'],
            'wilayah_linmas_id' => [
                'required',
                'integer',
                Rule::exists('wilayah_linmas', 'id')->where('kecamatan_id', $request->input('kecamatan_id')),
            ],
            'jenis_kejadian' => ['required', Rule::in(LaporanKeamanan::KATEGORI_KEJADIAN)],
            'waktu_kejadian' => ['required', 'date'],
            'lokasi_detail' => ['required', 'string', 'max:5000'],
            'uraian' => ['required', 'string', 'min:10', 'max:10000'],
            'file_bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $path = null;
        try {
            $laporan = DB::transaction(function () use (
                $request,
                $tokenManager,
                $validated,
                &$path,
            ): LaporanKeamanan {
                $tokenManager->consume($request, 'public.security-report.create');

                if ($request->hasFile('file_bukti')) {
                    $path = $request->file('file_bukti')->store('keamanan/bukti', 'local');
                    if ($path === false) {
                        throw new RuntimeException('Bukti laporan keamanan gagal disimpan.');
                    }
                }

                do {
                    $nomorTiket = 'KLM-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
                } while (LaporanKeamanan::query()->where('nomor_tiket', $nomorTiket)->exists());

                return LaporanKeamanan::query()->create([
                    ...$validated,
                    'nomor_tiket' => $nomorTiket,
                    'file_bukti' => $path,
                ]);
            });
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()->route('public.keamanan.receipt', $laporan->nomor_tiket);
    }

    public function receipt(string $nomorTiket): View
    {
        $laporan = LaporanKeamanan::query()
            ->with('wilayahLinmas.kecamatan')
            ->where('nomor_tiket', $nomorTiket)
            ->firstOrFail();

        return view('public.keamanan.reports.receipt', compact('laporan'));
    }
}
