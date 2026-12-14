@extends('layouts.admin')

@section('title', 'Personel Linmas')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div><p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Keamanan &amp; Linmas</p><h1 class="mt-1 text-3xl font-extrabold text-blue-950">Personel Linmas</h1><p class="mt-2 text-sm text-slate-600">Kelola personel dan tinjau pendaftaran baru per desa atau kelurahan.</p></div>
        <a href="{{ route('admin.personel-linmas.create') }}" class="w-fit rounded-xl bg-blue-950 px-4 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-plus mr-2"></i>Tambah personel</a>
    </div>
    @php
        $pendingFilter = array_merge(request()->except('page'), ['status' => 'menunggu_verifikasi']);
        $statusLabels = [
            'aktif' => 'Aktif',
            'nonaktif' => 'Nonaktif',
            'menunggu_verifikasi' => 'Menunggu verifikasi',
            'ditolak' => 'Ditolak',
        ];
        $statusStyles = [
            'aktif' => 'bg-emerald-100 text-emerald-800',
            'nonaktif' => 'bg-slate-100 text-slate-600',
            'menunggu_verifikasi' => 'bg-amber-100 text-amber-800',
            'ditolak' => 'bg-rose-100 text-rose-800',
        ];
    @endphp
    <div class="mb-4">
        <a href="{{ route('admin.personel-linmas.index', $pendingFilter) }}" class="inline-flex items-center gap-2 rounded-full border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-bold text-amber-900 hover:bg-amber-100">
            Pendaftar baru
            <span class="rounded-full bg-amber-200 px-2 py-0.5 text-xs">{{ $statusCounts['menunggu_verifikasi'] ?? 0 }}</span>
        </a>
    </div>
    <form method="GET" action="{{ route('admin.personel-linmas.index') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-5">
        <div data-searchable-control>
            <label for="personel-kecamatan-search" class="sr-only">Cari kecamatan</label>
            <input id="personel-kecamatan-search" type="search" name="kecamatan_search" value="{{ request('kecamatan_search') }}" data-select-search placeholder="Cari kecamatan..." class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="kecamatan_id" data-kecamatan-select data-searchable-select class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
                <option value="">Semua kecamatan</option>
                @foreach ($kecamatans as $kecamatan)
                    <option value="{{ $kecamatan->id }}" @selected(request('kecamatan_id') == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                @endforeach
            </select>
        </div>
        <div data-searchable-control>
            <label for="personel-wilayah-search" class="sr-only">Cari desa atau kelurahan</label>
            <input id="personel-wilayah-search" type="search" name="wilayah_search" value="{{ request('wilayah_search') }}" data-select-search placeholder="Cari desa/kelurahan..." @disabled(! request('kecamatan_id')) class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ request('wilayah_linmas_id') }}" @disabled(! request('kecamatan_id')) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
                <option value="">Semua desa/kelurahan</option>
                @foreach ($wilayahOptions as $wilayah)
                    <option value="{{ $wilayah->id }}" @selected(request('wilayah_linmas_id') == $wilayah->id)>{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}</option>
                @endforeach
            </select>
            <p data-area-error role="status" class="mt-1 text-xs text-rose-700"></p>
        </div>
        <input name="q" value="{{ request('q') }}" placeholder="Cari nama personel" aria-label="Cari nama personel" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
        <select name="status" aria-label="Filter status personel" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
            <option value="">Semua status</option>
            @foreach ($statusLabels as $status => $label)
                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="rounded-xl bg-blue-950 px-5 py-2.5 text-sm font-bold text-white"><i class="fa-solid fa-filter mr-2"></i>Filter</button>
    </form>
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-4">Nama personel</th><th class="px-5 py-4">Peran</th><th class="px-5 py-4">Wilayah</th><th class="px-5 py-4">Kontak posko</th><th class="px-5 py-4">Status</th><th class="px-5 py-4"></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($personel as $item)
                        <tr>
                            <td class="px-5 py-4 font-semibold">
                                {{ $item->nama }}
                                @if ($item->tanggal_lahir || $item->sehat_jasmani !== null || $item->siap_bertugas !== null)
                                    <div class="mt-2 space-y-1 text-xs font-normal text-slate-500">
                                        <p>Usia: {{ $item->usia !== null ? $item->usia.' tahun' : 'Belum diisi' }}</p>
                                        <p>Sehat jasmani: {{ $item->sehat_jasmani === null ? 'Belum diisi' : ($item->sehat_jasmani ? 'Ya' : 'Tidak') }}</p>
                                        <p>Siap bertugas: {{ $item->siap_bertugas === null ? 'Belum diisi' : ($item->siap_bertugas ? 'Ya' : 'Tidak') }}</p>
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-4">{{ $item->jabatan_peran }}</td>
                            <td class="px-5 py-4">{{ $item->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $item->wilayahLinmas->nama }}<span class="block text-xs text-slate-500">{{ $item->wilayahLinmas->kecamatan->nama }}</span></td>
                            <td class="px-5 py-4">{{ $item->no_hp_posko ?: '-' }}</td>
                            <td class="px-5 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $statusStyles[$item->status] ?? 'bg-slate-100 text-slate-600' }}">{{ $statusLabels[$item->status] ?? $item->status }}</span>
                                @if ($item->catatan_penolakan)
                                    <p class="mt-2 max-w-xs text-xs text-rose-700">Alasan: {{ $item->catatan_penolakan }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex flex-col items-end gap-3">
                                    @if ($item->status === 'menunggu_verifikasi')
                                        @can('manage-users')
                                            <form method="POST" action="{{ route('admin.personel-linmas.approve', $item) }}">
                                                @csrf
                                                <button class="whitespace-nowrap rounded-lg bg-emerald-700 px-3 py-2 text-xs font-bold text-white hover:bg-emerald-800">Terima</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.personel-linmas.reject', $item) }}" class="w-56 space-y-2 text-left">
                                                @csrf
                                                <label for="catatan-penolakan-{{ $item->id }}" class="sr-only">Alasan penolakan opsional</label>
                                                <textarea id="catatan-penolakan-{{ $item->id }}" name="catatan_penolakan" rows="2" maxlength="2000" placeholder="Alasan penolakan (opsional)" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-xs"></textarea>
                                                <button class="rounded-lg bg-rose-700 px-3 py-2 text-xs font-bold text-white hover:bg-rose-800">Tolak</button>
                                            </form>
                                        @endcan
                                    @endif
                                    <div class="flex justify-end gap-3">
                                        <a href="{{ route('admin.personel-linmas.edit', $item) }}" class="font-bold text-blue-900">Ubah</a>
                                        @if ($item->status !== 'menunggu_verifikasi')
                                            <form method="POST" action="{{ route('admin.personel-linmas.destroy', $item) }}" onsubmit="return confirm('Hapus personel Linmas ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="font-bold text-rose-700">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Belum ada personel yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $personel->links() }}</div>
    </div>
    @include('shared.linmas-area-select')
@endsection
