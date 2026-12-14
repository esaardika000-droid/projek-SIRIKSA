<form method="POST" action="{{ $action }}" class="max-w-3xl space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-7">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div>
        <label for="name" class="mb-2 block text-sm font-bold text-slate-700">Nama lengkap</label>
        <input id="name" name="name" type="text" value="{{ old('name', $user?->name) }}" required maxlength="255" autocomplete="name" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
    </div>

    <div>
        <label for="email" class="mb-2 block text-sm font-bold text-slate-700">Alamat email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $user?->email) }}" required maxlength="255" autocomplete="email" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
    </div>

    <div>
        <label for="role" class="mb-2 block text-sm font-bold text-slate-700">Peran akun</label>
        <select id="role" name="role" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
            <option value="{{ \App\Models\User::ROLE_PETUGAS }}" @selected(old('role', $user?->role ?? \App\Models\User::ROLE_PETUGAS) === \App\Models\User::ROLE_PETUGAS)>Petugas</option>
            <option value="{{ \App\Models\User::ROLE_ADMIN }}" @selected(old('role', $user?->role ?? \App\Models\User::ROLE_PETUGAS) === \App\Models\User::ROLE_ADMIN)>Admin</option>
            <option value="{{ \App\Models\User::ROLE_WARGA }}" @selected(old('role', $user?->role ?? \App\Models\User::ROLE_PETUGAS) === \App\Models\User::ROLE_WARGA)>Warga</option>
        </select>
    </div>

    <div>
        <label for="password" class="mb-2 block text-sm font-bold text-slate-700">{{ $user ? 'Kata sandi baru (opsional)' : 'Kata sandi' }}</label>
        <input id="password" name="password" type="password" @required(! $user) minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
        <p class="mt-2 text-xs text-slate-500">Minimal 8 karakter. Kata sandi tidak pernah ditampilkan kembali.</p>
    </div>

    <div>
        <label for="password_confirmation" class="mb-2 block text-sm font-bold text-slate-700">Konfirmasi kata sandi{{ $user ? ' baru' : '' }}</label>
        <input id="password_confirmation" name="password_confirmation" type="password" @required(! $user) minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
    </div>

    <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5">
        <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-floppy-disk mr-2"></i>Simpan Akun</button>
        <a href="{{ route('admin.users.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">Batal</a>
    </div>
</form>
