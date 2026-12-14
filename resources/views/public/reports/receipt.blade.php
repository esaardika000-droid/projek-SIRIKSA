@extends('layouts.app')

@section('title', 'Bukti Pengajuan')

@section('content')
    <section class="mx-auto max-w-2xl px-4 py-12 sm:px-6">
        <div data-interaction-entry class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-lg">
            <div class="bg-emerald-600 px-6 py-8 text-center text-white">
                <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-white/15 text-2xl"><i class="fa-solid fa-check"></i></span>
                <h1 class="mt-4 text-2xl font-extrabold">Pengajuan berhasil dikirim</h1>
                <p class="mt-2 text-sm text-emerald-50">Simpan nomor tiket berikut untuk memantau pengajuan Anda.</p>
            </div>
            <div class="p-6 sm:p-8">
                <p class="text-center text-xs font-bold uppercase tracking-widest text-slate-500">Nomor tiket</p>
                <p class="mt-2 rounded-xl border border-dashed border-blue-300 bg-blue-50 px-4 py-4 text-center font-mono text-2xl font-extrabold tracking-wider text-blue-950">{{ $laporan->nomor_tiket }}</p>
                <dl class="mt-6 divide-y divide-slate-100 text-sm">
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Nama</dt><dd class="text-right font-semibold">{{ $laporan->nama_pelapor }}</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Layanan</dt><dd class="text-right font-semibold">{{ $laporan->layanan->nama_layanan }}</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Status</dt><dd class="font-bold text-amber-700">Menunggu Verifikasi</dd></div>
                    <div class="flex justify-between gap-4 py-3"><dt class="text-slate-500">Tanggal pengajuan</dt><dd class="text-right font-semibold">{{ $laporan->created_at->format('d/m/Y H:i') }}</dd></div>
                </dl>
                @include('shared.report-submission-details', ['laporan' => $laporan])
                <a href="{{ route('public.tracking', ['nomor_tiket' => $laporan->nomor_tiket]) }}" class="mt-6 block rounded-xl bg-blue-950 px-5 py-3 text-center font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-magnifying-glass mr-2"></i>Lihat status pengajuan</a>
            </div>
        </div>
    </section>
@endsection
