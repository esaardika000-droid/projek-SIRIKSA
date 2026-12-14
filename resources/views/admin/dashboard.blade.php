@extends('layouts.admin')

@section('title', 'Ringkasan')

@section('content')
    <section class="mb-7 rounded-3xl border border-sky-100 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="satpol-pp-admin-dashboard-heading">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-sm font-bold uppercase tracking-widest text-sky-700">Akuntabilitas pelayanan publik</p>
                <h1 id="satpol-pp-admin-dashboard-heading" class="mt-1 text-2xl font-extrabold text-blue-950 sm:text-3xl">Pemantauan Petugas Satpol PP</h1>
                <p class="mt-2 text-sm text-slate-600">Ringkasan kepatuhan standar pelayanan bulan {{ $satpolPpSummary['periode_mulai']->translatedFormat('F Y') }}.</p>
            </div>
            @can('manage-users')
                <a href="{{ route('admin.pemantauan-satpol-pp.index') }}" class="w-fit rounded-xl bg-blue-950 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-900">Kelola pemantauan</a>
            @endcan
        </div>

        <div class="mt-5">
            @include('shared.satpol-pp-summary-cards', ['stats' => $satpolPpSummary])
        </div>

        @can('manage-users')
            <div class="mt-7">
                <div class="flex items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-extrabold text-blue-950">Tugas Satpol PP terbaru</h2>
                        <p class="mt-1 text-sm text-slate-500">Nama dan regu untuk kebutuhan pemantauan internal.</p>
                    </div>
                    <a href="{{ route('admin.pemantauan-satpol-pp.index') }}" class="shrink-0 text-sm font-bold text-blue-900 hover:text-emerald-700">Lihat semua</a>
                </div>
                <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Nama Petugas</th>
                                <th class="px-4 py-3">Regu / Bidang</th>
                                <th class="px-4 py-3">Status Lapangan</th>
                                <th class="px-4 py-3">Tugas</th>
                                <th class="px-4 py-3">Standar / Realisasi</th>
                                <th class="px-4 py-3">Kepatuhan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($satpolPpRows as $pemantauan)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-blue-950">{{ $pemantauan->petugasSatpolPp->nama }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $pemantauan->petugasSatpolPp->regu_bidang }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ ucfirst(str_replace('_', ' ', $pemantauan->petugasSatpolPp->status_tugas)) }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $pemantauan->jenis_layanan_tugas }}</td>
                                    <td class="px-4 py-3 whitespace-nowrap text-slate-700">{{ number_format($pemantauan->standar_waktu_menit, 0, ',', '.') }} / {{ $pemantauan->realisasi_waktu_menit === null ? '—' : number_format($pemantauan->realisasi_waktu_menit, 0, ',', '.') }} menit</td>
                                    <td class="px-4 py-3">
                                        @if ($pemantauan->status_kepatuhan === 'sesuai')
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">Sesuai Standar</span>
                                        @elseif ($pemantauan->status_kepatuhan === 'tidak_sesuai')
                                            <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-800">Perlu Evaluasi</span>
                                        @else
                                            <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">Sedang Berjalan</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada log pemantauan bulan ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endcan
    </section>
    @can('manage-users')
        @if ($hasActiveDemoCredentials)
            <section role="alert" class="mb-6 flex items-start gap-3 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-amber-950">
                <i class="fa-solid fa-triangle-exclamation mt-1 text-amber-700"></i>
                <div>
                    <h2 class="font-extrabold">Kredensial akun demo masih aktif</h2>
                    <p class="mt-1 text-sm leading-6">Ganti kata sandi akun demo sebelum aplikasi digunakan di lingkungan bersama atau produksi. Kata sandi tidak ditampilkan pada halaman ini.</p>
                    <a href="{{ route('admin.users.index') }}" class="mt-2 inline-flex text-sm font-bold underline">Kelola akun</a>
                </div>
            </section>
        @endif
    @endcan
    <div class="mb-6 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div><p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Ikhtisar layanan</p><h2 class="mt-1 text-3xl font-extrabold text-blue-950">Selamat bertugas</h2><p class="mt-2 text-sm text-slate-600">Pantau laporan dan standar pelayanan dalam satu tempat.</p></div>
        <a href="{{ route('admin.laporan.reports') }}" class="w-fit rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50"><i class="fa-solid fa-print mr-2"></i>Cetak rekap</a>
    </div>
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-6">
        @foreach ([['Total laporan', $stats['total'], 'fa-inbox', 'bg-blue-50 text-blue-800'], ['Menunggu', $stats['menunggu'], 'fa-hourglass-half', 'bg-amber-50 text-amber-700'], ['Diproses', $stats['diproses'], 'fa-arrows-rotate', 'bg-indigo-50 text-indigo-700'], ['Selesai', $stats['selesai'], 'fa-circle-check', 'bg-emerald-50 text-emerald-700'], ['Melewati SLA', $stats['melewati_sla'], 'fa-triangle-exclamation', 'bg-rose-50 text-rose-700'], ['Layanan aktif', $stats['layanan'], 'fa-list-check', 'bg-slate-100 text-slate-700']] as [$label, $count, $icon, $style])
            <article class="rounded-2xl bg-white p-4 shadow-sm sm:p-5"><span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $style }}"><i class="fa-solid {{ $icon }}"></i></span><p class="mt-4 text-2xl font-extrabold text-slate-900">{{ number_format($count) }}</p><p class="mt-1 text-xs font-medium text-slate-500 sm:text-sm">{{ $label }}</p></article>
        @endforeach
    </div>
    <div class="mt-7 grid gap-6 xl:grid-cols-[1fr_300px]">
        <section class="overflow-hidden rounded-2xl bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div><h2 class="font-extrabold text-blue-950">Laporan yang perlu ditindaklanjuti</h2><p class="mt-1 text-xs text-slate-500">Lima laporan terbaru yang belum selesai.</p></div>
                <a href="{{ route('admin.laporan.index') }}" class="text-sm font-bold text-blue-900 hover:text-emerald-700">Lihat semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[620px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-5 py-3">Nomor / Pelapor</th><th class="px-5 py-3">Layanan</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($terbaru as $laporan)
                            <tr>
                                <td class="px-5 py-4"><p class="font-mono font-bold text-blue-950">{{ $laporan->nomor_tiket }}</p><p class="mt-1 text-xs text-slate-500">{{ $laporan->nama_pelapor }}</p></td>
                                <td class="px-5 py-4 text-slate-600">{{ $laporan->layanan->nama_layanan }}</td>
                                <td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $laporan->status === 'menunggu' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">{{ $laporan->status === 'menunggu' ? 'Menunggu' : 'Diproses' }}</span></td>
                                <td class="px-5 py-4 text-right"><a href="{{ route('admin.laporan.show', $laporan) }}" class="font-bold text-blue-900">Tinjau <i class="fa-solid fa-arrow-right ml-1"></i></a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Tidak ada laporan yang menunggu tindak lanjut.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-extrabold text-blue-950">Rekap status</h2>
            <div class="mt-5 space-y-5">
                @foreach ([['Menunggu verifikasi', $stats['menunggu'], 'bg-amber-400'], ['Sedang diproses', $stats['diproses'], 'bg-blue-600'], ['Selesai', $stats['selesai'], 'bg-emerald-500'], ['Ditolak', $stats['ditolak'], 'bg-rose-500']] as [$label, $count, $color])
                    @php $width = $stats['total'] ? ($count / $stats['total']) * 100 : 0; @endphp
                    <div><div class="mb-2 flex justify-between text-sm"><span class="text-slate-600">{{ $label }}</span><span class="font-bold">{{ $count }}</span></div><div class="h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full {{ $color }}" style="width: {{ $width }}%"></div></div></div>
                @endforeach
            </div>
            <a href="{{ route('admin.laporan.index') }}" class="mt-7 block rounded-xl border border-slate-200 px-4 py-3 text-center text-sm font-bold text-slate-700 hover:bg-slate-50">Kelola laporan</a>
        </section>
    </div>
@endsection
