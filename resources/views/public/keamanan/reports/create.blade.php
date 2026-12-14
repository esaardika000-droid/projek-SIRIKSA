@extends('layouts.app')

@section('title', 'Laporan Keamanan')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <a href="{{ route('public.keamanan.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke Keamanan &amp; Linmas</a>
        <div class="mb-7 mt-5">
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Pelaporan masyarakat</p>
            <h1 class="mt-2 text-3xl font-extrabold text-blue-950">Laporkan kejadian keamanan</h1>
            <p class="mt-3 text-slate-600">Informasi laporan akan diteruskan kepada petugas untuk ditinjau. Untuk keadaan darurat, hubungi aparat atau layanan darurat setempat.</p>
        </div>
        <form method="POST" action="{{ route('public.keamanan.store') }}" enctype="multipart/form-data" data-disable-on-submit data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            @csrf
            <input type="hidden" name="form_token" value="{{ $formToken }}">
            <div data-searchable-control>
                <label for="kecamatan_id" class="mb-2 block text-sm font-bold">Kecamatan <span class="text-rose-600">*</span></label>
                <input type="search" name="kecamatan_search" value="{{ old('kecamatan_search') }}" data-select-search aria-label="Cari kecamatan" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select id="kecamatan_id" name="kecamatan_id" data-kecamatan-select data-searchable-select required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected(old('kecamatan_id') == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div data-searchable-control>
                <label for="wilayah_linmas_id" class="mb-2 block text-sm font-bold">Desa/Kelurahan <span class="text-rose-600">*</span></label>
                <input type="search" name="wilayah_search" value="{{ old('wilayah_search') }}" data-select-search aria-label="Cari desa atau kelurahan" placeholder="Cari desa/kelurahan..." @disabled(! old('kecamatan_id')) class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select id="wilayah_linmas_id" name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ old('wilayah_linmas_id') }}" required @disabled(! old('kecamatan_id')) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih desa/kelurahan</option>
                </select>
                <p data-area-error role="status" class="mt-2 text-xs text-rose-700"></p>
            </div>
            <div>
                <label for="jenis_kejadian" class="mb-2 block text-sm font-bold">Kategori kejadian <span class="text-rose-600">*</span></label>
                <select id="jenis_kejadian" name="jenis_kejadian" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(old('jenis_kejadian') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="waktu_kejadian" class="mb-2 block text-sm font-bold">Tanggal dan waktu kejadian <span class="text-rose-600">*</span></label>
                <input id="waktu_kejadian" type="datetime-local" name="waktu_kejadian" value="{{ old('waktu_kejadian') }}" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
            </div>
            <div>
                <label for="lokasi_detail" class="mb-2 block text-sm font-bold">Detail lokasi kejadian <span class="text-rose-600">*</span></label>
                <textarea id="lokasi_detail" name="lokasi_detail" rows="3" maxlength="5000" required placeholder="Nama jalan, patokan lokasi, atau keterangan lain yang membantu petugas." class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('lokasi_detail') }}</textarea>
            </div>
            <div>
                <label for="uraian" class="mb-2 block text-sm font-bold">Uraian kejadian <span class="text-rose-600">*</span></label>
                <textarea id="uraian" name="uraian" rows="5" minlength="10" maxlength="10000" required data-character-counter="uraian-kejadian-character-count" aria-describedby="uraian-kejadian-counter" placeholder="Jelaskan kejadian secara singkat dan jelas." class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('uraian') }}</textarea>
                <p id="uraian-kejadian-counter" class="mt-1.5 text-right text-xs text-slate-500">Karakter: <span id="uraian-kejadian-character-count" data-character-count>0</span> / 10.000</p>
            </div>
            <div>
                <label for="file_bukti" class="mb-2 block text-sm font-bold">Lampiran bukti <span class="font-normal text-slate-400">(opsional)</span></label>
                <input id="file_bukti" name="file_bukti" type="file" accept=".pdf,.jpg,.jpeg,.png" class="block w-full rounded-xl border border-slate-300 bg-white text-sm text-slate-600 file:mr-4 file:border-0 file:bg-slate-100 file:px-4 file:py-3 file:font-semibold">
                <p class="mt-1.5 text-xs text-slate-500">PDF, JPG, atau PNG; maksimal 5 MB. Bukti hanya dapat diakses petugas.</p>
            </div>
            <button class="w-full rounded-xl bg-blue-950 px-5 py-3.5 font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-paper-plane mr-2"></i>Kirim laporan</button>
        </form>
    </section>
    @include('shared.linmas-area-select')
@endsection
