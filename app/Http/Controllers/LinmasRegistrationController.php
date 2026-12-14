<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePublicLinmasRegistrationRequest;
use App\Models\WilayahLinmas;
use App\Services\FormSubmissionTokenManager;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LinmasRegistrationController extends Controller
{
    public function create(
        Request $request,
        string $token,
        FormSubmissionTokenManager $tokenManager,
    ): Response
    {
        $wilayah = $this->wilayahForToken($token);

        return response()->view('public.linmas.registration', [
            'wilayah' => $wilayah,
            'token' => $token,
            'formToken' => $tokenManager->issue($request, 'public.linmas-registration:'.$wilayah->id),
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
        $wilayah = $this->wilayahForToken($token);
        $validated = $request->validated();

        DB::transaction(function () use ($request, $tokenManager, $wilayah, $validated): void {
            $tokenManager->consume($request, 'public.linmas-registration:'.$wilayah->id);
            $wilayah->personelLinmas()->create([
                ...$validated,
                'status' => 'menunggu_verifikasi',
                'sehat_jasmani' => true,
                'siap_bertugas' => true,
            ]);
        });

        $namaWilayah = ($wilayah->jenis === 'desa' ? 'Desa ' : 'Kelurahan ').$wilayah->nama;

        return redirect()->route('public.linmas-registration.success')
            ->with('registration_area', $namaWilayah.' — '.$wilayah->kecamatan->nama);
    }

    public function success(): RedirectResponse|View
    {
        $registrationArea = session()->pull('registration_area');

        if (! is_string($registrationArea)) {
            return redirect()->route('public.home');
        }

        return view('public.linmas.registration-success', [
            'registrationArea' => $registrationArea,
        ]);
    }

    private function wilayahForToken(string $token): WilayahLinmas
    {
        abort_unless(strlen($token) === 64, 404);

        return WilayahLinmas::query()
            ->with('kecamatan')
            ->where('registration_token_hash', hash('sha256', $token))
            ->firstOrFail();
    }
}
