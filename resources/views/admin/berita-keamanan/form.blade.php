@extends('layouts.admin')

@section('title', $berita->exists ? 'Ubah Info Keamanan' : 'Buat Info Keamanan')

@section('content')
    @php
        $selectedKecamatanId = old('kecamatan_id', $berita->kecamatan_id);
        $selectedWilayahId = old('wilayah_linmas_id', $berita->wilayah_linmas_id);
    @endphp

    <div class="mb-6">
        <a href="{{ route('admin.berita-keamanan.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke daftar berita</a>
        <h1 class="mt-3 text-3xl font-extrabold text-blue-950">{{ $berita->exists ? 'Ubah info keamanan' : 'Buat info keamanan' }}</h1>
        <p class="mt-2 text-sm text-slate-600">Berita draf hanya dapat dilihat Admin. Desa/kelurahan opsional; kecamatan tetap wajib dipilih.</p>
    </div>

    <form method="POST" action="{{ $berita->exists ? route('admin.berita-keamanan.update', $berita) : route('admin.berita-keamanan.store') }}" enctype="multipart/form-data" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="max-w-3xl space-y-5 rounded-2xl bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @if ($berita->exists) @method('PUT') @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <div data-searchable-control>
                <label for="kecamatan_id" class="mb-2 block text-sm font-bold">Kecamatan</label>
                <input type="search" name="kecamatan_search" value="{{ old('kecamatan_search') }}" data-select-search aria-label="Cari kecamatan" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select id="kecamatan_id" name="kecamatan_id" data-kecamatan-select data-searchable-select required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected((string) $selectedKecamatanId === (string) $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div data-searchable-control>
                <label for="wilayah_linmas_id" class="mb-2 block text-sm font-bold">Desa/Kelurahan <span class="font-normal text-slate-500">(opsional)</span></label>
                <input type="search" name="wilayah_search" value="{{ old('wilayah_search') }}" data-select-search aria-label="Cari desa atau kelurahan" placeholder="Cari desa/kelurahan..." @disabled(! $selectedKecamatanId) class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select id="wilayah_linmas_id" name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ $selectedWilayahId }}" @disabled(! $selectedKecamatanId) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Tidak memilih desa/kelurahan</option>
                    @foreach ($wilayahOptions as $wilayah)
                        <option value="{{ $wilayah->id }}" @selected((string) $selectedWilayahId === (string) $wilayah->id)>{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}</option>
                    @endforeach
                </select>
                <p data-area-error role="status" class="mt-1 text-xs text-rose-700"></p>
            </div>
        </div>
        <div>
            <label for="judul" class="mb-2 block text-sm font-bold">Judul berita</label>
            <input id="judul" name="judul" value="{{ old('judul', $berita->judul) }}" maxlength="180" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
        </div>
        <div>
            <label for="kategori" class="mb-2 block text-sm font-bold">Kategori</label>
            <select id="kategori" name="kategori" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                <option value="">Pilih kategori</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected(old('kategori', $berita->kategori) === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="isi_berita" class="mb-2 block text-sm font-bold">Isi berita</label>
            <textarea id="isi_berita" name="isi_berita" rows="8" minlength="10" maxlength="50000" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('isi_berita', $berita->isi_berita) }}</textarea>
            <p class="mt-1 text-xs text-slate-500">Gunakan keterangan faktual dan hindari memuat identitas atau informasi pribadi warga.</p>
        </div>
        <div>
            <label for="foto" class="mb-2 block text-sm font-bold">Foto <span class="font-normal text-slate-400">(opsional)</span></label>
            <input id="foto" name="foto" type="file" accept=".jpg,.jpeg,.png,.webp" class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:font-semibold">
            <p class="mt-1.5 text-xs text-slate-500">JPG, PNG, atau WebP; maksimal 5 MB.</p>
            @if ($berita->foto)
                <img src="{{ route('admin.berita-keamanan.photo', $berita) }}" alt="Foto berita saat ini" class="mt-4 max-h-64 rounded-xl object-cover">
                <p class="mt-1 text-xs text-slate-500">Foto baru akan menggantikan foto yang saat ini tersimpan.</p>
            @endif
        </div>
        @if (! $berita->isCitizenSubmission() || $berita->status === \App\Models\BeritaKeamanan::STATUS_PUBLISHED)
            <label class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <input type="checkbox" name="is_published" value="1" @checked((bool) old('is_published', $berita->is_published)) class="mt-1 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                <span><span class="block text-sm font-bold text-blue-950">Terbitkan berita</span><span class="mt-1 block text-xs leading-5 text-slate-600">Berita terbit dapat dibaca masyarakat dan menerima komentar publik.</span></span>
            </label>
        @else
            <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Status kiriman warga hanya dapat diubah melalui aksi Setujui &amp; Terbitkan atau Tolak pada detail berita.</p>
        @endif
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('admin.berita-keamanan.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700">Batal</a>
            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-floppy-disk mr-2"></i>Simpan berita</button>
        </div>
    </form>

    @include('shared.linmas-area-select')
@endsection
