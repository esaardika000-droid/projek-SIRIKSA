@extends('layouts.app')

@section('title', 'Pendaftaran Linmas')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div class="mb-7">
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Pendaftaran melalui undangan</p>
            <h1 class="mt-2 text-3xl font-extrabold text-blue-950">Pendaftaran Personel Linmas</h1>
            <p class="mt-3 text-slate-600">Isi data dengan benar. Pendaftaran akan ditinjau oleh admin wilayah sebelum personel diaktifkan.</p>
        </div>

        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-blue-100 bg-blue-50 p-4 text-sm text-blue-950">
            <i class="fa-solid fa-location-dot mt-1 text-blue-800"></i>
            <div>
                <p class="font-bold">Wilayah penempatan (terkunci)</p>
                <p class="mt-1">{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}, Kecamatan {{ $wilayah->kecamatan->nama }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('public.linmas-registration.store', ['token' => $token]) }}" data-disable-on-submit class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8">
            @csrf
            <input type="hidden" name="form_token" value="{{ $formToken }}">
            <div>
                <label for="nama" class="mb-2 block text-sm font-bold text-slate-700">Nama lengkap <span class="text-rose-600">*</span></label>
                <input id="nama" name="nama" value="{{ old('nama') }}" required maxlength="255" autocomplete="name" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
            </div>
            <div>
                <label for="jabatan_peran" class="mb-2 block text-sm font-bold text-slate-700">Jabatan/peran <span class="text-rose-600">*</span></label>
                <input id="jabatan_peran" name="jabatan_peran" value="{{ old('jabatan_peran', 'Anggota Linmas') }}" required maxlength="255" autocomplete="organization-title" placeholder="Contoh: Anggota Linmas atau Komandan Regu" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
            </div>
            <div>
                <label for="no_hp_posko" class="mb-2 block text-sm font-bold text-slate-700">Nomor HP/WhatsApp <span class="font-normal text-slate-400">(opsional)</span></label>
                <input id="no_hp_posko" name="no_hp_posko" type="tel" value="{{ old('no_hp_posko') }}" maxlength="32" autocomplete="tel" placeholder="Contoh: 081234567890" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
            </div>
            @include('public.linmas.partials.registration-requirements')
            <div class="flex items-start gap-3 rounded-xl bg-amber-50 p-4 text-sm leading-6 text-amber-900">
                <i class="fa-solid fa-circle-info mt-1"></i>
                <p>Data akan tersimpan dengan status menunggu verifikasi admin. Anda tidak perlu membuat akun atau mengisi kata sandi.</p>
            </div>
            <button type="submit" class="w-full rounded-xl bg-blue-950 px-5 py-3.5 font-bold text-white hover:bg-blue-900">
                <i class="fa-solid fa-paper-plane mr-2"></i>Kirim pendaftaran
            </button>
        </form>
    </section>
@endsection
