<?php

namespace App\Http\Controllers;

use App\Models\AbsensiLinmas;
use App\Models\KegiatanLinmas;
use App\Models\PersonelLinmas;
use App\Services\FormSubmissionTokenManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KegiatanLinmasAbsensiController extends Controller
{
    public function show(
        Request $request,
        string $token,
        FormSubmissionTokenManager $tokenManager,
    ): View
    {
        $kegiatan = KegiatanLinmas::query()
            ->where('qr_token', $token)
            ->with(['wilayahLinmas.kecamatan', 'personelLinmas'])
            ->firstOrFail();

        $confirmedPersonelId = session('kegiatan_absensi_confirmed');
        $confirmation = $confirmedPersonelId
            ? $kegiatan->personelLinmas->first(
                fn (PersonelLinmas $personel): bool => $personel->id === (int) $confirmedPersonelId
                    && $personel->pivot->hadir_at !== null,
            )
            : null;

        return view('public.linmas.kegiatan.absensi', [
            'kegiatan' => $kegiatan,
            'confirmation' => $confirmation,
            'formToken' => $tokenManager->issue($request, 'public.kegiatan.absensi:'.$kegiatan->id),
        ]);
    }

    public function store(
        Request $request,
        string $token,
        FormSubmissionTokenManager $tokenManager,
    ): RedirectResponse
    {
        $kegiatan = KegiatanLinmas::query()->where('qr_token', $token)->firstOrFail();
        $validated = $request->validate([
            'personel_linmas_id' => [
                'required',
                'integer',
                Rule::exists('kegiatan_linmas_personel', 'personel_linmas_id')
                    ->where('kegiatan_linmas_id', $kegiatan->id),
            ],
        ], [
            'personel_linmas_id.exists' => 'Personel tidak terdaftar sebagai peserta wajib kegiatan ini.',
        ]);

        $today = now(AbsensiLinmas::LOCAL_TIMEZONE)->toDateString();
        $eventDate = $kegiatan->waktu_kegiatan
            ->timezone(AbsensiLinmas::LOCAL_TIMEZONE)
            ->toDateString();

        if ($today !== $eventDate) {
            throw ValidationException::withMessages([
                'personel_linmas_id' => 'Absensi QR kegiatan hanya dapat dicatat pada tanggal kegiatan.',
            ]);
        }

        $personelId = (int) $validated['personel_linmas_id'];
        $attendanceTime = now()->utc();

        DB::transaction(function () use ($request, $tokenManager, $kegiatan, $personelId, $attendanceTime): void {
            $roster = DB::table('kegiatan_linmas_personel')
                ->where('kegiatan_linmas_id', $kegiatan->id)
                ->where('personel_linmas_id', $personelId)
                ->lockForUpdate()
                ->first();

            if (! $roster) {
                throw ValidationException::withMessages([
                    'personel_linmas_id' => 'Personel tidak terdaftar sebagai peserta wajib kegiatan ini.',
                ]);
            }

            if ($roster->hadir_at !== null) {
                throw ValidationException::withMessages([
                    'personel_linmas_id' => 'Kehadiran personel untuk kegiatan ini sudah tercatat.',
                ]);
            }

            $tokenManager->consume($request, 'public.kegiatan.absensi:'.$kegiatan->id);
            DB::table('kegiatan_linmas_personel')
                ->where('kegiatan_linmas_id', $kegiatan->id)
                ->where('personel_linmas_id', $personelId)
                ->update([
                    'hadir_at' => $attendanceTime,
                    'updated_at' => $attendanceTime,
                ]);
        });

        return redirect()
            ->route('public.kegiatan-linmas.absensi.show', $kegiatan->qr_token)
            ->with('kegiatan_absensi_confirmed', $personelId);
    }
}
