@extends('layouts.app')

@section('title', 'Buat Akun Publik')

@section('content')
    <section class="mx-auto max-w-md px-4 py-12 sm:px-6">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-lg sm:p-8">
            <div class="text-center">
                <div class="flex items-center justify-center gap-3">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Satuan Polisi Pamong Praja" class="h-10 w-auto object-contain">
                    <span class="font-heading text-lg font-extrabold tracking-tight text-blue-950">SIRIKSA</span>
                </div>
                <p class="mt-2 text-xs text-slate-500">Akun untuk portal warga</p>
                <h1 class="mt-4 text-2xl font-extrabold text-blue-950">Buat Akun Publik</h1>
                <p class="mt-2 text-sm text-slate-600">Akun langsung aktif setelah pendaftaran. Email verifikasi tidak diperlukan.</p>
            </div>
            <form method="POST" action="{{ route('public.register.store') }}" class="mt-7 space-y-5">
                @csrf
                <div>
                    <label for="name" class="mb-2 block text-sm font-bold">Nama lengkap</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                </div>
                <div>
                    <label for="email" class="mb-2 block text-sm font-bold">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-bold">Kata sandi</label>
                    <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                    <p class="mt-2 text-xs text-slate-500">Minimal 8 karakter.</p>
                </div>
                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-bold">Konfirmasi kata sandi</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-100">
                </div>
                <button class="w-full rounded-xl bg-emerald-700 px-5 py-3.5 font-bold text-white hover:bg-emerald-800"><i class="fa-solid fa-user-plus mr-2"></i>Daftar dan Masuk</button>
            </form>
            <p class="mt-6 text-center text-sm text-slate-600">Sudah punya akun?
                <a href="{{ route('public.login') }}" class="font-bold text-emerald-800 hover:text-emerald-900">Masuk Warga</a>
            </p>
        </div>
    </section>
@endsection
