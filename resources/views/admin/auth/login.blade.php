@extends('layouts.app')

@section('title', 'Masuk Admin')

@section('content')
    <section class="mx-auto max-w-md px-4 py-12 sm:px-6">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-lg sm:p-8">
            <div class="text-center">
                <div class="flex items-center justify-center gap-3">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Satuan Polisi Pamong Praja" class="h-10 w-auto object-contain">
                    <span class="font-heading text-lg font-extrabold tracking-tight text-blue-950">SIRIKSA</span>
                </div>
                <p class="mt-2 text-xs text-slate-500">Sistem Informasi Respons Kepatuhan dan Perlindungan Masyarakat</p>
                <h1 class="mt-4 text-2xl font-extrabold text-blue-950">Masuk Admin</h1>
                <p class="mt-2 text-sm text-slate-600">Gunakan akun Admin SIRIKSA yang telah terdaftar.</p>
            </div>
            <form method="POST" action="{{ route('admin.login.submit') }}" class="mt-7 space-y-5">
                @csrf
                <div>
                    <label for="email" class="mb-2 block text-sm font-bold">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-bold">Kata sandi</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>
                <button class="w-full rounded-xl bg-blue-950 px-5 py-3.5 font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-right-to-bracket mr-2"></i>Masuk</button>
            </form>
            <p class="mt-6 text-center text-xs text-slate-500"><i class="fa-solid fa-lock mr-1"></i>Akses ini khusus untuk Admin.</p>
            <p class="mt-3 text-center text-sm text-slate-600">Login sebagai Petugas?
                <a href="{{ route('petugas.login') }}" class="font-bold text-blue-900 hover:text-blue-800">Masuk ke portal Petugas</a>
            </p>
        </div>
    </section>
@endsection
