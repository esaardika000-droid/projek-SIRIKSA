<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('shared.theme-styles')
    @include('shared.theme-script')
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/siriksa-icon-192.png') }}">
    <meta name="theme-color" content="#172554">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="SIRIKSA">
    <title>@yield('title', 'Panel Petugas') | {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: "DM Sans", sans-serif; } h1, h2, h3 { font-family: "Manrope", sans-serif; }</style>
    @include('shared.micro-interactions-styles')
    @stack('styles')
</head>
<body class="app-interactions min-h-screen bg-slate-100 text-slate-800 antialiased">
    <div data-page-progress data-active="false" aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 z-[100] h-1">
        <span data-page-progress-fill class="block h-full bg-emerald-400 shadow-sm" style="width: 0%"></span>
    </div>
    <header class="bg-blue-950 text-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="Logo Satuan Polisi Pamong Praja" class="h-10 w-auto object-contain">
                <div><p class="font-heading font-extrabold tracking-wide">SIRIKSA</p><p class="text-[10px] leading-4 text-blue-200">Sistem Informasi Respons Kepatuhan dan Perlindungan Masyarakat</p><p class="text-xs text-blue-200">Panel Petugas</p></div>
            </div>
            <div class="flex items-center gap-3 text-sm">
                <button type="button" data-theme-toggle aria-label="Ubah tema" aria-pressed="false" class="rounded-lg border border-white/20 px-3 py-2 hover:bg-white/10">
                    <i data-theme-icon class="fa-solid fa-moon sm:mr-1"></i><span data-theme-label class="hidden sm:inline">Gelap</span>
                </button>
                <span class="hidden text-blue-100 sm:inline">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="rounded-lg border border-white/20 px-3 py-2 hover:bg-white/10"><i class="fa-solid fa-right-from-bracket mr-1"></i> Keluar</button>
                </form>
            </div>
        </div>
    </header>
    <div class="mx-auto grid max-w-7xl gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[220px_1fr] lg:px-8">
        <aside>
            <nav class="flex gap-2 overflow-x-auto rounded-2xl bg-white p-3 shadow-sm lg:flex-col">
                <a href="{{ route('admin.dashboard') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.dashboard') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-chart-pie mr-2 w-4"></i>Ringkasan</a>
                <a href="{{ route('admin.laporan.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.laporan.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-inbox mr-2 w-4"></i>Data Laporan</a>
                <a href="{{ route('admin.layanan.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.layanan.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-list-check mr-2 w-4"></i>Standar Layanan</a>
                @can('manage-users')
                    <a href="{{ route('admin.users.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.users.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-user-gear mr-2 w-4"></i>Kelola Akun</a>
                    <a href="{{ route('admin.petugas-activation-codes.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.petugas-activation-codes.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-key mr-2 w-4"></i>Kode Aktivasi Petugas</a>
                @endcan
                <a href="{{ route('admin.personel-linmas.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.personel-linmas.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-people-group mr-2 w-4"></i>Personel Linmas</a>
                <a href="{{ route('admin.wilayah-linmas.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.wilayah-linmas.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-map-location-dot mr-2 w-4"></i>Data Wilayah</a>
                <a href="{{ route('admin.absensi-linmas.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.absensi-linmas.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-qrcode mr-2 w-4"></i>Absensi QR Linmas</a>
                @can('manage-users')
                    <a href="{{ route('admin.kegiatan-linmas.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.kegiatan-linmas.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-calendar-days mr-2 w-4"></i>Jadwal Kegiatan Linmas</a>
                    <a href="{{ route('admin.jadwal-operasional.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.jadwal-operasional.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-calendar-check mr-2 w-4"></i>Jadwal Operasional</a>
                    <a href="{{ route('admin.evaluasi-linmas.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.evaluasi-linmas.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-chart-line mr-2 w-4"></i>Evaluasi Kinerja Linmas</a>
                    <a href="{{ route('admin.pemantauan-satpol-pp.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.pemantauan-satpol-pp.*', 'admin.petugas-satpol-pp.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-user-shield mr-2 w-4"></i>Pemantauan Satpol PP</a>
                    <a href="{{ route('admin.berita-keamanan.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.berita-keamanan.*', 'admin.komentar-berita.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-newspaper mr-2 w-4"></i>Info Keamanan / Berita</a>
                    <a href="{{ route('admin.content-reports.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.content-reports.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-flag mr-2 w-4"></i>Laporan Konten</a>
                    <a href="{{ route('admin.audit-logs.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.audit-logs.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-clock-rotate-left mr-2 w-4"></i>Riwayat Audit</a>
                    <a href="{{ route('admin.performance-reports.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.performance-reports.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-file-export mr-2 w-4"></i>Rekap &amp; Ekspor Kinerja</a>
                @endcan
                <a href="{{ route('admin.laporan-keamanan.index') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold {{ request()->routeIs('admin.laporan-keamanan.*') ? 'bg-blue-50 text-blue-950' : 'text-slate-600 hover:bg-slate-50' }}"><i class="fa-solid fa-shield-halved mr-2 w-4"></i>Laporan Keamanan</a>
                <a href="{{ route('public.home') }}" class="whitespace-nowrap rounded-xl px-4 py-3 text-sm font-semibold text-slate-600 hover:bg-slate-50"><i class="fa-solid fa-arrow-up-right-from-square mr-2 w-4"></i>Portal Publik</a>
            </nav>
        </aside>
        <main class="min-w-0">
            @if (session('success'))
                <div data-interaction-entry class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><i class="fa-solid fa-circle-check mr-2"></i>{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div data-interaction-entry class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <p class="mb-1 font-bold">Mohon periksa kembali:</p>
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
    @include('shared.pwa-install-banner')
    @stack('scripts')
    @include('shared.micro-interactions-script')
</body>
</html>
