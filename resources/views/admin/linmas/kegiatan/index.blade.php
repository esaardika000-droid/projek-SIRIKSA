@extends('layouts.admin')

@section('title', 'Jadwal Kegiatan Linmas')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Keamanan &amp; Linmas</p>
            <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Jadwal Kegiatan Linmas</h1>
            <p class="mt-2 text-sm text-slate-600">Atur peserta wajib hadir dan QR absensi untuk setiap kegiatan.</p>
        </div>
        <a href="{{ route('admin.kegiatan-linmas.create') }}" class="w-fit rounded-xl bg-blue-950 px-4 py-3 text-sm font-bold text-white hover:bg-blue-900">
            <i class="fa-solid fa-plus mr-2"></i>Tambah kegiatan
        </a>
    </div>

    <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <form method="GET" action="{{ route('admin.kegiatan-linmas.index') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="mb-5 grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2 xl:grid-cols-5">
            <div data-searchable-control>
                <label for="kecamatan_id" class="mb-1.5 block text-xs font-bold text-slate-600">Kecamatan</label>
                <input type="search" name="kecamatan_search" value="{{ request('kecamatan_search') }}" data-select-search aria-label="Cari kecamatan" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select id="kecamatan_id" name="kecamatan_id" data-kecamatan-select data-searchable-select class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected(($filters['kecamatan_id'] ?? null) == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div data-searchable-control>
                <label for="wilayah_linmas_id" class="mb-1.5 block text-xs font-bold text-slate-600">Desa/Kelurahan</label>
                <input type="search" name="wilayah_search" value="{{ request('wilayah_search') }}" data-select-search aria-label="Cari desa atau kelurahan" placeholder="Cari desa/kelurahan..." @disabled(! ($filters['kecamatan_id'] ?? null)) class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select id="wilayah_linmas_id" name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ $filters['wilayah_linmas_id'] ?? '' }}" @disabled(! ($filters['kecamatan_id'] ?? null)) class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua wilayah</option>
                    @foreach ($wilayahOptions as $wilayah)
                        <option value="{{ $wilayah->id }}" @selected(($filters['wilayah_linmas_id'] ?? null) == $wilayah->id)>{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}</option>
                    @endforeach
                </select>
                <p data-area-error role="status" class="mt-1 text-xs text-rose-700"></p>
            </div>
            <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama kegiatan" aria-label="Cari nama kegiatan" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
            <div>
                <label for="dari" class="mb-1.5 block text-xs font-bold text-slate-600">Dari tanggal</label>
                <input id="dari" type="date" name="dari" value="{{ $filters['dari'] ?? '' }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
            </div>
            <div>
                <label for="sampai" class="mb-1.5 block text-xs font-bold text-slate-600">Sampai tanggal</label>
                <input id="sampai" type="date" name="sampai" value="{{ $filters['sampai'] ?? '' }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
            </div>
            <div class="flex items-end gap-2">
                <button class="flex-1 rounded-lg bg-blue-950 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-filter mr-1"></i>Filter</button>
                <a href="{{ route('admin.kegiatan-linmas.index') }}" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-semibold text-slate-600 hover:bg-white" aria-label="Hapus filter"><i class="fa-solid fa-xmark"></i></a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Jadwal</th><th class="px-4 py-3">Kegiatan</th><th class="px-4 py-3">Wilayah</th><th class="px-4 py-3">Kehadiran</th><th class="px-4 py-3">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($kegiatans as $kegiatan)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-600">
                                {{ $kegiatan->waktu_kegiatan->timezone(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->format('d/m/Y H:i') }}
                                –
                                {{ ($kegiatan->waktu_selesai ?? $kegiatan->waktu_kegiatan->copy()->addHours(2))->timezone(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->format('H:i') }} WIB
                                @if (! $kegiatan->waktu_selesai)
                                    <span class="block text-xs text-amber-700">Estimasi durasi untuk jadwal lama</span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <p class="font-bold text-blue-950">{{ $kegiatan->nama }}</p>
                                @if ($kegiatan->deskripsi)<p class="mt-1 max-w-sm text-xs text-slate-500">{{ $kegiatan->deskripsi }}</p>@endif
                            </td>
                            <td class="px-4 py-4 text-slate-600">
                                {{ $kegiatan->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $kegiatan->wilayahLinmas->nama }}
                                <span class="block text-xs text-slate-500">{{ $kegiatan->wilayahLinmas->kecamatan->nama }}</span>
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $kegiatan->personel_linmas_count }} personel wajib</td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-3">
                                    <a href="{{ route('admin.kegiatan-linmas.qr', $kegiatan) }}" class="font-bold text-emerald-700 hover:text-emerald-800">QR absensi</a>
                                    <a href="{{ route('admin.kegiatan-linmas.edit', $kegiatan) }}" class="font-bold text-blue-900 hover:text-blue-800">Ubah</a>
                                    <form method="POST" action="{{ route('admin.kegiatan-linmas.destroy', $kegiatan) }}" onsubmit="return confirm('Hapus jadwal kegiatan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="font-bold text-rose-700 hover:text-rose-800">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Tidak ada jadwal kegiatan yang cocok dengan pencarian atau filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 border-t border-slate-100 pt-4">{{ $kegiatans->links() }}</div>
    </section>
    @include('shared.linmas-area-select')
@endsection
