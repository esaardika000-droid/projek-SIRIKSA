@extends('layouts.app')

@section('title', 'Pendaftaran Diterima')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-12 sm:px-6">
        <div class="rounded-2xl border border-emerald-200 bg-white p-6 text-center shadow-sm sm:p-10">
            <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-2xl text-emerald-800">
                <i class="fa-solid fa-check" aria-hidden="true"></i>
            </span>
            <p class="mt-5 text-sm font-bold uppercase tracking-widest text-emerald-700">Pendaftaran diterima</p>
            <h1 class="mt-2 text-3xl font-extrabold text-blue-950">Terima kasih telah mendaftar</h1>
            <p class="mt-4 leading-7 text-slate-600">Data pendaftaran Anda sudah tersimpan untuk <strong class="text-slate-800">{{ $registrationArea }}</strong>. Status personel saat ini nonaktif dan akan diaktifkan setelah diverifikasi admin wilayah.</p>
            <a href="{{ route('public.home') }}" class="mt-7 inline-flex items-center rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900">
                Kembali ke beranda
            </a>
        </div>
    </section>
@endsection
