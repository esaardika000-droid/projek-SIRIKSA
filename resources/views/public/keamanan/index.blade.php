@extends('layouts.app')

@section('title', 'Keamanan & Linmas')

@section('content')
    <section class="bg-blue-950 text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-300">Perlindungan masyarakat</p>
            <div class="mt-3 flex flex-col justify-between gap-5 md:flex-row md:items-end">
                <div>
                    <h1 class="text-3xl font-extrabold sm:text-4xl">Keamanan &amp; Linmas</h1>
                    <p class="mt-3 max-w-2xl leading-7 text-blue-100">Temukan personel Perlindungan Masyarakat di desa/kelurahan Anda dan sampaikan laporan kejadian keamanan.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ route('public.keamanan.create') }}" class="w-fit rounded-xl bg-emerald-400 px-5 py-3 font-bold text-blue-950 hover:bg-emerald-300"><i class="fa-solid fa-shield-halved mr-2"></i>Laporkan Kejadian</a>
                    <a href="{{ route('public.keamanan.news.create') }}" class="w-fit rounded-xl border border-blue-200 px-5 py-3 font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-newspaper mr-2"></i>Kirim Berita</a>
                </div>
            </div>
            <a href="#absensi-qr-linmas" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-emerald-200 hover:text-white"><i class="fa-solid fa-qrcode"></i>Informasi absensi QR untuk personel Linmas</a>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        @if (session('success'))
            <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">{{ session('success') }}</div>
        @endif

        <div class="grid gap-8 lg:grid-cols-[.8fr_1.2fr]">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Direktori personel</p>
                <h2 class="mt-2 text-xl font-extrabold text-blue-950">Cari Linmas wilayah Anda</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Pilih kecamatan dan desa/kelurahan untuk menyaring personel Linmas aktif serta info keamanan wilayah.</p>
                <form method="GET" action="{{ route('public.keamanan.index') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="mt-5 space-y-4">
                    <div data-searchable-control>
                        <label for="kecamatan_id" class="mb-2 block text-sm font-bold">Kecamatan</label>
                        <input type="search" name="kecamatan_search" value="{{ request('kecamatan_search') }}" data-select-search aria-label="Cari kecamatan" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                        <select id="kecamatan_id" name="kecamatan_id" data-kecamatan-select data-searchable-select class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                            <option value="">Pilih kecamatan</option>
                            @foreach ($kecamatans as $kecamatan)
                                <option value="{{ $kecamatan->id }}" @selected((string) $selectedKecamatanId === (string) $kecamatan->id)>{{ $kecamatan->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div data-searchable-control>
                        <label for="wilayah_linmas_id" class="mb-2 block text-sm font-bold">Desa/Kelurahan</label>
                        <input type="search" name="wilayah_search" value="{{ request('wilayah_search') }}" data-select-search aria-label="Cari desa atau kelurahan" placeholder="Cari desa/kelurahan..." @disabled(! $selectedKecamatanId) class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                        <select id="wilayah_linmas_id" name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ $selectedWilayahId }}" @disabled(! $selectedKecamatanId) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                            <option value="">Pilih desa/kelurahan</option>
                            @foreach ($wilayahOptions as $wilayahOption)
                                <option value="{{ $wilayahOption->id }}" @selected((string) $selectedWilayahId === (string) $wilayahOption->id)>{{ $wilayahOption->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayahOption->nama }}</option>
                            @endforeach
                        </select>
                        <p data-area-error role="status" class="mt-2 text-xs text-rose-700"></p>
                    </div>
                    <div>
                        <label for="linmas-nama" class="mb-2 block text-sm font-bold">Nama personel</label>
                        <input id="linmas-nama" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama Linmas..." class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                    </div>
                    <button class="w-full rounded-xl bg-blue-950 px-4 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-magnifying-glass mr-2"></i>Tampilkan personel</button>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Direktori personel aktif</p>
                <div class="mt-2 flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                    <div>
                        <h2 class="text-xl font-extrabold text-blue-950">Personel Linmas</h2>
                        <p class="mt-1 text-sm text-slate-500">Nama dan wilayah tugas personel yang berstatus aktif.</p>
                    </div>
                    <p class="text-sm font-semibold text-slate-600">Total: {{ number_format($personel->total(), 0, ',', '.') }} personel</p>
                </div>
                @if ($personel->isNotEmpty())
                    <div class="mt-5 space-y-3 md:hidden">
                        @foreach ($personel as $item)
                            <article data-interaction-entry class="rounded-xl border border-slate-200 bg-slate-50 p-4" style="animation-delay: {{ min($loop->index * 30, 180) }}ms">
                                <h3 class="font-bold text-blue-950">{{ $item->nama }}</h3>
                                <p class="mt-2 text-sm text-slate-600">{{ $item->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $item->wilayahLinmas->nama }}</p>
                                <p class="mt-1 text-sm text-slate-500">Kecamatan {{ $item->wilayahLinmas->kecamatan->nama }}</p>
                            </article>
                        @endforeach
                    </div>
                    <div class="mt-5 hidden overflow-x-auto md:block">
                        <table class="w-full min-w-[520px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Kecamatan</th><th class="px-4 py-3">Desa/Kelurahan</th></tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($personel as $item)
                                    <tr data-interaction-entry style="animation-delay: {{ min($loop->index * 30, 180) }}ms">
                                        <td class="px-4 py-3 font-semibold text-slate-800">{{ $item->nama }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $item->wilayahLinmas->kecamatan->nama }}</td>
                                        <td class="px-4 py-3 text-slate-600">{{ $item->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $item->wilayahLinmas->nama }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-5 border-t border-slate-100 pt-4">{{ $personel->links() }}</div>
                @else
                    <div role="status" class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
                        Tidak ditemukan personel Linmas aktif untuk filter yang dipilih. Coba ubah pencarian nama, kecamatan, atau desa/kelurahan.
                    </div>
                @endif
            </div>
        </div>

        <section class="mt-12" aria-labelledby="info-keamanan-terkini">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Info keamanan wilayah</p>
                    <h2 id="info-keamanan-terkini" class="mt-2 text-2xl font-extrabold text-blue-950">Berita desa dan kewaspadaan</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Informasi yang telah diterbitkan Admin. Gunakan filter kecamatan dan desa di atas untuk mempersempit daftar.</p>
                </div>
                <p class="text-sm font-semibold text-slate-600">{{ number_format($berita->total()) }} berita</p>
            </div>
            <div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @forelse ($berita as $item)
                    <a href="{{ route('public.keamanan.news.show', $item) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-emerald-300 hover:bg-emerald-50/40 hover:shadow-xl active:scale-[0.99]">
                        <div class="flex items-center justify-between gap-3">
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800">{{ $item->kategori }}</span>
                            <time class="text-xs text-slate-500">{{ $item->created_at->format('d/m/Y') }}</time>
                        </div>
                        <h3 class="mt-4 text-lg font-extrabold text-blue-950">{{ $item->judul }}</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ \Illuminate\Support\Str::limit($item->isi_berita, 135) }}</p>
                        <p class="mt-4 text-xs font-semibold text-slate-500">
                            @if ($item->wilayahLinmas)
                                {{ $item->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $item->wilayahLinmas->nama }} ·
                            @endif
                            Kecamatan {{ $item->kecamatan->nama }}
                        </p>
                        @if ($item->publicSubmitterLabel())
                            <p class="mt-2 text-xs font-semibold text-slate-500">Dikirim oleh {{ $item->publicSubmitterLabel() }}</p>
                        @endif
                        <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-emerald-800">Baca berita <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                    </a>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500 md:col-span-2 xl:col-span-3">Belum ada berita keamanan yang dipublikasikan untuk wilayah ini.</p>
                @endforelse
            </div>
            <div class="mt-5">{{ $berita->links() }}</div>
        </section>

        <section class="mt-12" aria-labelledby="panduan-linmas">
            <div class="max-w-3xl">
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Panduan operasional</p>
                <h2 id="panduan-linmas" class="mt-2 text-2xl font-extrabold text-blue-950">Panduan Operasional Linmas</h2>
                <p class="mt-2 leading-7 text-slate-600">Jam operasional dan jadwal piket mengikuti ketentuan resmi masing-masing desa/kelurahan. Untuk keadaan darurat, segera hubungi aparat atau layanan darurat setempat.</p>
            </div>
            <div class="mt-6 grid gap-4 md:grid-cols-3">
                <article class="group rounded-2xl border border-slate-200 bg-white p-5 transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-blue-300 hover:bg-blue-50/40 hover:shadow-xl"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-900"><i class="fa-solid fa-list-check transition-transform duration-300 group-hover:scale-110"></i></span><h3 class="mt-4 font-extrabold text-blue-950">Tugas utama</h3><ul class="mt-3 list-inside list-disc space-y-2 text-sm leading-6 text-slate-600"><li>Membantu menjaga ketenteraman dan ketertiban umum.</li><li>Mendukung perlindungan masyarakat dan kesiapsiagaan bencana.</li><li>Berkoordinasi dengan aparat desa/kelurahan dan petugas terkait.</li></ul></article>
                <article class="group rounded-2xl border border-slate-200 bg-white p-5 transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-amber-300 hover:bg-amber-50/40 hover:shadow-xl"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i class="fa-solid fa-route transition-transform duration-300 group-hover:scale-110"></i></span><h3 class="mt-4 font-extrabold text-blue-950">Alur penanganan</h3><ol class="mt-3 list-inside list-decimal space-y-2 text-sm leading-6 text-slate-600"><li>Terima dan catat laporan atau temuan.</li><li>Pastikan keselamatan warga dan koordinasikan dengan aparat berwenang.</li><li>Lakukan tindakan sesuai kewenangan dan teruskan bila diperlukan.</li><li>Dokumentasikan tindak lanjut dan hasil penanganan.</li></ol></article>
                <article class="group rounded-2xl border border-slate-200 bg-white p-5 transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-emerald-300 hover:bg-emerald-50/40 hover:shadow-xl"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><i class="fa-solid fa-clock transition-transform duration-300 group-hover:scale-110"></i></span><h3 class="mt-4 font-extrabold text-blue-950">Piket dan kesiapsiagaan</h3><p class="mt-3 text-sm leading-6 text-slate-600">Personel mengikuti jadwal piket yang ditetapkan pemerintah desa/kelurahan, menjaga komunikasi posko, serta menyampaikan pergantian tugas dan kondisi wilayah kepada petugas berikutnya.</p></article>
            </div>
        </section>
        <section id="absensi-qr-linmas" class="mt-10 rounded-2xl border border-emerald-200 bg-emerald-50 p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Khusus personel Linmas</p>
                    <h2 class="mt-1 text-xl font-extrabold text-blue-950">Absensi piket dan patroli melalui QR</h2>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Pindai QR Code yang tersedia di posko atau kantor desa/kelurahan untuk mencatat Masuk Piket/Ronda, Selesai Tugas/Pulang, atau Patroli.</p>
                </div>
                <span class="inline-flex w-fit items-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-bold text-emerald-800"><i class="fa-solid fa-location-dot"></i>QR mengikuti wilayah tugas</span>
            </div>
        </section>
    </section>
    @include('shared.linmas-area-select')
@endsection
