@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <section class="relative overflow-hidden bg-blue-950 text-white">
        <div class="absolute inset-0 opacity-20" style="background-image: radial-gradient(circle at 80% 20%, #34d399 0, transparent 30%), radial-gradient(circle at 10% 100%, #60a5fa 0, transparent 35%);"></div>
        <div class="relative mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 md:grid-cols-[1.2fr_.8fr] md:items-center md:py-24 lg:px-8">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-emerald-200"><i class="fa-solid fa-shield-halved"></i> Layanan publik yang akuntabel</span>
                <h1 class="mt-6 max-w-3xl text-4xl font-extrabold leading-tight sm:text-5xl">Sampaikan aspirasi,<br><span class="text-emerald-300">pantau tindak lanjutnya.</span></h1>
                <p class="mt-5 max-w-2xl text-base leading-7 text-blue-100 sm:text-lg"><strong>SIRIKSA</strong> (Sistem Informasi Respons Kepatuhan dan Perlindungan Masyarakat) memudahkan masyarakat mengakses layanan, menyampaikan laporan, dan memantau tindak lanjut secara transparan.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('public.reports.create') }}" class="rounded-xl bg-emerald-400 px-5 py-3 font-bold text-blue-950 shadow-lg shadow-emerald-950/20 hover:bg-emerald-300"><i class="fa-solid fa-pen-to-square mr-2"></i>Ajukan Laporan</a>
                    <a href="{{ route('public.tracking') }}" class="rounded-xl border border-white/25 px-5 py-3 font-bold text-white hover:bg-white/10"><i class="fa-solid fa-magnifying-glass mr-2"></i>Lacak Tiket</a>
                    @guest
                        <a href="{{ route('public.login') }}" class="rounded-xl border border-emerald-300/50 bg-emerald-300/10 px-5 py-3 font-bold text-emerald-100 hover:bg-emerald-300/20"><i class="fa-solid fa-right-to-bracket mr-2"></i>Login Publik</a>
                    @endguest
                </div>
            </div>
            <div class="rounded-3xl border border-white/15 bg-white/10 p-6 shadow-2xl backdrop-blur sm:p-8">
                <div class="flex items-center justify-between">
                    <div><p class="text-sm font-semibold text-blue-100">Komitmen pelayanan</p><p class="mt-1 text-2xl font-extrabold">Mudah. Terbuka. Tuntas.</p></div>
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-400 text-2xl text-blue-950"><i class="fa-solid fa-handshake-angle"></i></span>
                </div>
                <div class="mt-7 space-y-4">
                    <div class="flex gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-emerald-300"><i class="fa-solid fa-check"></i></span><p class="text-sm leading-6 text-blue-50">Persyaratan, waktu, dan biaya layanan disampaikan secara terbuka.</p></div>
                    <div class="flex gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-emerald-300"><i class="fa-solid fa-check"></i></span><p class="text-sm leading-6 text-blue-50">Setiap pengajuan mendapatkan nomor tiket untuk pelacakan.</p></div>
                    <div class="flex gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-white/15 text-emerald-300"><i class="fa-solid fa-check"></i></span><p class="text-sm leading-6 text-blue-50">Petugas mencatat tindak lanjut dan hasil penyelesaian.</p></div>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto -mt-7 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xl shadow-slate-900/5 md:grid-cols-4 md:gap-5 md:p-6">
            @foreach ([['Total Layanan', $stats['layanan'], 'fa-list-check', 'text-blue-700'], ['Laporan Masuk', $stats['laporan'], 'fa-inbox', 'text-indigo-700'], ['Sedang Diproses', $stats['diproses'], 'fa-arrows-rotate', 'text-amber-600'], ['Laporan Selesai', $stats['selesai'], 'fa-circle-check', 'text-emerald-700']] as [$label, $count, $icon, $color])
                <div class="p-2"><div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-50 {{ $color }}"><i class="fa-solid {{ $icon }}"></i></span><div><p class="text-2xl font-extrabold text-slate-900">{{ number_format($count) }}</p><p class="text-xs text-slate-500 sm:text-sm">{{ $label }}</p></div></div></div>
            @endforeach
        </div>
    </section>

    <section id="pendaftaran-anggota-linmas" class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
        @include('public.partials.linmas-registration-card')
    </section>

    <section class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
        @guest
            <div class="flex flex-col gap-5 rounded-2xl border border-blue-100 bg-blue-50 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white text-blue-900"><i class="fa-solid fa-user-group"></i></span>
                    <div>
                        <p class="font-extrabold text-blue-950">Layanan publik terbuka untuk semua</p>
                        <p class="mt-1 text-sm leading-6 text-slate-600">Layanan publik, direktori Linmas, pengajuan, dan pelacakan tiket tetap dapat digunakan tanpa login.</p>
                    </div>
                </div>
                <a href="{{ route('public.login') }}" class="w-fit rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white hover:bg-emerald-800"><i class="fa-solid fa-right-to-bracket mr-2"></i>Masuk Warga</a>
            </div>
        @endguest

        @auth
            <div class="flex flex-col gap-5 rounded-2xl border border-emerald-100 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <div class="flex items-start gap-4">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-800"><i class="fa-solid fa-id-badge"></i></span>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">Informasi Akun</p>
                        <p class="mt-1 text-lg font-extrabold text-blue-950">{{ auth()->user()->name }}</p>
                        <p class="mt-1 text-sm text-slate-600">{{ auth()->user()->email }}</p>
                        <span class="mt-2 inline-flex rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-900">
                            {{ match (auth()->user()->role) {
                                \App\Models\User::ROLE_ADMIN => 'Admin',
                                \App\Models\User::ROLE_PETUGAS => 'Petugas',
                                default => 'Warga',
                            } }}
                        </span>
                    </div>
                </div>
                <div class="flex flex-wrap gap-3">
                    @if (auth()->user()->role === \App\Models\User::ROLE_PETUGAS)
                        <a href="{{ route('petugas.tugas.index') }}" class="rounded-xl bg-blue-950 px-4 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-list-check mr-2"></i>Tugas Saya</a>
                    @elseif (auth()->user()->role === \App\Models\User::ROLE_ADMIN)
                        <a href="{{ route('admin.dashboard') }}" class="rounded-xl bg-blue-950 px-4 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-gauge-high mr-2"></i>Dashboard Admin</a>
                    @endif
                    <form method="POST" action="{{ auth()->user()->role === \App\Models\User::ROLE_WARGA ? route('public.logout') : route('admin.logout') }}">
                        @csrf
                        <button class="rounded-xl border border-slate-300 px-4 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50"><i class="fa-solid fa-right-from-bracket mr-2"></i>Keluar</button>
                    </form>
                </div>
            </div>
        @endauth
    </section>

    <section class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8">
        <div class="grid gap-4 md:grid-cols-2">
            <a href="{{ route('public.linmas-transparency.index') }}" class="group flex items-center justify-between gap-4 rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-emerald-400 hover:bg-emerald-50/40 hover:shadow-xl active:scale-[0.99] sm:p-6">
                <div class="flex items-start gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700"><i class="fa-solid fa-chart-line transition-transform duration-300 group-hover:scale-110"></i></span>
                    <div>
                        <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Data terbuka</p>
                        <h2 class="mt-1 text-lg font-extrabold text-blue-950">Transparansi Linmas</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-600">Rekap kehadiran, jadwal kegiatan, dan evaluasi agregat per wilayah.</p>
                    </div>
                </div>
                <i class="fa-solid fa-arrow-right text-emerald-700 transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true"></i>
            </a>
            <a href="{{ route('public.keamanan.index') }}" class="group flex items-center justify-between gap-4 rounded-2xl border border-blue-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-blue-400 hover:bg-blue-50/40 hover:shadow-xl active:scale-[0.99] sm:p-6">
                <div class="flex items-start gap-4">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-blue-700"><i class="fa-solid fa-users transition-transform duration-300 group-hover:scale-110"></i></span>
                    <div>
                        <p class="text-sm font-bold uppercase tracking-widest text-blue-700">Direktori publik</p>
                        <h2 class="mt-1 text-lg font-extrabold text-blue-950">Personel Linmas Aktif</h2>
                        <p class="mt-1 text-sm leading-6 text-slate-600">Cari nama personel aktif berdasarkan kecamatan dan desa/kelurahan.</p>
                    </div>
                </div>
                <i class="fa-solid fa-arrow-right text-blue-700 transition-transform duration-300 group-hover:translate-x-1" aria-hidden="true"></i>
            </a>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div><p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Standar pelayanan</p><h2 class="mt-2 text-3xl font-extrabold text-blue-950">Pilih layanan yang Anda butuhkan</h2><p class="mt-2 max-w-2xl text-slate-600">Periksa persyaratan dan alur sebelum menyampaikan permohonan.</p></div>
            <a href="{{ route('public.reports.create') }}" class="font-bold text-blue-900 hover:text-emerald-700">Buat pengajuan <i class="fa-solid fa-arrow-right ml-1"></i></a>
        </div>
        @php
            $serviceCardStyles = [
                'trantibum' => [
                    'icon' => 'trantibum',
                    'iconBackground' => 'bg-rose-50',
                    'iconColor' => 'text-rose-700',
                    'accentBorder' => 'border-t-rose-500',
                    'hoverBorder' => 'hover:border-rose-300',
                    'hoverBackground' => 'hover:bg-rose-50/40',
                    'linkColor' => 'text-rose-700 hover:text-rose-800',
                ],
                'perda' => [
                    'icon' => 'perda',
                    'iconBackground' => 'bg-sky-50',
                    'iconColor' => 'text-sky-700',
                    'accentBorder' => 'border-t-sky-500',
                    'hoverBorder' => 'hover:border-sky-300',
                    'hoverBackground' => 'hover:bg-sky-50/40',
                    'linkColor' => 'text-sky-700 hover:text-sky-800',
                ],
                'satlinmas' => [
                    'icon' => 'satlinmas',
                    'iconBackground' => 'bg-emerald-50',
                    'iconColor' => 'text-emerald-700',
                    'accentBorder' => 'border-t-emerald-500',
                    'hoverBorder' => 'hover:border-emerald-300',
                    'hoverBackground' => 'hover:bg-emerald-50/40',
                    'linkColor' => 'text-emerald-700 hover:text-emerald-800',
                ],
                'pengamanan' => [
                    'icon' => 'pengamanan',
                    'iconBackground' => 'bg-amber-50',
                    'iconColor' => 'text-amber-700',
                    'accentBorder' => 'border-t-amber-500',
                    'hoverBorder' => 'hover:border-amber-300',
                    'hoverBackground' => 'hover:bg-amber-50/40',
                    'linkColor' => 'text-amber-700 hover:text-amber-800',
                ],
                'ppid' => [
                    'icon' => 'ppid',
                    'iconBackground' => 'bg-indigo-50',
                    'iconColor' => 'text-indigo-700',
                    'accentBorder' => 'border-t-indigo-500',
                    'hoverBorder' => 'hover:border-indigo-300',
                    'hoverBackground' => 'hover:bg-indigo-50/40',
                    'linkColor' => 'text-indigo-700 hover:text-indigo-800',
                ],
                'default' => [
                    'icon' => 'default',
                    'iconBackground' => 'bg-slate-100',
                    'iconColor' => 'text-slate-700',
                    'accentBorder' => 'border-t-slate-400',
                    'hoverBorder' => 'hover:border-slate-300',
                    'hoverBackground' => 'hover:bg-slate-50',
                    'linkColor' => 'text-blue-900 hover:text-blue-800',
                ],
            ];
        @endphp
        <div class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @forelse ($layanans as $layanan)
                @php
                    $serviceType = $layanan->submissionFormType();
                    $serviceStyle = $serviceCardStyles[$serviceType] ?? $serviceCardStyles['default'];
                @endphp
                <article data-interaction-entry class="group flex flex-col rounded-2xl border border-t-2 border-slate-200 {{ $serviceStyle['accentBorder'] }} {{ $serviceStyle['hoverBorder'] }} {{ $serviceStyle['hoverBackground'] }} bg-white p-6 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:shadow-xl">
                    <div class="flex h-12 w-12 items-center justify-center rounded-2xl {{ $serviceStyle['iconBackground'] }} {{ $serviceStyle['iconColor'] }}">
                        <svg data-service-icon="{{ $serviceStyle['icon'] }}" class="h-6 w-6 transition-transform duration-300 group-hover:scale-110" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            @switch($serviceStyle['icon'])
                                @case('trantibum')
                                    <path d="M12 3 2.8 20h18.4L12 3Z"></path>
                                    <path d="M12 9v4"></path>
                                    <circle cx="12" cy="16.5" r=".75" fill="currentColor" stroke="none"></circle>
                                    @break
                                @case('perda')
                                    <path d="M12 4v15"></path>
                                    <path d="M5 7h14"></path>
                                    <path d="m5 7-3 6h6L5 7Zm14 0-3 6h6l-3-6Z"></path>
                                    <path d="M8 21h8M10 19h4"></path>
                                    @break
                                @case('satlinmas')
                                    <path d="M12 3 20 6v5c0 5-3.4 8.3-8 10-4.6-1.7-8-5-8-10V6l8-3Z"></path>
                                    <path d="m8.5 12 2.3 2.3 4.8-5"></path>
                                    @break
                                @case('pengamanan')
                                    <rect x="3.5" y="5" width="17" height="16" rx="2"></rect>
                                    <path d="M7.5 3v4M16.5 3v4M3.5 9h17"></path>
                                    <circle cx="12" cy="15" r="3"></circle>
                                    <path d="M12 13.5v1.7l1.2.8"></path>
                                    @break
                                @case('ppid')
                                    <path d="M12 6.5c-2-1.7-4.8-2.2-8-1.5v14c3.2-.7 6-.2 8 1.5 2-1.7 4.8-2.2 8-1.5V5c-3.2-.7-6-.2-8 1.5Z"></path>
                                    <path d="M12 7v13M7 9h2M7 12h2M15 9h2M15 12h2"></path>
                                    @break
                                @default
                                    <path d="M6 3.5h8l4 4V20a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4.5a1 1 0 0 1 1-1Z"></path>
                                    <path d="M14 3.5V8h4M8 12h8M8 16h8"></path>
                            @endswitch
                        </svg>
                    </div>
                    <h3 class="mt-5 text-lg font-extrabold text-slate-900">{{ $layanan->nama_layanan }}</h3>
                    <p class="mt-2 flex-1 text-sm leading-6 text-slate-600">{{ \Illuminate\Support\Str::limit($layanan->deskripsi, 135) }}</p>
                    <div class="mt-5 flex flex-wrap gap-2 text-xs font-semibold">
                        <span class="rounded-full bg-slate-100 px-3 py-1.5 text-slate-700"><i class="fa-regular fa-clock mr-1"></i>{{ $layanan->waktu_proses }}</span>
                        <span class="rounded-full bg-emerald-50 px-3 py-1.5 text-emerald-800"><i class="fa-solid fa-wallet mr-1"></i>{{ $layanan->biaya_layanan }}</span>
                    </div>
                    <a href="{{ route('public.services.show', $layanan) }}" class="mt-6 border-t border-slate-100 pt-4 text-sm font-bold transition-transform duration-300 active:scale-[0.99] {{ $serviceStyle['linkColor'] }}">Lihat standar pelayanan <i class="fa-solid fa-arrow-right ml-1 transition-transform duration-300 group-hover:translate-x-1"></i></a>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-slate-300 p-8 text-slate-500 md:col-span-2 lg:col-span-3">Belum ada layanan yang tersedia.</div>
            @endforelse
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Info keamanan terkini</p>
                <h2 class="mt-2 text-2xl font-extrabold text-blue-950 sm:text-3xl">Kabar dari wilayah</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Informasi keamanan dan kegiatan yang telah dipublikasikan untuk masyarakat.</p>
            </div>
            <div class="flex flex-wrap gap-4">
                <a href="{{ route('public.keamanan.index') }}" class="w-fit font-bold text-blue-900 hover:text-emerald-700">Lihat semua di Keamanan &amp; Linmas <i class="fa-solid fa-arrow-right ml-1"></i></a>
                <a href="{{ route('public.keamanan.news.create') }}" class="w-fit font-bold text-emerald-800 hover:text-emerald-700">Kirim berita keamanan <i class="fa-solid fa-arrow-right ml-1"></i></a>
            </div>
        </div>
        <div class="mt-6 grid gap-4 md:grid-cols-3">
            @forelse ($beritaTerkini as $berita)
                <a href="{{ route('public.keamanan.news.show', $berita) }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition-all duration-300 ease-out hover:-translate-y-1.5 hover:border-emerald-300 hover:bg-emerald-50/40 hover:shadow-xl active:scale-[0.99]">
                    <div class="flex items-center justify-between gap-3">
                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800">{{ $berita->kategori }}</span>
                        <time class="text-xs text-slate-500">{{ $berita->created_at->format('d/m/Y') }}</time>
                    </div>
                    <h3 class="mt-4 text-lg font-extrabold text-blue-950">{{ $berita->judul }}</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ \Illuminate\Support\Str::limit($berita->isi_berita, 125) }}</p>
                    <p class="mt-4 text-xs font-semibold text-slate-500">
                        @if ($berita->wilayahLinmas)
                            {{ $berita->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $berita->wilayahLinmas->nama }} ·
                        @endif
                        {{ $berita->kecamatan->nama }}
                    </p>
                    @if ($berita->publicSubmitterLabel())
                        <p class="mt-2 text-xs font-semibold text-slate-500">Dikirim oleh {{ $berita->publicSubmitterLabel() }}</p>
                    @endif
                </a>
            @empty
                <p class="rounded-2xl border border-dashed border-slate-300 p-6 text-sm text-slate-500 md:col-span-3">Belum ada info keamanan yang dipublikasikan.</p>
            @endforelse
        </div>
    </section>

    <section class="bg-white">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-14 sm:px-6 md:grid-cols-[.8fr_1.2fr] md:items-center lg:px-8">
            <div><p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Cara mengajukan</p><h2 class="mt-2 text-3xl font-extrabold text-blue-950">Proses yang jelas di setiap langkah</h2><p class="mt-3 leading-7 text-slate-600">Setiap pengajuan tercatat dan dapat dipantau dengan nomor tiket yang Anda terima.</p></div>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach ([['01', 'Isi formulir', 'Lengkapi identitas dan uraian pengajuan.'], ['02', 'Simpan tiket', 'Catat nomor tiket untuk memantau proses.'], ['03', 'Pantau hasil', 'Lihat pembaruan status dan hasil akhir.']] as [$number, $title, $description])
                    <div class="rounded-2xl border border-slate-200 p-5"><span class="text-sm font-extrabold text-emerald-700">{{ $number }}</span><h3 class="mt-3 font-extrabold text-blue-950">{{ $title }}</h3><p class="mt-2 text-sm leading-6 text-slate-600">{{ $description }}</p></div>
                @endforeach
            </div>
        </div>
    </section>
@endsection
