@extends('layouts.app')

@section('title', $berita->judul)

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-10 sm:px-6 lg:px-8">
        <a href="{{ route('public.keamanan.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke Keamanan &amp; Linmas</a>
        <article class="mt-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @if ($berita->foto)
                <img src="{{ route('public.keamanan.news.photo', $berita) }}" alt="Foto berita: {{ $berita->judul }}" class="max-h-[32rem] w-full object-cover">
            @endif
            <div class="p-5 sm:p-8">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800">{{ $berita->kategori }}</span>
                    <span class="text-xs text-slate-500">{{ $berita->created_at->format('d/m/Y H:i') }}</span>
                </div>
                <h1 class="mt-4 text-3xl font-extrabold text-blue-950 sm:text-4xl">{{ $berita->judul }}</h1>
                <p class="mt-3 text-sm font-semibold text-slate-600">
                    @if ($berita->wilayahLinmas)
                        {{ $berita->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $berita->wilayahLinmas->nama }},
                    @endif
                    Kecamatan {{ $berita->kecamatan->nama }}
                </p>
                @if ($berita->publicSubmitterLabel())
                    <p class="mt-2 text-xs font-semibold text-slate-500">Dikirim oleh {{ $berita->publicSubmitterLabel() }}</p>
                @endif
                <div class="mt-6 border-t border-slate-100 pt-6">
                    <p class="whitespace-pre-line text-sm leading-7 text-slate-700 sm:text-base">{{ $berita->isi_berita }}</p>
                </div>
            </div>
            <div class="border-t border-slate-100 px-5 py-4 sm:px-8">
                <form method="POST" action="{{ route('public.keamanan.news.report', $berita) }}" data-disable-on-submit class="flex flex-wrap items-end gap-3">
                    @csrf
                    <input type="hidden" name="form_token" value="{{ $formTokens['report_news'] }}">
                    <label class="min-w-52 flex-1 text-xs font-semibold text-slate-600">
                        Laporkan berita
                        <select name="reason" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <option value="">Pilih alasan</option>
                            <option value="informasi_tidak_tepat">Informasi tidak tepat</option>
                            <option value="data_pribadi">Memuat data pribadi</option>
                            <option value="spam">Spam</option>
                            <option value="konten_tidak_pantas">Konten tidak pantas</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </label>
                    <input name="details" maxlength="500" aria-label="Keterangan laporan berita" placeholder="Keterangan opsional" class="min-w-52 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button class="rounded-lg border border-rose-200 px-4 py-2 text-sm font-bold text-rose-800 hover:bg-rose-50">Kirim laporan</button>
                </form>
            </div>
        </article>

        <section id="komentar" class="mt-10" aria-labelledby="komentar-title">
            <div>
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Utas warga</p>
                <h2 id="komentar-title" class="mt-1 text-2xl font-extrabold text-blue-950">Komentar publik</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Bagikan informasi tambahan yang relevan dan tetap santun. Jangan menuliskan nomor telepon, alamat pribadi, atau data sensitif.</p>
            </div>
            <form method="POST" action="{{ route('public.keamanan.news.comments.store', $berita) }}" data-disable-on-submit class="mt-5 space-y-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                @csrf
                <input type="hidden" name="form_token" value="{{ $formTokens['comment'] }}">
                <div>
                    <label for="nama_pengirim" class="mb-2 block text-sm font-bold">Nama</label>
                    <input id="nama_pengirim" name="nama_pengirim" value="{{ old('nama_pengirim') }}" maxlength="100" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
                <div>
                    <label for="isi_komentar" class="mb-2 block text-sm font-bold">Komentar</label>
                    <textarea id="isi_komentar" name="isi_komentar" rows="4" minlength="2" maxlength="2000" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('isi_komentar') }}</textarea>
                </div>
                <p class="text-xs text-slate-500">Komentar langsung tampil dan dapat dimoderasi. Maksimal 5 kiriman per menit.</p>
                <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-paper-plane mr-2"></i>Kirim komentar</button>
            </form>
            <div class="mt-6 space-y-3">
                @forelse ($berita->komentars as $komentar)
                    <article class="rounded-2xl border border-slate-200 bg-white p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-bold text-blue-950">{{ $komentar->nama_pengirim }}</h3>
                            <time class="text-xs text-slate-500">{{ $komentar->created_at->format('d/m/Y H:i') }}</time>
                        </div>
                        <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $komentar->isi_komentar }}</p>
                        <form method="POST" action="{{ route('public.keamanan.news.comments.report', [$berita, $komentar]) }}" data-disable-on-submit class="mt-4 flex flex-wrap items-end gap-2">
                            @csrf
                            <input type="hidden" name="form_token" value="{{ $formTokens['report_comments'][$komentar->id] }}">
                            <label class="text-xs font-semibold text-slate-600">
                                Laporkan komentar
                                <select name="reason" required class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    <option value="">Pilih alasan</option>
                                    <option value="informasi_tidak_tepat">Informasi tidak tepat</option>
                                    <option value="data_pribadi">Memuat data pribadi</option>
                                    <option value="spam">Spam</option>
                                    <option value="konten_tidak_pantas">Konten tidak pantas</option>
                                    <option value="lainnya">Lainnya</option>
                                </select>
                            </label>
                            <input name="details" maxlength="500" aria-label="Keterangan laporan komentar" placeholder="Keterangan opsional" class="min-w-44 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <button class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-bold text-rose-800 hover:bg-rose-50">Laporkan</button>
                        </form>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500">Belum ada komentar. Jadilah warga pertama yang berbagi informasi.</p>
                @endforelse
            </div>
        </section>
    </section>
@endsection
