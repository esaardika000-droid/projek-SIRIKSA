@extends('layouts.app')

@section('title', 'Lacak Pengajuan')

@section('content')
    <section class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
        <div class="mb-7 text-center">
            <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-100 text-xl text-blue-950"><i class="fa-solid fa-magnifying-glass"></i></span>
            <h1 class="mt-4 text-3xl font-extrabold text-blue-950">Lacak status pengajuan</h1>
            <p class="mt-2 text-slate-600">Masukkan nomor tiket yang Anda terima setelah mengirim pengajuan.</p>
        </div>
        <form method="GET" action="{{ route('public.tracking') }}" class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row">
            <input name="nomor_tiket" value="{{ $ticket }}" required maxlength="32" placeholder="Contoh: WPP-20261123-A1B2" class="min-w-0 flex-1 rounded-xl border border-slate-300 px-4 py-3 font-mono text-sm uppercase focus:border-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-100">
            <button class="rounded-xl bg-blue-950 px-6 py-3 font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-magnifying-glass mr-2"></i>Cari tiket</button>
        </form>

        @if ($searched && ! $laporan)
            <div data-interaction-entry class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><i class="fa-solid fa-circle-exclamation mr-2"></i>Nomor tiket tidak ditemukan. Periksa kembali nomor yang Anda masukkan.</div>
        @endif

        @if ($laporan)
            @php
                $statusInfo = [
                    'menunggu' => ['Menunggu Verifikasi', 'bg-amber-100 text-amber-800', 'fa-hourglass-half'],
                    'diproses' => ['Sedang Diproses', 'bg-blue-100 text-blue-800', 'fa-arrows-rotate'],
                    'selesai' => ['Selesai', 'bg-emerald-100 text-emerald-800', 'fa-circle-check'],
                    'ditolak' => ['Ditolak', 'bg-rose-100 text-rose-800', 'fa-circle-xmark'],
                ][$laporan->status];
            @endphp
            <article data-interaction-entry class="mt-7 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-4 border-b border-slate-100 bg-slate-50 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                    <div><p class="text-xs font-bold uppercase tracking-widest text-slate-500">Nomor tiket</p><p class="mt-1 font-mono text-lg font-extrabold text-blue-950">{{ $laporan->nomor_tiket }}</p></div>
                    <span class="inline-flex w-fit items-center gap-2 rounded-full px-3 py-2 text-sm font-bold {{ $statusInfo[1] }}"><i class="fa-solid {{ $statusInfo[2] }}"></i>{{ $statusInfo[0] }}</span>
                </div>
                <div class="p-5 sm:p-6">
                    <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis layanan</dt><dd class="mt-1 font-semibold">{{ $laporan->layanan->nama_layanan }}</dd></div>
                        <div><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal pengajuan</dt><dd class="mt-1 font-semibold">{{ $laporan->created_at->format('d/m/Y H:i') }}</dd></div>
                        <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Uraian</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $laporan->uraian_laporan }}</dd></div>
                    </dl>
                    @include('shared.report-submission-details', ['laporan' => $laporan])
                    @if ($laporan->catatan_petugas)
                        <div class="mt-5 rounded-xl border border-blue-100 bg-blue-50 p-4"><p class="text-xs font-bold uppercase tracking-wide text-blue-800">Catatan petugas</p><p class="mt-2 whitespace-pre-line text-sm leading-6 text-blue-950">{{ $laporan->catatan_petugas }}</p></div>
                    @endif
                    @if ($laporan->status === 'selesai' && $laporan->file_hasil)
                        <a href="{{ route('public.result.download', $laporan->nomor_tiket) }}" class="mt-5 inline-flex items-center rounded-xl bg-emerald-600 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-700"><i class="fa-solid fa-download mr-2"></i>Unduh hasil laporan</a>
                    @endif
                    @if ($laporan->status === 'selesai')
                        @if ($laporan->ulasan)
                            <div class="mt-6 border-t border-slate-100 pt-5">
                                <p class="text-sm font-bold text-slate-800">Penilaian Anda</p>
                                <p class="mt-2 text-amber-500" aria-label="Rating {{ $laporan->ulasan->rating }} dari 5">@for ($star = 1; $star <= 5; $star++)<i class="fa-solid fa-star {{ $star <= $laporan->ulasan->rating ? '' : 'text-slate-200' }}"></i>@endfor</p>
                                @if ($laporan->ulasan->komentar)<p class="mt-2 text-sm text-slate-600">{{ $laporan->ulasan->komentar }}</p>@endif
                            </div>
                        @else
                            <form method="POST" action="{{ route('public.survey.store', $laporan->nomor_tiket) }}" data-disable-on-submit class="mt-6 border-t border-slate-100 pt-5">
                                @csrf
                                <input type="hidden" name="form_token" value="{{ $formToken }}">
                                <h2 class="font-extrabold text-blue-950">Survei Kepuasan Masyarakat</h2>
                                <p class="mt-1 text-sm text-slate-600">Bagaimana penilaian Anda terhadap pelayanan ini?</p>
                                <label for="rating" class="mb-2 mt-4 block text-sm font-semibold">Rating (1 paling rendah, 5 paling tinggi)</label>
                                <select id="rating" name="rating" required class="w-full rounded-xl border border-slate-300 px-4 py-3 sm:max-w-xs">
                                    <option value="">Pilih rating</option>
                                    @for ($rating = 5; $rating >= 1; $rating--)<option value="{{ $rating }}" @selected(old('rating') == $rating)>{{ $rating }} bintang</option>@endfor
                                </select>
                                <label for="komentar" class="mb-2 mt-4 block text-sm font-semibold">Ulasan (opsional)</label>
                                <textarea id="komentar" name="komentar" rows="3" maxlength="1000" class="w-full rounded-xl border border-slate-300 px-4 py-3">{{ old('komentar') }}</textarea>
                                <button class="mt-4 rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-paper-plane mr-2"></i>Kirim penilaian</button>
                            </form>
                        @endif
                    @endif
                </div>
            </article>
        @endif
    </section>
@endsection
