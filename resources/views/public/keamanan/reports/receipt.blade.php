@extends('layouts.app')

@section('title', 'Bukti Laporan Keamanan')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-12 sm:px-6">
        <article data-interaction-entry class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-lg">
            <div class="bg-emerald-600 px-6 py-8 text-center text-white">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-white/15 text-2xl"><i class="fa-solid fa-check"></i></span>
                <h1 class="mt-4 text-2xl font-extrabold">Laporan keamanan diterima</h1>
                <p class="mt-2 text-sm text-emerald-50">Simpan nomor referensi berikut untuk komunikasi dengan petugas.</p>
            </div>
            <div class="p-6 sm:p-8">
                <p class="text-center text-xs font-bold uppercase tracking-widest text-slate-500">Nomor referensi</p>
                <p class="mt-2 rounded-xl border border-dashed border-blue-300 bg-blue-50 px-4 py-4 text-center font-mono text-2xl font-extrabold tracking-wider text-blue-950">{{ $laporan->nomor_tiket }}</p>
                <dl class="mt-6 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Kategori</dt><dd class="text-right font-semibold">{{ $laporan->jenis_kejadian }}</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Wilayah</dt><dd class="text-right font-semibold">{{ $laporan->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $laporan->wilayahLinmas->nama }}, Kecamatan {{ $laporan->wilayahLinmas->kecamatan->nama }}</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Status</dt><dd class="font-bold text-amber-700">Laporan diterima</dd></div>
                </dl>
                <a href="{{ route('public.keamanan.index') }}" class="mt-6 block rounded-xl bg-blue-950 px-5 py-3 text-center font-bold text-white hover:bg-blue-900">Kembali ke Keamanan &amp; Linmas</a>
            </div>
        </article>
    </section>
@endsection
