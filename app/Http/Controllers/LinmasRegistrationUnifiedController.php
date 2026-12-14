<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicLinmasRegistrationRequest;
use App\Models\Kecamatan;
use App\Models\LinmasRegistrationToken;
use App\Models\PersonelLinmas;
use App\Models\WilayahLinmas;
use App\Services\FormSubmissionTokenManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LinmasRegistrationUnifiedController extends Controller
{
    public function create(
        Request $request,
        string $token,
        FormSubmissionTokenManager $tokenManager,
    ): Response
    {
        $this->registrationTokenFor($token);

        return response()->view('public.linmas.registration-unified', [
            'token' => $token,
            'kecamatans' => Kecamatan::query()->orderBy('nama')->get(['id', 'nama']),
            'formToken' => $tokenManager->issue($request, 'public.linmas-registration-unified'),
        ])->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    public function store(
        StorePublicLinmasRegistrationRequest $request,
        string $token,
        FormSubmissionTokenManager $tokenManager,
    ): RedirectResponse
    {
        $this->registrationTokenFor($token);
        $validated = $request->validated();
        $registrationArea = DB::transaction(function () use ($request, $tokenManager, $token, $validated): string {
            $this->registrationTokenFor($token, true);
            $tokenManager->consume($request, 'public.linmas-registration-unified');
            $wilayah = WilayahLinmas::query()
                ->with('kecamatan')
                ->findOrFail($validated['wilayah_linmas_id']);

            PersonelLinmas::query()->create([
                'wilayah_linmas_id' => $wilayah->id,
                'nama' => $validated['nama'],
                'jabatan_peran' => $validated['jabatan_peran'],
                'no_hp_posko' => $validated['no_hp_posko'] ?? null,
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'sehat_jasmani' => true,
                'siap_bertugas' => true,
                'status' => 'menunggu_verifikasi',
            ]);

            return ($wilayah->jenis === 'desa' ? 'Desa ' : 'Kelurahan ').$wilayah->nama.' — '.$wilayah->kecamatan->nama;
        });

        $request->session()->flash('registration_area', $registrationArea);

        return redirect()->route('public.linmas-registration.success');
    }

    private function registrationTokenFor(string $token, bool $lockForUpdate = false): LinmasRegistrationToken
    {
        abort_unless(Str::length($token) === 64, 404);

        $query = LinmasRegistrationToken::query()
            ->where('token_hash', hash('sha256', $token));

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }
}
