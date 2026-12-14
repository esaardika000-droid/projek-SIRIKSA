<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function create(): View
    {
        return view('admin.auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authenticate($request, [User::ROLE_ADMIN], 'admin');
        $request->session()->forget('url.intended');

        return redirect()->route('admin.dashboard');
    }

    public function createPetugas(): View
    {
        return view('petugas.auth.login');
    }

    public function storePetugas(Request $request): RedirectResponse
    {
        $this->authenticate(
            $request,
            [User::ROLE_PETUGAS],
            'petugas',
            fn (User $user): bool => $user->petugasSatpolPp !== null
                && $user->petugasSatpolPp->status_tugas !== 'nonaktif',
        );
        $request->session()->forget('url.intended');

        return redirect()->route('petugas.tugas.index');
    }

    public function createPublic(): View
    {
        return view('public.auth.login');
    }

    public function storePublic(Request $request): RedirectResponse
    {
        $this->authenticate($request, [User::ROLE_WARGA], 'public');

        return redirect()->route('public.portal');
    }

    public function createPublicAccount(): View
    {
        return view('public.auth.register');
    }

    public function storePublicAccount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $user = User::query()->create([
            ...$validated,
            'role' => User::ROLE_WARGA,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('public.portal')
            ->with('success', 'Akun publik berhasil dibuat. Anda sudah masuk.');
    }

    public function destroyPublic(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('public.home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $loginRoute = $request->user()?->role === User::ROLE_PETUGAS
            ? route('petugas.login')
            : route('login');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($loginRoute);
    }

    /**
     * @param  array<int, string>  $allowedRoles
     */
    private function authenticate(
        Request $request,
        array $allowedRoles,
        string $scope,
        ?Closure $isEligible = null,
    ): void {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $key = $scope.'|'.strtolower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Silakan coba kembali dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        $authenticated = Auth::attempt($credentials);
        $user = Auth::user();

        if (! $authenticated
            || ! ($user instanceof User)
            || ! in_array($user->role, $allowedRoles, true)
            || ($isEligible !== null && ! $isEligible($user))) {
            Auth::logout();
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
    }
}
