@extends('layouts.admin')

@section('title', 'Kelola Akun')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Administrasi petugas</p>
            <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Kelola Akun</h1>
            <p class="mt-2 text-sm text-slate-600">Atur akun dan peran Admin atau Petugas SIRIKSA.</p>
        </div>
        <a href="{{ route('admin.users.create') }}" class="w-fit rounded-xl bg-blue-950 px-4 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-user-plus mr-2"></i>Tambah Akun</a>
    </div>

    <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Email</th><th class="px-5 py-3">Peran</th><th class="px-5 py-3 text-right">Tindakan</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr>
                            <td class="px-5 py-4 font-bold text-slate-900">{{ $user->name }}</td>
                            <td class="px-5 py-4 text-slate-600">{{ $user->email }}</td>
                            <td class="px-5 py-4"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $user->role === \App\Models\User::ROLE_ADMIN ? 'bg-blue-100 text-blue-900' : 'bg-emerald-100 text-emerald-800' }}">{{ $user->role === \App\Models\User::ROLE_ADMIN ? 'Admin' : 'Petugas' }}</span></td>
                            <td class="px-5 py-4">
                                <div class="flex justify-end gap-3">
                                    <a href="{{ route('admin.users.edit', $user) }}" class="font-bold text-blue-900 hover:text-emerald-700">Ubah</a>
                                    @if ($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Hapus akun ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="font-bold text-rose-700 hover:text-rose-900">Hapus</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Akun Anda</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada akun petugas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $users->links() }}</div>
    </div>
@endsection
