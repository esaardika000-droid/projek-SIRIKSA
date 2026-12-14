@extends('layouts.app')

@section('title', $layanan->nama_layanan)

@section('content')
    <section class="bg-blue-950 text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <a href="{{ route('public.home') }}" class="text-sm text-blue-200 hover:text-white"><i class="fa-solid fa-arrow-left mr-2"></i>Kembali ke beranda</a>
            <p class="mt-8 text-sm font-bold uppercase tracking-widest text-emerald-300">Standar pelayanan</p>
            <h1 class="mt-2 max-w-3xl text-3xl font-extrabold sm:text-4xl">{{ $layanan->nama_layanan }}</h1>
            <p class="mt-4 max-w-3xl leading-7 text-blue-100">{{ $layanan->deskripsi }}</p>
            <div class="mt-6 flex flex-wrap gap-3 text-sm">
                <span class="rounded-lg bg-white/10 px-4 py-2"><i class="fa-regular fa-clock mr-2 text-emerald-300"></i>{{ $layanan->waktu_proses }}</span>
                <span class="rounded-lg bg-white/10 px-4 py-2"><i class="fa-solid fa-wallet mr-2 text-emerald-300"></i>{{ $layanan->biaya_layanan }}</span>
            </div>
        </div>
    </section>
    <section class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:grid-cols-[1fr_320px] lg:px-8">
        <div class="space-y-6">
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-extrabold text-blue-950"><i class="fa-solid fa-clipboard-check mr-2 text-emerald-600"></i>Persyaratan</h2>
                <ul class="mt-5 space-y-3">
                    @foreach (preg_split('/\r\n|\r|\n/', $layanan->persyaratan) as $persyaratan)
                        @if (trim($persyaratan) !== '')
                            <li class="flex gap-3 text-sm leading-6 text-slate-700"><i class="fa-solid fa-circle-check mt-1 text-emerald-600"></i><span>{{ $persyaratan }}</span></li>
                        @endif
                    @endforeach
                </ul>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-extrabold text-blue-950"><i class="fa-solid fa-route mr-2 text-emerald-600"></i>Prosedur pelayanan</h2>
                <ol class="mt-5 space-y-4">
                    @foreach (preg_split('/\r\n|\r|\n/', $layanan->prosedur) as $index => $langkah)
                        @if (trim($langkah) !== '')
                            <li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-blue-950 text-xs font-bold text-white">{{ $loop->iteration }}</span><span class="pt-1 text-sm leading-6 text-slate-700">{{ $langkah }}</span></li>
                        @endif
                    @endforeach
                </ol>
            </article>
        </div>
        <aside class="space-y-5">
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6">
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-800">Biaya layanan</p>
                <p class="mt-2 text-xl font-extrabold text-emerald-950">{{ $layanan->biaya_layanan }}</p>
                @if ($layanan->dasar_hukum)
                    <p class="mt-4 border-t border-emerald-200 pt-4 text-xs leading-5 text-emerald-900"><span class="font-bold">Dasar hukum:</span> {{ $layanan->dasar_hukum }}</p>
                @endif
            </div>
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <p class="font-extrabold text-blue-950">Siap mengajukan?</p>
                <p class="mt-2 text-sm leading-6 text-slate-600">Pastikan persyaratan sudah disiapkan agar proses verifikasi lebih lancar.</p>
                <a href="{{ route('public.reports.create', ['layanan' => $layanan->id]) }}" class="mt-5 block rounded-xl bg-blue-950 px-4 py-3 text-center text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-paper-plane mr-2"></i>Ajukan layanan ini</a>
            </div>
        </aside>
    </section>
@endsection
