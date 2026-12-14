<?php

namespace App\Http\Controllers;

use App\Models\AbsensiLinmas;
use App\Models\PersonelLinmas;
use App\Models\WilayahLinmas;
use App\Services\FormSubmissionTokenManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class LinmasAbsensiController extends Controller
{
    public function show(
        Request $request,
        string $token,
        FormSubmissionTokenManager $tokenManager,
    ): View
    {
        $wilayah = WilayahLinmas::query()
            ->where('qr_token', $token)
            ->with([
                'kecamatan',
                'personelLinmas' => fn ($query) => $query->where('status', 'aktif')->orderBy('nama'),
            ])
            ->firstOrFail();

        $confirmation = null;
        if (session()->has('absensi_confirmed')) {
            $confirmation = AbsensiLinmas::query()
                ->whereKey(session('absensi_confirmed'))
                ->where('wilayah_linmas_id', $wilayah->id)
                ->first();
        }

        return view('public.linmas.absensi.create', [
            'wilayah' => $wilayah,
            'confirmation' => $confirmation,
            'formToken' => $tokenManager->issue($request, 'public.linmas.absensi:'.$wilayah->id),
        ]);
    }

    public function store(
        Request $request,
        string $token,
        FormSubmissionTokenManager $tokenManager,
    ): RedirectResponse
    {
        $wilayah = WilayahLinmas::query()->where('qr_token', $token)->firstOrFail();
        $validated = $request->validate([
            'personel_linmas_id' => [
                'nullable',
                'integer',
                'required_without:nama_personel',
                Rule::exists('personel_linmas', 'id')->where(
                    fn ($query) => $query
                        ->where('wilayah_linmas_id', $wilayah->id)
                        ->where('status', 'aktif'),
                ),
            ],
            'nama_personel' => [
                'nullable',
                'string',
                'required_without:personel_linmas_id',
                'max:255',
            ],
            'jenis_absensi' => ['required', Rule::in(AbsensiLinmas::JENIS_ABSENSI)],
            'catatan_lokasi' => ['nullable', 'string', 'max:2000'],
            'foto_bukti' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'personel_linmas_id.exists' => 'Personel harus terdaftar aktif pada wilayah QR ini.',
            'nama_personel.required_without' => 'Pilih personel atau masukkan nama secara manual.',
            'jenis_absensi.in' => 'Jenis absensi yang dipilih tidak tersedia.',
            'foto_bukti.image' => 'Bukti harus berupa berkas gambar.',
            'foto_bukti.mimes' => 'Bukti foto harus berformat JPG atau PNG.',
            'foto_bukti.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        if (filled($validated['personel_linmas_id'] ?? null) === filled($validated['nama_personel'] ?? null)) {
            throw ValidationException::withMessages([
                'personel_linmas_id' => 'Pilih satu cara pengisian: pilih personel terdaftar atau masukkan nama manual.',
                'nama_personel' => 'Pilih satu cara pengisian: pilih personel terdaftar atau masukkan nama manual.',
            ]);
        }

        $personel = isset($validated['personel_linmas_id'])
            ? PersonelLinmas::query()->findOrFail($validated['personel_linmas_id'])
            : null;
        $namaPersonel = $personel?->nama ?? Str::squish($validated['nama_personel']);
        $waktuAbsen = now();
        $awalHariLokal = $waktuAbsen->copy()
            ->setTimezone(AbsensiLinmas::LOCAL_TIMEZONE)
            ->startOfDay();
        $awalHariLokalUtc = $awalHariLokal->copy()->utc();
        $akhirHariLokalUtc = $awalHariLokal->copy()->endOfDay()->utc();
        $fotoPath = null;

        try {
            $absensi = DB::transaction(function () use ($request, $tokenManager, $wilayah, $validated, $personel, $namaPersonel, $waktuAbsen, $awalHariLokalUtc, $akhirHariLokalUtc, &$fotoPath): AbsensiLinmas {
                WilayahLinmas::query()->whereKey($wilayah->id)->lockForUpdate()->firstOrFail();

                if (in_array($validated['jenis_absensi'], ['masuk', 'pulang'], true)) {
                    $sameDayRecords = AbsensiLinmas::query()
                        ->where('wilayah_linmas_id', $wilayah->id)
                        ->where('jenis_absensi', $validated['jenis_absensi'])
                        ->whereBetween('waktu_absen', [$awalHariLokalUtc, $akhirHariLokalUtc])
                        ->get(['nama_personel', 'personel_linmas_id']);
                    $normalizedName = Str::lower(Str::squish($namaPersonel));

                    if ($sameDayRecords->contains(function (AbsensiLinmas $record) use ($personel, $normalizedName): bool {
                        $sameRegisteredPerson = $personel && (int) $record->personel_linmas_id === $personel->id;
                        $compareNames = ! $personel || $record->personel_linmas_id === null;

                        return $sameRegisteredPerson
                            || ($compareNames && Str::lower(Str::squish($record->nama_personel)) === $normalizedName);
                    })) {
                        throw ValidationException::withMessages([
                            'jenis_absensi' => 'Absensi '.$validated['jenis_absensi'].' untuk personel ini sudah tercatat hari ini.',
                        ]);
                    }
                }

                $tokenManager->consume($request, 'public.linmas.absensi:'.$wilayah->id);
                if ($request->hasFile('foto_bukti')) {
                    $fotoPath = $request->file('foto_bukti')->store('linmas/absensi', 'local');
                    if ($fotoPath === false) {
                        throw new RuntimeException('Foto bukti absensi gagal disimpan.');
                    }
                }

                return AbsensiLinmas::query()->create([
                    'kecamatan_id' => $wilayah->kecamatan_id,
                    'wilayah_linmas_id' => $wilayah->id,
                    'personel_linmas_id' => $personel?->id,
                    'nama_personel' => $namaPersonel,
                    'jenis_absensi' => $validated['jenis_absensi'],
                    'waktu_absen' => $waktuAbsen,
                    'catatan_lokasi' => $validated['catatan_lokasi'] ?? null,
                    'foto_bukti' => $fotoPath,
                ]);
            });
        } catch (Throwable $exception) {
            if ($fotoPath !== null) {
                Storage::disk('local')->delete($fotoPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('public.linmas.absensi.show', $wilayah->qr_token)
            ->with('absensi_confirmed', $absensi->id);
    }
}
