<?php

namespace App\Http\Controllers;

use App\Models\Kecamatan;
use App\Models\Laporan;
use App\Models\PemantauanPetugasSatpolPp;
use App\Models\PetugasSatpolPp;
use App\Models\WilayahLinmas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(Laporan::STATUSES)],
            'q' => ['nullable', 'string', 'max:255'],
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
        ]);

        $laporans = Laporan::query()
            ->with(['layanan', 'wilayahLinmas.kecamatan'])
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($validated['kecamatan_id'] ?? null, fn ($query, $id) => $query->whereHas(
                'wilayahLinmas',
                fn ($wilayahQuery) => $wilayahQuery->where('kecamatan_id', $id),
            ))
            ->when($validated['wilayah_linmas_id'] ?? null, fn ($query, $id) => $query->where('wilayah_linmas_id', $id))
            ->when($validated['q'] ?? null, function ($query, $term) {
                $query->where(function ($subQuery) use ($term) {
                    $subQuery->where('nomor_tiket', 'like', '%'.$term.'%')
                        ->orWhere('nama_pelapor', 'like', '%'.$term.'%');
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.reports.index', [
            'laporans' => $laporans,
            'filters' => $validated,
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'wilayahOptions' => isset($validated['kecamatan_id'])
                ? WilayahLinmas::query()
                    ->where('kecamatan_id', $validated['kecamatan_id'])
                    ->orderBy('jenis')
                    ->orderBy('nama')
                    ->get()
                : collect(),
        ]);
    }

    public function show(Laporan $laporan): View
    {
        $laporan->load([
            'layanan',
            'ulasan',
            'wilayahLinmas.kecamatan',
            'pemantauans.petugasSatpolPp',
            'pemantauans.handoffs',
        ]);

        return view('admin.reports.show', [
            'laporan' => $laporan,
            'assignablePetugas' => PetugasSatpolPp::query()
                ->whereNotNull('user_id')
                ->whereIn('status_tugas', PetugasSatpolPp::STATUS_DAPAT_DITUGASKAN)
                ->orderBy('regu_bidang')
                ->orderBy('nama')
                ->get(['id', 'nama', 'regu_bidang']),
        ]);
    }

    public function assign(Request $request, Laporan $laporan): RedirectResponse
    {
        $validated = $request->validate([
            'petugas_satpol_pp_id' => [
                'required',
                'integer',
                Rule::exists('petugas_satpol_pps', 'id')->where(
                    fn ($query) => $query
                        ->whereNotNull('user_id')
                        ->whereIn('status_tugas', PetugasSatpolPp::STATUS_DAPAT_DITUGASKAN),
                ),
            ],
            'prioritas' => ['required', Rule::in(PemantauanPetugasSatpolPp::PRIORITAS)],
            'catatan_tindak_lanjut' => ['nullable', 'string', 'max:5000'],
        ], [
            'petugas_satpol_pp_id.exists' => 'Pilih petugas aktif yang sudah memiliki akun login.',
        ]);

        if (! in_array($laporan->status, Laporan::OPEN_STATUSES, true)) {
            throw ValidationException::withMessages([
                'laporan' => 'Penugasan hanya dapat dibuat untuk laporan yang masih terbuka.',
            ]);
        }

        $layanan = $laporan->layanan;
        if ($layanan->standar_waktu_menit === null) {
            throw ValidationException::withMessages([
                'layanan_id' => 'Atur SLA numerik pada Standar Layanan sebelum menugaskan laporan ini.',
            ]);
        }

        DB::transaction(function () use ($validated, $laporan, $layanan, $request): void {
            $lockedLaporan = Laporan::query()->lockForUpdate()->findOrFail($laporan->id);

            if ($lockedLaporan->pemantauans()->exists()) {
                throw ValidationException::withMessages([
                    'laporan' => 'Laporan ini sudah memiliki riwayat tugas; gunakan serah-terima untuk mengganti petugas.',
                ]);
            }

            $petugas = PetugasSatpolPp::query()
                ->whereKey($validated['petugas_satpol_pp_id'])
                ->whereNotNull('user_id')
                ->whereIn('status_tugas', PetugasSatpolPp::STATUS_DAPAT_DITUGASKAN)
                ->firstOrFail();
            $deadline = $lockedLaporan->deadline_at
                ?? $lockedLaporan->created_at->copy()->addMinutes($layanan->standar_waktu_menit);

            if ($lockedLaporan->deadline_at === null) {
                $lockedLaporan->forceFill(['deadline_at' => $deadline])->save();
            }

            $lockedLaporan->pemantauans()->create([
                'petugas_satpol_pp_id' => $petugas->id,
                'assigned_by_user_id' => $request->user()->id,
                'layanan_id' => $layanan->id,
                'jenis_layanan_tugas' => $layanan->nama_layanan,
                'status_tugas' => 'siaga',
                'prioritas' => $validated['prioritas'],
                'catatan_tindak_lanjut' => $validated['catatan_tindak_lanjut'] ?? null,
                'standar_waktu_menit' => $layanan->standar_waktu_menit,
                'deadline_at' => $deadline,
                'sesuai_prosedur' => false,
                'prosedur_sesuai' => false,
                'sesuai_biaya' => false,
                'status_biaya' => 'gratis',
            ]);

            $lockedLaporan->update(['status' => 'diproses']);
        });

        return redirect()->route('admin.laporan.show', $laporan)
            ->with('success', 'Laporan berhasil ditugaskan. SLA dihitung dari waktu laporan diterima.');
    }

    public function update(Request $request, Laporan $laporan): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Laporan::STATUSES)],
            'catatan_petugas' => ['nullable', 'string', 'max:10000'],
            'file_hasil' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $newFile = null;
        if ($request->hasFile('file_hasil')) {
            $newFile = $request->file('file_hasil')->store('laporan/hasil', 'local');
            if ($newFile === false) {
                throw new RuntimeException('Berkas hasil laporan gagal disimpan.');
            }
        }

        if ($validated['status'] === 'selesai' && ! $newFile && ! $laporan->file_hasil) {
            return back()->withErrors([
                'file_hasil' => 'Unggah berkas hasil sebelum menetapkan laporan sebagai selesai.',
            ])->withInput();
        }

        $oldFile = $laporan->file_hasil;
        $completedAt = $laporan->completed_at;
        if ($validated['status'] === 'selesai' && ! $completedAt) {
            $completedAt = now();
        } elseif ($validated['status'] !== 'selesai') {
            $completedAt = null;
        }

        $laporan->update([
            'status' => $validated['status'],
            'catatan_petugas' => $validated['catatan_petugas'] ?? null,
            'file_hasil' => $newFile ?? $oldFile,
            'completed_at' => $completedAt,
        ]);

        if ($newFile && $oldFile) {
            Storage::disk('local')->delete($oldFile);
        }

        return redirect()->route('admin.laporan.show', $laporan)->with('success', 'Tindak lanjut laporan berhasil diperbarui.');
    }

    public function downloadAttachment(Laporan $laporan)
    {
        abort_unless($laporan->file_persyaratan, 404);
        abort_unless(Storage::disk('local')->exists($laporan->file_persyaratan), 404);

        return Storage::disk('local')->download($laporan->file_persyaratan);
    }

    public function reports(Request $request): View
    {
        $validated = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'status' => ['nullable', Rule::in(Laporan::STATUSES)],
            'q' => ['nullable', 'string', 'max:255'],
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
        ]);

        $laporans = Laporan::query()
            ->with(['layanan', 'wilayahLinmas.kecamatan'])
            ->when($validated['dari'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($validated['sampai'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($validated['kecamatan_id'] ?? null, fn ($query, $id) => $query->whereHas(
                'wilayahLinmas',
                fn ($wilayahQuery) => $wilayahQuery->where('kecamatan_id', $id),
            ))
            ->when($validated['wilayah_linmas_id'] ?? null, fn ($query, $id) => $query->where('wilayah_linmas_id', $id))
            ->when($validated['q'] ?? null, function ($query, $term) {
                $query->where(function ($subQuery) use ($term) {
                    $subQuery->where('nomor_tiket', 'like', '%'.$term.'%')
                        ->orWhere('nama_pelapor', 'like', '%'.$term.'%');
                });
            })
            ->latest()
            ->get();

        return view('admin.reports.print', [
            'laporans' => $laporans,
            'filters' => $validated,
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'wilayahOptions' => isset($validated['kecamatan_id'])
                ? WilayahLinmas::query()
                    ->where('kecamatan_id', $validated['kecamatan_id'])
                    ->orderBy('jenis')
                    ->orderBy('nama')
                    ->get()
                : collect(),
        ]);
    }
}
