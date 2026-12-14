<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbsensiLinmas;
use App\Models\Kecamatan;
use App\Models\WilayahLinmas;
use App\Services\LinmasAttendanceMapData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AbsensiLinmasController extends Controller
{
    public function index(Request $request, LinmasAttendanceMapData $attendanceMapData): View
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
            'jenis_absensi' => ['nullable', Rule::in(AbsensiLinmas::JENIS_ABSENSI)],
            'q' => ['nullable', 'string', 'max:255'],
            'qr_kecamatan_id' => ['nullable', 'integer', 'exists:kecamatans,id'],
            'qr_wilayah_id' => [
                'nullable',
                'integer',
                Rule::exists('wilayah_linmas', 'id')->where(
                    fn ($query) => $request->filled('qr_kecamatan_id')
                        ? $query->where('kecamatan_id', $request->input('qr_kecamatan_id'))
                        : $query,
                ),
            ],
        ]);

        $query = AbsensiLinmas::query()
            ->with(['kecamatan', 'wilayahLinmas', 'personelLinmas'])
            ->when($filters['kecamatan_id'] ?? null, fn ($query, $id) => $query->where('kecamatan_id', $id))
            ->when($filters['wilayah_linmas_id'] ?? null, fn ($query, $id) => $query->where('wilayah_linmas_id', $id))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where('nama_personel', 'like', '%'.$term.'%'))
            ->when($filters['dari'] ?? null, fn ($query, $date) => $query->where(
                'waktu_absen',
                '>=',
                Carbon::parse($date, AbsensiLinmas::LOCAL_TIMEZONE)->startOfDay()->utc(),
            ))
            ->when($filters['sampai'] ?? null, fn ($query, $date) => $query->where(
                'waktu_absen',
                '<=',
                Carbon::parse($date, AbsensiLinmas::LOCAL_TIMEZONE)->endOfDay()->utc(),
            ))
            ->when($filters['jenis_absensi'] ?? null, fn ($query, $jenis) => $query->where('jenis_absensi', $jenis))
            ->latest('waktu_absen');

        $qrWilayah = isset($filters['qr_wilayah_id'])
            ? WilayahLinmas::query()
                ->with('kecamatan')
                ->findOrFail($filters['qr_wilayah_id'])
            : null;

        $attendanceMap = $attendanceMapData->forFilters($filters);
        $absensi = $query->paginate(20)->withQueryString();
        $openMasukIds = AbsensiLinmas::query()
            ->whereIn('id', $absensi->getCollection()->modelKeys())
            ->currentMasuk()
            ->pluck('id')
            ->all();

        return view('admin.linmas.absensi.index', [
            'absensi' => $absensi,
            'openMasukIds' => $openMasukIds,
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(),
            'wilayahOptions' => isset($filters['kecamatan_id'])
                ? WilayahLinmas::query()->where('kecamatan_id', $filters['kecamatan_id'])->orderBy('jenis')->orderBy('nama')->get()
                : collect(),
            'qrWilayahOptions' => isset($filters['qr_kecamatan_id'])
                ? WilayahLinmas::query()->where('kecamatan_id', $filters['qr_kecamatan_id'])->orderBy('jenis')->orderBy('nama')->get()
                : collect(),
            'qrWilayah' => $qrWilayah,
            'qrUrl' => $qrWilayah ? route('public.linmas.absensi.show', $qrWilayah->qr_token) : null,
            'attendanceMap' => $attendanceMap,
            'filters' => $filters,
        ]);
    }

    public function rotateToken(WilayahLinmas $wilayahLinmas): RedirectResponse
    {
        do {
            $token = Str::random(64);
        } while (WilayahLinmas::query()->where('qr_token', $token)->exists());

        $wilayahLinmas->qr_token = $token;
        $wilayahLinmas->save();

        return redirect()
            ->route('admin.absensi-linmas.index', [
                'qr_kecamatan_id' => $wilayahLinmas->kecamatan_id,
                'qr_wilayah_id' => $wilayahLinmas->id,
            ])
            ->with('success', 'Token QR wilayah berhasil diperbarui. QR lama tidak dapat digunakan lagi.');
    }

    public function markAsPulang(AbsensiLinmas $absensiLinmas): RedirectResponse
    {
        $updated = AbsensiLinmas::query()
            ->whereKey($absensiLinmas->getKey())
            ->currentMasuk()
            ->update([
                'jenis_absensi' => 'pulang',
                'waktu_absen' => now(),
            ]);

        if ($updated !== 1) {
            throw ValidationException::withMessages([
                'jenis_absensi' => 'Hanya catatan absensi Masuk yang dapat diubah menjadi Pulang.',
            ]);
        }

        return redirect()
            ->back()
            ->with('success', 'Absensi berhasil diubah menjadi Pulang.');
    }

    public function downloadEvidence(AbsensiLinmas $absensiLinmas)
    {
        abort_unless($absensiLinmas->foto_bukti, 404);
        abort_unless(Storage::disk('local')->exists($absensiLinmas->foto_bukti), 404);

        return Storage::disk('local')->download($absensiLinmas->foto_bukti);
    }
}
