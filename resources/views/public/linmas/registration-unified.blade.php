@extends('layouts.app')

@section('title', 'Pendaftaran Linmas Terpadu')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div class="mb-7">
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Pendaftaran melalui QR / link khusus</p>
            <h1 class="mt-2 text-3xl font-extrabold text-blue-950">Pendaftaran Personel Linmas</h1>
            <p class="mt-3 leading-6 text-slate-600">Pilih kecamatan dan desa/kelurahan tempat Anda bertugas, lalu isi data dengan benar. Pendaftaran akan diperiksa admin sebelum personel diaktifkan.</p>
        </div>

        <form
            method="POST"
            action="{{ route('public.linmas-registration-unified.store', ['token' => $token]) }}"
            data-disable-on-submit
            data-linmas-area-form
            data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}"
            class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8"
        >
            @csrf
            <input type="hidden" name="form_token" value="{{ $formToken }}">
            <div data-searchable-control>
                <label for="unified-kecamatan-id" class="mb-2 block text-sm font-bold text-slate-700">Kecamatan <span class="text-rose-600">*</span></label>
                <input type="search" data-select-search aria-label="Cari kecamatan" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select id="unified-kecamatan-id" name="kecamatan_id" data-kecamatan-select data-searchable-select required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    <option value="">Pilih kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected((string) old('kecamatan_id') === (string) $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div data-searchable-control>
                <label for="unified-wilayah-id" class="mb-2 block text-sm font-bold text-slate-700">Desa/Kelurahan <span class="text-rose-600">*</span></label>
                <input type="search" data-select-search aria-label="Cari desa atau kelurahan" placeholder="Cari desa/kelurahan..." disabled class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select
                    id="unified-wilayah-id"
                    name="wilayah_linmas_id"
                    data-wilayah-select
                    data-searchable-select
                    data-selected-wilayah="{{ old('wilayah_linmas_id') }}"
                    required
                    disabled
                    class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100"
                >
                    <option value="">Pilih desa/kelurahan</option>
                </select>
                <p data-area-error role="status" class="mt-2 text-xs text-rose-700"></p>
            </div>
            <div>
                <label for="unified-nama" class="mb-2 block text-sm font-bold text-slate-700">Nama lengkap <span class="text-rose-600">*</span></label>
                <input id="unified-nama" name="nama" value="{{ old('nama') }}" required maxlength="255" autocomplete="name" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
            </div>
            <div>
                <label for="unified-jabatan" class="mb-2 block text-sm font-bold text-slate-700">Jabatan/peran <span class="text-rose-600">*</span></label>
                <input id="unified-jabatan" name="jabatan_peran" value="{{ old('jabatan_peran', 'Anggota Linmas') }}" required maxlength="255" autocomplete="organization-title" placeholder="Contoh: Anggota Linmas atau Komandan Regu" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
            </div>
            <div>
                <label for="unified-no-hp" class="mb-2 block text-sm font-bold text-slate-700">Nomor HP/WhatsApp <span class="font-normal text-slate-400">(opsional)</span></label>
                <input id="unified-no-hp" name="no_hp_posko" type="tel" value="{{ old('no_hp_posko') }}" maxlength="32" autocomplete="tel" placeholder="Contoh: 081234567890" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
            </div>
            @include('public.linmas.partials.registration-requirements')
            <p class="rounded-xl bg-amber-50 p-4 text-sm leading-6 text-amber-900"><i class="fa-solid fa-circle-info mr-2"></i>Data akan tersimpan dengan status menunggu verifikasi admin. Anda tidak perlu membuat akun atau mengisi kata sandi.</p>
            <button type="submit" class="w-full rounded-xl bg-blue-950 px-5 py-3.5 font-bold text-white hover:bg-blue-900">
                <i class="fa-solid fa-paper-plane mr-2"></i>Kirim pendaftaran
            </button>
        </form>
    </section>
    @include('shared.linmas-area-select')
@endsection
