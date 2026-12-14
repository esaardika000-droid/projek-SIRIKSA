@extends('layouts.admin')

@section('title', 'Detail Info Keamanan')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.berita-keamanan.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke daftar berita</a>
        <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-blue-950">{{ $berita->judul }}</h1>
                <p class="mt-2 text-sm text-slate-600">
                    {{ $berita->kategori }} ·
                    @if ($berita->wilayahLinmas)
                        {{ $berita->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $berita->wilayahLinmas->nama }},
                    @endif
                    Kecamatan {{ $berita->kecamatan->nama }}
                </p>
            </div>
            @if ($berita->status !== \App\Models\BeritaKeamanan::STATUS_PENDING)
                <a href="{{ route('admin.berita-keamanan.edit', $berita) }}" class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-bold text-blue-900 hover:bg-white"><i class="fa-solid fa-pen mr-2"></i>Ubah berita</a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div role="status" class="mb-5 max-w-4xl rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
    @endif

    <article class="max-w-4xl rounded-2xl bg-white p-5 shadow-sm sm:p-7">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-5">
            <p class="text-sm text-slate-500">Dibuat {{ $berita->created_at->format('d/m/Y H:i') }}</p>
            @php
                $statusLabel = \App\Models\BeritaKeamanan::STATUS_OPTIONS[$berita->status] ?? ($berita->is_published ? 'Terbit' : 'Draf');
                $statusColor = match ($berita->status) {
                    \App\Models\BeritaKeamanan::STATUS_PENDING => 'bg-amber-100 text-amber-800',
                    \App\Models\BeritaKeamanan::STATUS_PUBLISHED => 'bg-emerald-100 text-emerald-800',
                    \App\Models\BeritaKeamanan::STATUS_REJECTED => 'bg-rose-100 text-rose-800',
                    default => 'bg-slate-100 text-slate-700',
                };
            @endphp
            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusColor }}">{{ $statusLabel }}</span>
        </div>
        @if ($berita->foto)
            <img src="{{ route('admin.berita-keamanan.photo', $berita) }}" alt="Foto berita: {{ $berita->judul }}" class="mt-5 max-h-[28rem] w-full rounded-xl object-cover">
        @endif
        <p class="mt-5 whitespace-pre-line text-sm leading-7 text-slate-700">{{ $berita->isi_berita }}</p>
    </article>

    @if ($berita->isCitizenSubmission())
        <section class="mt-5 max-w-4xl rounded-2xl border border-blue-100 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="identitas-pengirim">
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Informasi internal</p>
            <h2 id="identitas-pengirim" class="mt-1 text-xl font-extrabold text-blue-950">Pengirim berita</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-3">
                <div><dt class="font-semibold text-slate-500">Mode tampilan publik</dt><dd class="mt-1 font-bold text-blue-950">{{ $berita->is_anonymous ? 'Anonim' : 'Tampil Nama' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Nama tersimpan</dt><dd class="mt-1 text-slate-800">{{ $berita->nama_pengirim ?: 'Tidak diisi' }}</dd></div>
                <div><dt class="font-semibold text-slate-500">Kontak (khusus Admin)</dt><dd class="mt-1 text-slate-800">{{ $berita->kontak_pengirim ?: 'Tidak diisi' }}</dd></div>
            </dl>
        </section>
    @endif

    @if ($berita->status === \App\Models\BeritaKeamanan::STATUS_PENDING)
        <section class="mt-5 flex flex-wrap gap-3 max-w-4xl rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <p class="w-full text-sm text-amber-900">Periksa isi dan informasi pengirim sebelum berita diterbitkan.</p>
            <form method="POST" action="{{ route('admin.berita-keamanan.approve', $berita) }}" data-disable-on-submit>
                @csrf
                <button class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white hover:bg-emerald-800">Setujui &amp; Terbitkan</button>
            </form>
            <form method="POST" action="{{ route('admin.berita-keamanan.reject', $berita) }}" data-disable-on-submit>
                @csrf
                <button class="rounded-xl border border-rose-300 bg-white px-5 py-3 text-sm font-bold text-rose-700 hover:bg-rose-50">Tolak</button>
            </form>
        </section>
    @endif

    <section class="mt-8 max-w-4xl" aria-labelledby="komentar-moderasi">
        <div class="mb-4">
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Moderasi</p>
            <h2 id="komentar-moderasi" class="mt-1 text-2xl font-extrabold text-blue-950">Komentar warga ({{ $berita->komentars->count() }})</h2>
        </div>
        <div class="space-y-3">
            @forelse ($berita->komentars as $komentar)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                        <div>
                            <p class="font-bold text-blue-950">{{ $komentar->nama_pengirim }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $komentar->created_at->format('d/m/Y H:i') }} · {{ $komentar->is_visible ? 'Tampil publik' : 'Disembunyikan' }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('admin.komentar-berita.toggle-visibility', $komentar) }}">
                                @csrf
                                <button class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold text-blue-900 hover:bg-slate-50">{{ $komentar->is_visible ? 'Sembunyikan' : 'Tampilkan' }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.komentar-berita.destroy', $komentar) }}" onsubmit="return confirm('Hapus komentar ini secara permanen?')">
                                @csrf
                                @method('DELETE')
                                <button class="rounded-lg border border-rose-200 px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-50">Hapus</button>
                            </form>
                        </div>
                    </div>
                    <p class="mt-4 whitespace-pre-line text-sm leading-6 text-slate-700">{{ $komentar->isi_komentar }}</p>
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500">Belum ada komentar pada berita ini.</p>
            @endforelse
        </div>
    </section>
@endsection
