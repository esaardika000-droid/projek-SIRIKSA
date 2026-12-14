@extends('layouts.app')

@section('title', 'Aktivasi Akun Petugas')

@section('content')
    <section class="mx-auto max-w-xl px-4 py-12 sm:px-6">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-lg sm:p-8">
            <div class="text-center">
                <div class="flex items-center justify-center gap-3">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Satuan Polisi Pamong Praja" class="h-10 w-auto object-contain">
                    <span class="font-heading text-lg font-extrabold tracking-tight text-blue-950">SIRIKSA</span>
                </div>
                <p class="mt-2 text-xs text-slate-500">Portal Petugas Satpol PP</p>
                <h1 class="mt-4 text-2xl font-extrabold text-blue-950">Aktivasi Akun Petugas</h1>
                <p class="mt-2 text-sm text-slate-600">Masukkan kode aktivasi dan NIP/NRP agar akun Anda terhubung ke profil petugas yang sesuai.</p>
            </div>

            <form method="POST" action="{{ route('petugas.activation.store') }}" class="mt-7 space-y-5">
                @csrf
                <div>
                    <label for="activation_code" class="mb-2 block text-sm font-bold text-slate-700">Kode aktivasi</label>
                    <input id="activation_code" type="text" name="activation_code" required maxlength="80" autocomplete="off" autocapitalize="characters" spellcheck="false" class="w-full rounded-xl border border-slate-300 px-4 py-3 font-mono uppercase tracking-wider focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('activation_code')
                        <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="nip_nrp" class="mb-2 block text-sm font-bold text-slate-700">NIP/NRP atau nomor identitas internal</label>
                    <input id="nip_nrp" type="text" name="nip_nrp" value="{{ old('nip_nrp') }}" required maxlength="40" autocomplete="off" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('nip_nrp')
                        <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="email" class="mb-2 block text-sm font-bold text-slate-700">Email akun</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('email')
                        <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-bold text-slate-700">Kata sandi</label>
                    <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                    @error('password')
                        <p class="mt-2 text-sm text-rose-700">{{ $message }}</p>
                    @enderror
                    <p class="mt-2 text-xs text-slate-500">Buat kata sandi baru, atau masukkan kata sandi saat ini jika email sudah memiliki akun Petugas yang belum tertaut.</p>
                </div>
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-bold text-slate-700">Konfirmasi kata sandi</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>
                <button type="submit" class="w-full rounded-xl bg-blue-950 px-5 py-3.5 font-bold text-white hover:bg-blue-900">
                    <i class="fa-solid fa-user-check mr-2"></i>Aktifkan dan Masuk
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">Sudah memiliki akun?
                <a href="{{ route('petugas.login') }}" class="font-bold text-blue-900 hover:text-blue-800">Masuk sebagai petugas</a>
            </p>
        </div>
    </section>
@endsection
