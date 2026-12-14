<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::query()
                ->select(['id', 'name', 'email', 'role'])
                ->orderBy('name')
                ->orderBy('id')
                ->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['nullable', 'string', Rule::in(User::ROLES)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $validated['role'] = $validated['role'] ?? User::ROLE_PETUGAS;

        User::query()->create($validated);

        return redirect()->route('admin.users.index')
            ->with('success', 'Akun berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'role' => ['required', 'string', Rule::in(User::ROLES)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if ($user->id === $request->user()->id
            && $user->role === User::ROLE_ADMIN
            && $validated['role'] !== User::ROLE_ADMIN) {
            throw ValidationException::withMessages([
                'role' => 'Anda tidak dapat menurunkan peran akun Admin yang sedang digunakan.',
            ]);
        }

        if ($user->petugasSatpolPp()->exists()
            && $validated['role'] !== User::ROLE_PETUGAS) {
            throw ValidationException::withMessages([
                'role' => 'Lepaskan tautan profil petugas sebelum mengubah peran akun ini.',
            ]);
        }

        $attributes = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
        ];

        if (filled($validated['password'] ?? null)) {
            $attributes['password'] = $validated['password'];
        }

        DB::transaction(function () use ($user, $validated, $attributes): void {
            $this->ensureAnAdministratorRemains($user, $validated['role']);
            $user->update($attributes);
        });

        return redirect()->route('admin.users.index')
            ->with('success', 'Informasi akun berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages([
                'user' => 'Anda tidak dapat menghapus akun yang sedang digunakan.',
            ]);
        }

        if ($user->petugasSatpolPp()->exists()) {
            throw ValidationException::withMessages([
                'user' => 'Lepaskan tautan profil petugas sebelum menghapus akun ini.',
            ]);
        }

        DB::transaction(function () use ($user): void {
            $this->ensureAnAdministratorRemains($user, null);
            $user->delete();
        });

        return redirect()->route('admin.users.index')
            ->with('success', 'Akun berhasil dihapus.');
    }

    private function ensureAnAdministratorRemains(User $user, ?string $newRole): void
    {
        if ($user->role !== User::ROLE_ADMIN || $newRole === User::ROLE_ADMIN) {
            return;
        }

        $administrators = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->lockForUpdate()
            ->get(['id']);

        if ($administrators->count() <= 1) {
            throw ValidationException::withMessages([
                'role' => 'Setidaknya satu akun Admin harus tetap tersedia.',
            ]);
        }
    }
}
