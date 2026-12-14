@extends('layouts.admin')

@section('title', 'Detail Laporan Keamanan')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.laporan-keamanan.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke inbox</a>
        <h1 class="mt-3 font-mono text-2xl font-extrabold text-blue-950">{{ $laporan->nomor_tiket }}</h1>
    </div>
    <article class="max-w-3xl rounded-2xl bg-white p-5 shadow-sm sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-5">
            <div><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Kategori kejadian</p><p class="mt-1 text-lg font-extrabold">{{ $laporan->jenis_kejadian }}</p></div>
            <span class="rounded-full bg-amber-100 px-3 py-2 text-sm font-bold text-amber-800">{{ $laporan->status === 'baru' ? 'Baru' : 'Ditinjau' }}</span>
        </div>
        <dl class="mt-5 grid gap-5 sm:grid-cols-2">
            <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Wilayah</dt><dd class="mt-1 font-semibold">{{ $laporan->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $laporan->wilayahLinmas->nama }}, Kecamatan {{ $laporan->wilayahLinmas->kecamatan->nama }}</dd></div>
            <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Waktu kejadian</dt><dd class="mt-1 font-semibold">{{ $laporan->waktu_kejadian->format('d/m/Y H:i') }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Lokasi detail</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6">{{ $laporan->lokasi_detail }}</dd></div>
            <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Uraian</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6">{{ $laporan->uraian }}</dd></div>
        </dl>
        @if ($laporan->file_bukti)
            <a href="{{ route('admin.laporan-keamanan.lampiran', $laporan) }}" class="mt-6 inline-flex items-center rounded-xl border border-slate-300 px-4 py-3 text-sm font-bold text-blue-900 hover:bg-slate-50"><i class="fa-solid fa-paperclip mr-2"></i>Unduh bukti lampiran</a>
        @endif
    </article>
@endsection
