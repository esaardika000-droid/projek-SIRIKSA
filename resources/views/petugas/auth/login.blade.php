@extends('layouts.app')

@section('title', 'Masuk Petugas')

@section('content')
    <section class="mx-auto max-w-md px-4 py-12 sm:px-6">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-lg sm:p-8">
            <div class="text-center">
                <div class="flex items-center justify-center gap-3">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo Satuan Polisi Pamong Praja" class="h-10 w-auto object-contain">
                    <span class="font-heading text-lg font-extrabold tracking-tight text-blue-950">SIRIKSA</span>
                </div>
                <p class="mt-2 text-xs text-slate-500">Portal Petugas Satpol PP</p>
                <h1 class="mt-4 text-2xl font-extrabold text-blue-950">Masuk Petugas</h1>
                <p class="mt-2 text-sm text-slate-600">Gunakan akun Petugas yang sudah terhubung dengan profil Satpol PP aktif.</p>
            </div>

            <form method="POST" action="{{ route('petugas.login.submit') }}" class="mt-7 space-y-5">
                @csrf
                <div>
                    <label for="email" class="mb-2 block text-sm font-bold text-slate-700">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>
                <div>
                    <label for="password" class="mb-2 block text-sm font-bold text-slate-700">Kata sandi</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password" class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
                </div>
                <button type="submit" class="w-full rounded-xl bg-blue-950 px-5 py-3.5 font-bold text-white hover:bg-blue-900">
                    <i class="fa-solid fa-right-to-bracket mr-2"></i>Masuk sebagai Petugas
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">Belum memiliki akun?
                <a href="{{ route('petugas.activation.create') }}" class="font-bold text-blue-900 hover:text-blue-800">Aktivasi akun dengan kode</a>
            </p>
            <p class="mt-3 text-center text-sm text-slate-600">Masuk sebagai Admin?
                <a href="{{ route('login') }}" class="font-bold text-blue-900 hover:text-blue-800">Login Admin</a>
            </p>
        </div>
    </section>
@endsection
