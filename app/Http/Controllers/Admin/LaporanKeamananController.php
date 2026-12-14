<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kecamatan;
use App\Models\LaporanKeamanan;
use App\Models\WilayahLinmas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LaporanKeamananController extends Controller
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

        $laporans = LaporanKeamanan::query()
            ->with('wilayahLinmas.kecamatan')
            ->when($filters['kecamatan_id'] ?? null, fn ($query, $id) => $query->whereHas(
                'wilayahLinmas',
                fn ($wilayahQuery) => $wilayahQuery->where('kecamatan_id', $id),
            ))
            ->when($filters['wilayah_linmas_id'] ?? null, fn ($query, $id) => $query->where('wilayah_linmas_id', $id))
            ->when($filters['q'] ?? null, function ($query, $term) {
                $query->where(function ($subQuery) use ($term) {
                    $subQuery->where('nomor_tiket', 'like', '%'.$term.'%')
                        ->orWhere('jenis_kejadian', 'like', '%'.$term.'%')
                        ->orWhere('lokasi_detail', 'like', '%'.$term.'%');
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.keamanan.index', [
            'laporans' => $laporans,
            'filters' => $filters,
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'wilayahOptions' => isset($filters['kecamatan_id'])
                ? WilayahLinmas::query()
                    ->where('kecamatan_id', $filters['kecamatan_id'])
                    ->orderBy('jenis')
                    ->orderBy('nama')
                    ->get()
                : collect(),
        ]);
    }

    public function show(LaporanKeamanan $laporanKeamanan): View
    {
        $laporanKeamanan->load('wilayahLinmas.kecamatan');

        return view('admin.keamanan.show', ['laporan' => $laporanKeamanan]);
    }

    public function downloadEvidence(LaporanKeamanan $laporanKeamanan)
    {
        abort_unless($laporanKeamanan->file_bukti, 404);
        abort_unless(Storage::disk('local')->exists($laporanKeamanan->file_bukti), 404);

        return Storage::disk('local')->download($laporanKeamanan->file_bukti);
    }
}
