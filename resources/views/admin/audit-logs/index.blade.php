@extends('layouts.admin')

@section('title', 'Riwayat Audit')

@section('content')
    <div class="mb-6">
        <p class="text-sm font-bold uppercase tracking-widest text-sky-700">Akuntabilitas perubahan</p>
        <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Riwayat Audit</h1>
        <p class="mt-2 text-sm text-slate-600">Perubahan status laporan, data petugas, publikasi berita, dan visibilitas komentar.</p>
    </div>

    <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="mb-6 grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-5">
        <label class="text-sm font-bold text-slate-700">
            Entitas
            <select name="type" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-normal">
                <option value="">Semua entitas</option>
                @foreach (['laporan' => 'Laporan', 'pemantauan_petugas_satpol_pp' => 'Tugas Petugas Satpol PP', 'petugas_satpol_pp' => 'Petugas Satpol PP', 'berita_keamanan' => 'Berita keamanan', 'komentar_berita_keamanan' => 'Komentar'] as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-bold text-slate-700">
            Aksi
            <select name="action" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-normal">
                <option value="">Semua aksi</option>
                <option value="created" @selected(($filters['action'] ?? '') === 'created')>Dibuat</option>
                <option value="updated" @selected(($filters['action'] ?? '') === 'updated')>Diubah</option>
            </select>
        </label>
        <label class="text-sm font-bold text-slate-700">
            Dari tanggal
            <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
        </label>
        <label class="text-sm font-bold text-slate-700">
            Sampai tanggal
            <input type="date" name="until" value="{{ $filters['until'] ?? '' }}" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
        </label>
        <div class="flex items-end gap-2">
            <button class="rounded-xl bg-blue-950 px-4 py-2.5 text-sm font-bold text-white">Filter</button>
            <a href="{{ route('admin.audit-logs.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700">Reset</a>
        </div>
    </form>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Pengguna</th>
                        <th class="px-5 py-3">Entitas</th>
                        <th class="px-5 py-3">Aksi</th>
                        <th class="px-5 py-3">Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($auditLogs as $auditLog)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $auditLog->created_at->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }} WIB</td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-blue-950">{{ $auditLog->actor?->name ?? 'Sistem' }}</p>
                                @if ($auditLog->actor)
                                    <p class="mt-1 text-xs text-slate-500">{{ $auditLog->actor->email }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-slate-800">{{ str($auditLog->auditable_type)->replace('_', ' ')->title() }}</p>
                                <p class="mt-1 text-xs text-slate-500">ID {{ $auditLog->auditable_id }}</p>
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $auditLog->action === 'created' ? 'Dibuat' : 'Diubah' }}</td>
                            <td class="px-5 py-4">
                                @foreach ((array) $auditLog->after as $field => $newValue)
                                    <p class="text-xs text-slate-600">
                                        <span class="font-bold">{{ str($field)->replace('_', ' ')->title() }}:</span>
                                        {{ data_get($auditLog->before, $field, '—') ?? '—' }} → {{ is_bool($newValue) ? ($newValue ? 'Ya' : 'Tidak') : ($newValue ?? '—') }}
                                    </p>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada riwayat audit yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $auditLogs->links() }}</div>
    </section>
@endsection
