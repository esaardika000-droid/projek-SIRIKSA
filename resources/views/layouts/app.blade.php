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
    <title>@yield('title', config('app.name')) | {{ config('app.name') }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: "DM Sans", sans-serif; }
        h1, h2, h3, .font-heading { font-family: "Manrope", sans-serif; }
    </style>
    @include('shared.micro-interactions-styles')
    @stack('styles')
</head>
<body class="app-interactions min-h-screen bg-slate-50 text-slate-800 antialiased">
    <div data-page-progress data-active="false" aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 z-[100] h-1">
        <span data-page-progress-fill class="block h-full bg-emerald-400 shadow-sm" style="width: 0%"></span>
    </div>
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
            <a href="{{ route('public.home') }}" class="flex items-center gap-3">
                <img src="{{ asset('images/logo.png') }}" alt="Logo Satuan Polisi Pamong Praja" class="h-10 w-auto object-contain">
                <span>
                    <span class="block font-heading text-lg font-extrabold tracking-tight text-blue-950">SIRIKSA</span>
                    <span class="hidden text-xs text-slate-500 sm:block">Sistem Informasi Respons Kepatuhan dan Perlindungan Masyarakat</span>
                </span>
            </a>
            <nav class="flex items-center gap-2 text-sm font-semibold sm:gap-5">
                <button type="button" data-theme-toggle aria-label="Ubah tema" aria-pressed="false" class="rounded-lg border border-slate-300 px-3 py-2 text-slate-700 hover:bg-slate-50" title="Ubah tema">
                    <i data-theme-icon class="fa-solid fa-moon sm:mr-1"></i><span data-theme-label class="hidden sm:inline">Gelap</span>
                </button>
                <a class="hidden text-slate-600 hover:text-blue-900 sm:inline" href="{{ route('public.home') }}">Beranda</a>
                <a class="hidden text-slate-600 hover:text-blue-900 md:inline" href="{{ route('public.keamanan.index') }}">Keamanan &amp; Linmas</a>
                <a class="rounded-lg border border-emerald-200 px-2.5 py-2 text-emerald-800 hover:bg-emerald-50 lg:border-0 lg:px-0 lg:py-0" href="{{ route('public.linmas-transparency.index') }}" aria-label="Transparansi Linmas" title="Transparansi Linmas"><i class="fa-solid fa-chart-line lg:mr-1"></i><span class="hidden lg:inline">Transparansi Linmas</span></a>
                <a class="text-slate-600 hover:text-blue-900" href="{{ route('public.reports.create') }}" aria-label="Ajukan laporan" title="Ajukan laporan"><i class="fa-solid fa-pen-to-square sm:mr-1"></i><span class="hidden sm:inline">Ajukan Laporan</span></a>
                <a class="rounded-lg bg-blue-950 px-3 py-2 text-white hover:bg-blue-900 sm:px-4" href="{{ route('public.tracking') }}" aria-label="Lacak tiket"><i class="fa-solid fa-magnifying-glass sm:mr-1"></i><span class="hidden sm:inline">Lacak</span></a>
                @guest
                    <a class="rounded-lg border border-emerald-700 px-3 py-2 text-emerald-800 hover:bg-emerald-50 sm:px-4" href="{{ route('public.login') }}" aria-label="Login Publik" title="Login Publik"><i class="fa-solid fa-right-to-bracket sm:mr-1"></i><span class="hidden sm:inline">Login Publik</span></a>
                @endguest
                @auth
                    @if (auth()->user()->role === \App\Models\User::ROLE_WARGA)
                        <a class="rounded-lg border border-emerald-700 px-3 py-2 text-emerald-800 hover:bg-emerald-50 sm:px-4" href="{{ route('public.portal') }}" aria-label="Portal Warga" title="Portal Warga"><i class="fa-solid fa-house-user sm:mr-1"></i><span class="hidden sm:inline">Portal Warga</span></a>
                    @elseif (auth()->user()->role === \App\Models\User::ROLE_PETUGAS)
                        <a class="rounded-lg border border-blue-950 px-3 py-2 text-blue-950 hover:bg-blue-50 sm:px-4" href="{{ route('petugas.tugas.index') }}" aria-label="Tugas Saya" title="Tugas Saya"><i class="fa-solid fa-list-check sm:mr-1"></i><span class="hidden sm:inline">Tugas Saya</span></a>
                    @else
                        <a class="rounded-lg border border-blue-950 px-3 py-2 text-blue-950 hover:bg-blue-50 sm:px-4" href="{{ route('admin.dashboard') }}" aria-label="Dashboard Admin" title="Dashboard Admin"><i class="fa-solid fa-gauge-high sm:mr-1"></i><span class="hidden sm:inline">Panel Admin</span></a>
                    @endif
                    <form method="POST" action="{{ auth()->user()->role === \App\Models\User::ROLE_WARGA ? route('public.logout') : route('admin.logout') }}">
                        @csrf
                        <button class="rounded-lg border border-slate-300 px-3 py-2 text-slate-700 hover:bg-slate-50 sm:px-4" aria-label="Keluar" title="Keluar"><i class="fa-solid fa-right-from-bracket sm:mr-1"></i><span class="hidden sm:inline">Keluar</span></button>
                    </form>
                @endauth
            </nav>
        </div>
    </header>

    @if (session('success'))
        <div class="mx-auto mt-5 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div data-interaction-entry class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"><i class="fa-solid fa-circle-check mr-2"></i>{{ session('success') }}</div>
        </div>
    @endif
    @if ($errors->any())
        <div class="mx-auto mt-5 max-w-7xl px-4 sm:px-6 lg:px-8">
            <div data-interaction-entry class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <p class="mb-1 font-bold">Mohon periksa kembali data Anda:</p>
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        </div>
    @endif

    <main>@yield('content')</main>

    <footer class="mt-16 border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p><span class="font-bold text-blue-950">SIRIKSA</span> &mdash; Sistem Informasi Respons Kepatuhan dan Perlindungan Masyarakat.</p>
            @guest
                <div class="flex flex-wrap gap-4">
                    <a href="{{ route('petugas.login') }}" class="hover:text-blue-900"><i class="fa-solid fa-user-shield mr-1"></i>Login Petugas</a>
                    <a href="{{ route('login') }}" class="hover:text-blue-900"><i class="fa-solid fa-lock mr-1"></i>Login Admin</a>
                </div>
            @endguest
            @auth
                @if (auth()->user()->role === \App\Models\User::ROLE_PETUGAS)
                    <a href="{{ route('petugas.tugas.index') }}" class="hover:text-blue-900"><i class="fa-solid fa-list-check mr-1"></i> Tugas Saya</a>
                @elseif (auth()->user()->role === \App\Models\User::ROLE_ADMIN)
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-blue-900"><i class="fa-solid fa-gauge-high mr-1"></i> Panel Admin</a>
                @endif
            @endauth
        </div>
    </footer>
    @include('shared.pwa-install-banner')
    @stack('scripts')
    @include('shared.micro-interactions-script')
</body>
</html>
