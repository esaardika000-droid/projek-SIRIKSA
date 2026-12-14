@extends('layouts.admin')

@section('title', 'Laporan Keamanan')

@section('content')
    <div class="mb-6">
        <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Keamanan &amp; Linmas</p>
        <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Inbox laporan keamanan</h1>
        <p class="mt-2 text-sm text-slate-600">Laporan masyarakat yang memerlukan peninjauan petugas.</p>
    </div>
    <form method="GET" action="{{ route('admin.laporan-keamanan.index') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-4">
        <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nomor, kategori, atau lokasi kejadian" aria-label="Cari nomor, kategori, atau lokasi kejadian" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
        <div data-searchable-control>
            <label for="security-kecamatan-search" class="sr-only">Cari kecamatan</label>
            <input id="security-kecamatan-search" type="search" name="kecamatan_search" value="{{ request('kecamatan_search') }}" data-select-search placeholder="Cari kecamatan..." class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="kecamatan_id" data-kecamatan-select data-searchable-select class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
                <option value="">Semua kecamatan</option>
                @foreach ($kecamatans as $kecamatan)
                    <option value="{{ $kecamatan->id }}" @selected(($filters['kecamatan_id'] ?? null) == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                @endforeach
            </select>
        </div>
        <div data-searchable-control>
            <label for="security-wilayah-search" class="sr-only">Cari desa atau kelurahan</label>
            <input id="security-wilayah-search" type="search" name="wilayah_search" value="{{ request('wilayah_search') }}" data-select-search placeholder="Cari desa/kelurahan..." @disabled(! ($filters['kecamatan_id'] ?? null)) class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ $filters['wilayah_linmas_id'] ?? '' }}" @disabled(! ($filters['kecamatan_id'] ?? null)) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
                <option value="">Semua desa/kelurahan</option>
                @foreach ($wilayahOptions as $wilayah)
                    <option value="{{ $wilayah->id }}" @selected(($filters['wilayah_linmas_id'] ?? null) == $wilayah->id)>{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}</option>
                @endforeach
            </select>
            <p data-area-error role="status" class="mt-1 text-xs text-rose-700"></p>
        </div>
        <button class="rounded-xl bg-blue-950 px-5 py-2.5 text-sm font-bold text-white"><i class="fa-solid fa-filter mr-2"></i>Filter</button>
    </form>
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-4">Nomor referensi</th><th class="px-5 py-4">Kategori</th><th class="px-5 py-4">Wilayah</th><th class="px-5 py-4">Diterima</th><th class="px-5 py-4">Status</th><th class="px-5 py-4"></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($laporans as $laporan)
                        <tr>
                            <td class="px-5 py-4 font-mono font-bold text-blue-950">{{ $laporan->nomor_tiket }}</td>
                            <td class="px-5 py-4">{{ $laporan->jenis_kejadian }}</td>
                            <td class="px-5 py-4">{{ $laporan->wilayahLinmas->nama }}<span class="block text-xs text-slate-500">{{ $laporan->wilayahLinmas->kecamatan->nama }}</span></td>
                            <td class="px-5 py-4">{{ $laporan->created_at->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $laporan->status === 'baru' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">{{ $laporan->status === 'baru' ? 'Baru' : 'Ditinjau' }}</span></td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('admin.laporan-keamanan.show', $laporan) }}" class="font-bold text-blue-900">Lihat detail <i class="fa-solid fa-arrow-right ml-1"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Tidak ada laporan keamanan yang cocok dengan pencarian atau filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $laporans->links() }}</div>
    </div>
    @include('shared.linmas-area-select')
@endsection
