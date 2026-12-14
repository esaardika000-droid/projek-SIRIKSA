@extends('layouts.app')

@section('title', 'Portal Publik')

@section('content')
    <section id="pemantauan-satpol-pp" class="bg-slate-100 py-8 sm:py-10" aria-labelledby="satpol-pp-dashboard-heading">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl border border-sky-100 bg-white p-5 shadow-sm sm:p-7">
                <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
                    <div class="max-w-3xl">
                        <p class="text-sm font-bold uppercase tracking-widest text-sky-700">Akuntabilitas pelayanan publik</p>
                        <h1 id="satpol-pp-dashboard-heading" class="mt-2 text-3xl font-extrabold text-blue-950 sm:text-4xl">Pemantauan Petugas Satpol PP &amp; Kepatuhan Standar Pelayanan</h1>
                        <p class="mt-3 text-sm leading-6 text-slate-600">Ringkasan pemantauan bulan {{ $satpolPpSummary['periode_mulai']->translatedFormat('F Y') }}. Data tugas yang belum selesai ditandai sedang berjalan.</p>
                    </div>
                    <form method="GET" action="{{ route('public.home') }}" class="flex w-full flex-col gap-2 sm:flex-row lg:w-auto">
                        <label for="dashboard-regu" class="sr-only">Filter pemantauan berdasarkan regu atau bidang</label>
                        <select id="dashboard-regu" name="regu_bidang" class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm sm:min-w-64">
                            <option value="">Semua regu/bidang</option>
                            @foreach ($reguBidangOptions as $reguBidang)
                                <option value="{{ $reguBidang }}" @selected(($filters['regu_bidang'] ?? '') === $reguBidang)>{{ $reguBidang }}</option>
                            @endforeach
                        </select>
                        <div class="flex gap-2">
                            <button class="flex-1 rounded-xl bg-blue-950 px-4 py-3 text-sm font-bold text-white hover:bg-blue-900 sm:flex-none">Terapkan</button>
                            @if (filled($filters['regu_bidang'] ?? null))
                                <a href="{{ route('public.home') }}" class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">Reset</a>
                            @endif
                        </div>
                    </form>
                </div>

                <div class="mt-6">
                    @include('shared.satpol-pp-summary-cards', ['stats' => $satpolPpSummary])
                </div>

                <div class="mt-7">
                    <h2 class="text-xl font-extrabold text-blue-950">Ringkasan per bidang resmi</h2>
                    <p class="mt-1 text-sm text-slate-500">Data publik ditampilkan sebagai agregat tanpa nama petugas, NIP/NRP, kontak, lokasi pribadi, atau catatan internal.</p>
                </div>

                <div class="mt-4 grid gap-4 lg:grid-cols-3">
                    @foreach ($satpolPpFieldSummaries as $bidang => $fieldSummary)
                        <article class="rounded-2xl border border-slate-200 bg-slate-50 p-5">
                            <h3 class="text-sm font-extrabold leading-5 text-blue-950">{{ $bidang }}</h3>
                            <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <dt class="text-xs text-slate-500">Petugas</dt>
                                    <dd class="mt-1 text-xl font-extrabold text-blue-950">{{ number_format($fieldSummary['total_petugas'], 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Tugas selesai</dt>
                                    <dd class="mt-1 text-xl font-extrabold text-emerald-800">{{ number_format($fieldSummary['total_pemantauan_selesai'], 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Sedang bertugas</dt>
                                    <dd class="mt-1 font-extrabold text-sky-800">{{ number_format($fieldSummary['bertugas'], 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs text-slate-500">Kepatuhan</dt>
                                    <dd class="mt-1 font-extrabold text-emerald-800">{{ $fieldSummary['tingkat_kepatuhan'] === null ? '—' : number_format($fieldSummary['tingkat_kepatuhan'], 1, ',', '.').'%' }}</dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-slate-500">Ringkasan kepatuhan dihitung dari pemantauan yang selesai pada bulan berjalan.</p>
            </div>
        </div>
    </section>

    <section class="relative overflow-hidden bg-blue-950 text-white">
        <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 80% 20%, #34d399 0, transparent 30%), radial-gradient(circle at 10% 100%, #60a5fa 0, transparent 35%);"></div>
        <div class="relative mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 md:grid-cols-[1.2fr_.8fr] md:items-center md:py-24 lg:px-8">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-emerald-200"><i class="fa-solid fa-shield-halved"></i>Selamat datang di SIRIKSA</span>
                <h2 class="mt-6 max-w-3xl text-4xl font-extrabold leading-tight sm:text-5xl">Layanan publik dan informasi Linmas <span class="text-emerald-300">dalam satu portal.</span></h2>
                <p class="mt-5 max-w-2xl text-base leading-7 text-blue-100 sm:text-lg">Temukan layanan Satpol PP Sumedang, sampaikan laporan, daftar sebagai anggota Linmas, dan pantau informasi publik tanpa perlu login.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('public.reports.create') }}" class="rounded-xl bg-emerald-400 px-5 py-3 font-bold text-blue-950 shadow-lg shadow-emerald-950/20 hover:bg-emerald-300"><i class="fa-solid fa-pen-to-square mr-2"></i>Ajukan Laporan</a>
                    <a href="{{ route('public.portal') }}" class="rounded-xl border border-white/25 px-5 py-3 font-bold text-white hover:bg-white/10"><i class="fa-solid fa-list-check mr-2"></i>Lihat Katalog Layanan</a>
                    @guest
                        <a href="{{ route('public.login') }}" class="rounded-xl border border-emerald-300/50 bg-emerald-300/10 px-5 py-3 font-bold text-emerald-100 hover:bg-emerald-300/20"><i class="fa-solid fa-right-to-bracket mr-2"></i>Login Publik</a>
                    @endguest
                </div>
            </div>
            <div class="rounded-3xl border border-white/15 bg-white/10 p-6 shadow-2xl backdrop-blur sm:p-8">
                <div class="flex items-center justify-between">
                    <div><p class="text-sm font-semibold text-blue-100">Portal untuk masyarakat</p><p class="mt-1 text-2xl font-extrabold">Mudah. Terbuka. Tuntas.</p></div>
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-400 text-2xl text-blue-950"><i class="fa-solid fa-handshake-angle"></i></span>
                </div>
                <div class="mt-7 space-y-4">
                    <div class="flex gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-emerald-300"><i class="fa-solid fa-check"></i></span><p class="text-sm leading-6 text-blue-50">Akses layanan masyarakat dan laporan tanpa akun.</p></div>
                    <div class="flex gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-emerald-300"><i class="fa-solid fa-check"></i></span><p class="text-sm leading-6 text-blue-50">Pendaftaran Linmas menunggu verifikasi petugas sebelum personel diaktifkan.</p></div>
                    <div class="flex gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-emerald-300"><i class="fa-solid fa-check"></i></span><p class="text-sm leading-6 text-blue-50">Informasi personel dan evaluasi publik ditampilkan secara terbatas dan agregat.</p></div>
                </div>
            </div>
        </div>
    </section>

    <main class="mx-auto max-w-7xl space-y-12 px-4 py-12 sm:px-6 lg:px-8">
        <section id="layanan-masyarakat" aria-labelledby="layanan-masyarakat-heading">
            <div class="max-w-3xl">
                <p class="text-sm font-bold uppercase tracking-widest text-blue-700">Kategori 01</p>
                <h2 id="layanan-masyarakat-heading" class="mt-2 text-3xl font-extrabold text-blue-950">Layanan Masyarakat</h2>
                <p class="mt-2 leading-7 text-slate-600">Akses layanan, sampaikan laporan, atau cari personel Linmas aktif di wilayah Anda.</p>
            </div>
            <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <a href="{{ route('public.portal') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-blue-300 hover:bg-blue-50/40 hover:shadow-xl active:scale-[0.99]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700"><i class="fa-solid fa-list-check transition-transform duration-300 group-hover:scale-110"></i></span>
                    <h3 class="mt-4 font-extrabold text-blue-950">Katalog layanan</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Lihat standar pelayanan, persyaratan, dan alur pengajuan.</p>
                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-blue-800">Lihat layanan <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                </a>
                <a href="{{ route('public.reports.create') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-emerald-300 hover:bg-emerald-50/40 hover:shadow-xl active:scale-[0.99]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><i class="fa-solid fa-file-circle-plus transition-transform duration-300 group-hover:scale-110"></i></span>
                    <h3 class="mt-4 font-extrabold text-blue-950">Ajukan laporan</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Pilih layanan dan kirim pengajuan atau laporan kepada petugas.</p>
                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-emerald-800">Buka formulir <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                </a>
                <a href="{{ route('public.tracking') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-indigo-300 hover:bg-indigo-50/40 hover:shadow-xl active:scale-[0.99]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700"><i class="fa-solid fa-magnifying-glass transition-transform duration-300 group-hover:scale-110"></i></span>
                    <h3 class="mt-4 font-extrabold text-blue-950">Lacak tiket</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Periksa perkembangan pengajuan menggunakan nomor tiket.</p>
                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-indigo-800">Cek status <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                </a>
                <a href="{{ route('public.keamanan.create') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-amber-300 hover:bg-amber-50/40 hover:shadow-xl active:scale-[0.99]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i class="fa-solid fa-shield-halved transition-transform duration-300 group-hover:scale-110"></i></span>
                    <h3 class="mt-4 font-extrabold text-blue-950">Laporkan gangguan keamanan</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Sampaikan laporan kejadian keamanan lingkungan.</p>
                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-amber-800">Laporkan kejadian <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                </a>
                <a href="{{ route('public.keamanan.index') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-violet-300 hover:bg-violet-50/40 hover:shadow-xl active:scale-[0.99]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-violet-50 text-violet-700"><i class="fa-solid fa-users transition-transform duration-300 group-hover:scale-110"></i></span>
                    <h3 class="mt-4 font-extrabold text-blue-950">Direktori Linmas aktif</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Cari nama dan wilayah tugas personel Linmas yang aktif.</p>
                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-violet-800">Cari personel <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                </a>
            </div>
        </section>

        <section id="pendaftaran-kegiatan-linmas" aria-labelledby="pendaftaran-kegiatan-heading">
            <div class="max-w-3xl">
                <p class="text-sm font-bold uppercase tracking-widest text-violet-700">Kategori 02</p>
                <h2 id="pendaftaran-kegiatan-heading" class="mt-2 text-3xl font-extrabold text-blue-950">Pendaftaran &amp; Kegiatan Linmas</h2>
                <p class="mt-2 leading-7 text-slate-600">Daftar melalui tautan atau QR, pelajari penggunaan absensi, dan temukan informasi kegiatan Linmas.</p>
            </div>
            <section id="pendaftaran-anggota-linmas" class="mt-6" aria-label="QR pendaftaran Anggota Linmas">
                @include('public.partials.linmas-registration-card')
            </section>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                <a href="{{ route('public.keamanan.index') }}#absensi-qr-linmas" class="group rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-emerald-400 hover:bg-emerald-50/40 hover:shadow-xl active:scale-[0.99]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><i class="fa-solid fa-qrcode transition-transform duration-300 group-hover:scale-110"></i></span>
                    <h3 class="mt-4 font-extrabold text-blue-950">Petunjuk absensi QR</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Personel memindai QR khusus wilayah atau kegiatan yang tersedia di posko.</p>
                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-emerald-800">Baca petunjuk <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                </a>
                <a href="{{ route('public.linmas-transparency.index') }}#jadwal-publik-heading" class="group rounded-2xl border border-amber-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-amber-400 hover:bg-amber-50/40 hover:shadow-xl active:scale-[0.99]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i class="fa-solid fa-calendar-days transition-transform duration-300 group-hover:scale-110"></i></span>
                    <h3 class="mt-4 font-extrabold text-blue-950">Informasi kegiatan Linmas</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Lihat jadwal kegiatan dan informasi umum yang tersedia untuk publik.</p>
                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-amber-800">Lihat jadwal <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                </a>
            </div>
        </section>

        <section id="transparansi-publik" aria-labelledby="transparansi-publik-heading">
            <div class="max-w-3xl">
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Kategori 03</p>
                <h2 id="transparansi-publik-heading" class="mt-2 text-3xl font-extrabold text-blue-950">Transparansi Publik</h2>
                <p class="mt-2 leading-7 text-slate-600">Pantau informasi agregat yang aman untuk publik tanpa membuka catatan internal atau data pribadi.</p>
            </div>
            <div class="mt-6 grid gap-4 md:grid-cols-3">
                <a href="{{ route('public.linmas-transparency.index') }}#absensi-qr-heading" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-emerald-300 hover:bg-emerald-50/40 hover:shadow-xl active:scale-[0.99]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><i class="fa-solid fa-chart-column transition-transform duration-300 group-hover:scale-110"></i></span>
                    <h3 class="mt-4 font-extrabold text-blue-950">Rekap absensi</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Ringkasan kehadiran Linmas per wilayah dan periode.</p>
                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-emerald-800">Lihat rekap <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                </a>
                <a href="{{ route('public.linmas-transparency.index') }}#jadwal-publik-heading" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-blue-300 hover:bg-blue-50/40 hover:shadow-xl active:scale-[0.99]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700"><i class="fa-solid fa-calendar-check transition-transform duration-300 group-hover:scale-110"></i></span>
                    <h3 class="mt-4 font-extrabold text-blue-950">Jadwal kegiatan &amp; operasional</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Informasi jadwal umum yang dapat difilter berdasarkan wilayah dan tanggal.</p>
                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-blue-800">Lihat jadwal <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                </a>
                <a href="{{ route('public.linmas-transparency.index') }}#evaluasi-publik-heading" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-indigo-300 hover:bg-indigo-50/40 hover:shadow-xl active:scale-[0.99]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700"><i class="fa-solid fa-chart-line transition-transform duration-300 group-hover:scale-110"></i></span>
                    <h3 class="mt-4 font-extrabold text-blue-950">Evaluasi kinerja agregat</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Ringkasan penyelesaian dan kinerja Linmas per wilayah.</p>
                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-indigo-800">Lihat ringkasan <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                </a>
                <a href="{{ route('public.linmas-transparency.index') }}#status-kesiapsiagaan-heading" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-amber-300 hover:bg-amber-50/40 hover:shadow-xl active:scale-[0.99]">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-700"><i class="fa-solid fa-shield-halved transition-transform duration-300 group-hover:scale-110"></i></span>
                    <h3 class="mt-4 font-extrabold text-blue-950">Kesiapsiagaan wilayah</h3>
                    <p class="mt-1 text-sm leading-6 text-slate-600">Pantau status kesiapan, personel aktif, dan jadwal mingguan tiap desa/kelurahan.</p>
                    <span class="mt-4 inline-flex items-center gap-2 text-sm font-bold text-amber-800">Lihat status wilayah <i class="fa-solid fa-arrow-right transition-transform duration-300 group-hover:translate-x-1"></i></span>
                </a>
            </div>
        </section>
    </main>
@endsection
