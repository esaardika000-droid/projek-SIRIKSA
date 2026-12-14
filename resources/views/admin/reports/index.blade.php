@extends('layouts.admin')

@section('title', 'Data Laporan')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div><p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Pengelolaan pengaduan</p><h1 class="mt-1 text-3xl font-extrabold text-blue-950">Data laporan</h1><p class="mt-2 text-sm text-slate-600">Tinjau pengajuan dan perbarui tindak lanjutnya.</p></div>
        <a href="{{ route('admin.laporan.reports') }}" class="w-fit rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50"><i class="fa-solid fa-print mr-2"></i>Cetak rekap</a>
    </div>
    <form method="GET" action="{{ route('admin.laporan.index') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-4">
        <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nomor tiket atau nama pelapor" aria-label="Cari nomor tiket atau nama pelapor" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
        <div data-searchable-control>
            <label for="laporan-kecamatan-search" class="sr-only">Cari kecamatan</label>
            <input id="laporan-kecamatan-search" type="search" name="kecamatan_search" value="{{ request('kecamatan_search') }}" data-select-search placeholder="Cari kecamatan..." class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="kecamatan_id" data-kecamatan-select data-searchable-select class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
                <option value="">Semua kecamatan</option>
                @foreach ($kecamatans as $kecamatan)
                    <option value="{{ $kecamatan->id }}" @selected(($filters['kecamatan_id'] ?? null) == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                @endforeach
            </select>
        </div>
        <div data-searchable-control>
            <label for="laporan-wilayah-search" class="sr-only">Cari desa atau kelurahan</label>
            <input id="laporan-wilayah-search" type="search" name="wilayah_search" value="{{ request('wilayah_search') }}" data-select-search placeholder="Cari desa/kelurahan..." @disabled(! ($filters['kecamatan_id'] ?? null)) class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ $filters['wilayah_linmas_id'] ?? '' }}" @disabled(! ($filters['kecamatan_id'] ?? null)) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
                <option value="">Semua desa/kelurahan</option>
                @foreach ($wilayahOptions as $wilayah)
                    <option value="{{ $wilayah->id }}" @selected(($filters['wilayah_linmas_id'] ?? null) == $wilayah->id)>{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}</option>
                @endforeach
            </select>
            <p data-area-error role="status" class="mt-1 text-xs text-rose-700"></p>
        </div>
        <select name="status" aria-label="Filter status laporan" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
            <option value="">Semua status</option>
            @foreach (['menunggu' => 'Menunggu Verifikasi', 'diproses' => 'Sedang Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="rounded-xl bg-blue-950 px-5 py-2.5 text-sm font-bold text-white"><i class="fa-solid fa-filter mr-2"></i>Filter</button>
    </form>
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1100px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-4">Nomor tiket</th><th class="px-5 py-4">Pelapor</th><th class="px-5 py-4">Layanan</th><th class="px-5 py-4">Wilayah</th><th class="px-5 py-4">Tanggal</th><th class="px-5 py-4">Umur laporan</th><th class="px-5 py-4">Status</th><th class="px-5 py-4"></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($laporans as $laporan)
                        @php
                            $badge = ['menunggu' => 'bg-amber-100 text-amber-800', 'diproses' => 'bg-blue-100 text-blue-800', 'selesai' => 'bg-emerald-100 text-emerald-800', 'ditolak' => 'bg-rose-100 text-rose-800'][$laporan->status];
                            $label = ['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'][$laporan->status];
                        @endphp
                        <tr>
                            <td class="px-5 py-4 font-mono font-bold text-blue-950">{{ $laporan->nomor_tiket }}</td>
                            <td class="px-5 py-4"><p class="font-semibold">{{ $laporan->nama_pelapor }}</p><p class="mt-1 text-xs text-slate-500">{{ $laporan->kontak_pelapor }}</p></td>
                            <td class="px-5 py-4 text-slate-600">{{ $laporan->layanan->nama_layanan }}</td>
                            <td class="px-5 py-4 text-slate-600">
                                @if ($laporan->wilayahLinmas)
                                    <p class="font-semibold">{{ $laporan->wilayahLinmas->nama }}</p>
                                    <p class="mt-1 text-xs text-slate-500">{{ $laporan->wilayahLinmas->kecamatan?->nama }}</p>
                                @else
                                    <span class="text-slate-400">Belum dicatat</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-slate-600">{{ $laporan->created_at->format('d/m/Y') }}</td>
                            <td class="px-5 py-4 text-slate-600">
                                <time datetime="{{ $laporan->created_at->toIso8601String() }}" title="{{ $laporan->created_at->format('d/m/Y H:i') }}">
                                    {{ $laporan->created_at->locale('id')->diffForHumans() }}
                                </time>
                                @if ($laporan->isOverdueForSla())
                                    <span class="mt-1 inline-flex rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-800">Melewati SLA</span>
                                @endif
                            </td>
                            <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $badge }}">{{ $label }}</span></td>
                            <td class="px-5 py-4 text-right"><a href="{{ route('admin.laporan.show', $laporan) }}" class="font-bold text-blue-900 hover:text-emerald-700">Detail <i class="fa-solid fa-arrow-right ml-1"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-5 py-12 text-center text-slate-500">Belum ada laporan yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $laporans->links() }}</div>
    </div>
    @include('shared.linmas-area-select')
@endsection
