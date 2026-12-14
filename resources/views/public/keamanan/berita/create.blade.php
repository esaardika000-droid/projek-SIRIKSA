@extends('layouts.app')

@section('title', 'Kirim Berita Keamanan')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <a href="{{ route('public.keamanan.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke Keamanan &amp; Linmas</a>
        <div class="mb-7 mt-5">
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Partisipasi masyarakat</p>
            <h1 class="mt-2 text-3xl font-extrabold text-blue-950">Kirim berita keamanan</h1>
            <p class="mt-3 leading-6 text-slate-600">Kiriman akan diperiksa Admin sebelum diterbitkan. Kecamatan wajib diisi; desa atau kelurahan bersifat opsional.</p>
        </div>

        <form method="POST" action="{{ route('public.keamanan.news.store') }}" data-disable-on-submit data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            @csrf
            <input type="hidden" name="form_token" value="{{ $formToken }}">
            @error('form_token')
                <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
            @enderror

            <div data-searchable-control>
                <label for="kecamatan_id" class="mb-2 block text-sm font-bold">Kecamatan <span class="text-rose-600">*</span></label>
                <input type="search" name="kecamatan_search" value="{{ old('kecamatan_search') }}" data-select-search aria-label="Cari kecamatan" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select id="kecamatan_id" name="kecamatan_id" data-kecamatan-select data-searchable-select required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected((string) old('kecamatan_id') === (string) $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
                @error('kecamatan_id')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>

            <div data-searchable-control>
                <label for="wilayah_linmas_id" class="mb-2 block text-sm font-bold">Desa/Kelurahan <span class="font-normal text-slate-500">(opsional)</span></label>
                <input type="search" name="wilayah_search" value="{{ old('wilayah_search') }}" data-select-search aria-label="Cari desa atau kelurahan" placeholder="Cari desa/kelurahan..." @disabled(! old('kecamatan_id')) class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select id="wilayah_linmas_id" name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ old('wilayah_linmas_id') }}" @disabled(! old('kecamatan_id')) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Tidak memilih desa/kelurahan</option>
                </select>
                <p data-area-error role="status" class="mt-2 text-xs text-rose-700"></p>
                @error('wilayah_linmas_id')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="judul" class="mb-2 block text-sm font-bold">Judul berita <span class="text-rose-600">*</span></label>
                <input id="judul" name="judul" value="{{ old('judul') }}" maxlength="180" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                @error('judul')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="kategori" class="mb-2 block text-sm font-bold">Kategori <span class="text-rose-600">*</span></label>
                <select id="kategori" name="kategori" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih kategori</option>
                    @foreach (\App\Models\BeritaKeamanan::KATEGORI as $kategori)
                        <option value="{{ $kategori }}" @selected(old('kategori') === $kategori)>{{ $kategori }}</option>
                    @endforeach
                </select>
                @error('kategori')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="isi_berita" class="mb-2 block text-sm font-bold">Ringkasan / isi berita <span class="text-rose-600">*</span></label>
                <textarea id="isi_berita" name="isi_berita" rows="7" minlength="10" maxlength="50000" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('isi_berita') }}</textarea>
                <p class="mt-1 text-xs text-slate-500">Tuliskan informasi yang faktual dan hindari memasukkan data pribadi ke dalam isi berita.</p>
                @error('isi_berita')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>

            <fieldset class="space-y-3 rounded-xl border border-slate-200 p-4">
                <legend class="px-1 text-sm font-bold text-blue-950">Tampilan nama di berita terbit</legend>
                <label class="flex items-start gap-3">
                    <input type="radio" name="is_anonymous" value="0" required @checked(old('is_anonymous', '0') === '0') class="mt-1 border-slate-300 text-emerald-700 focus:ring-emerald-600">
                    <span><span class="block text-sm font-semibold text-slate-800">Tampilkan nama</span><span class="text-xs text-slate-500">Pilihan awal. Jika nama dikosongkan, label publik menjadi “Warga”.</span></span>
                </label>
                <label class="flex items-start gap-3">
                    <input type="radio" name="is_anonymous" value="1" required @checked(old('is_anonymous') === '1') class="mt-1 border-slate-300 text-emerald-700 focus:ring-emerald-600">
                    <span><span class="block text-sm font-semibold text-slate-800">Kirim sebagai Anonim</span><span class="text-xs text-slate-500">Nama dan kontak yang diisi hanya dapat dilihat Admin untuk pemeriksaan.</span></span>
                </label>
                @error('is_anonymous')<p class="text-xs text-rose-700">{{ $message }}</p>@enderror
            </fieldset>

            <div>
                <label for="nama_pengirim" class="mb-2 block text-sm font-bold">Nama pengirim <span class="font-normal text-slate-500">(opsional)</span></label>
                <input id="nama_pengirim" name="nama_pengirim" value="{{ old('nama_pengirim') }}" maxlength="100" autocomplete="name" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                <p class="mt-1 text-xs text-slate-500">Pada kiriman anonim, nama ini tetap hanya terlihat oleh Admin.</p>
                @error('nama_pengirim')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="kontak_pengirim" class="mb-2 block text-sm font-bold">Kontak pengirim <span class="font-normal text-slate-500">(opsional, hanya untuk Admin)</span></label>
                <input id="kontak_pengirim" name="kontak_pengirim" value="{{ old('kontak_pengirim') }}" maxlength="255" autocomplete="email" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                <p class="mt-1 text-xs text-slate-500">Kontak tidak akan ditampilkan di halaman publik.</p>
                @error('kontak_pengirim')<p class="mt-1 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>

            <button class="w-full rounded-xl bg-blue-950 px-5 py-3.5 font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-paper-plane mr-2"></i>Kirim untuk ditinjau</button>
        </form>
    </section>

    @include('shared.linmas-area-select')
@endsection
