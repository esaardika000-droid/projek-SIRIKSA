@extends('layouts.app')

@section('title', 'Transparansi Linmas')

@section('content')
    <section class="bg-blue-950 text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="text-sm font-bold uppercase tracking-widest text-emerald-300">Data publik Linmas</p>
            <div class="mt-3 flex flex-col justify-between gap-5 md:flex-row md:items-end">
                <div>
                    <h1 class="text-3xl font-extrabold sm:text-4xl">Transparansi Linmas</h1>
                    <p class="mt-3 max-w-3xl leading-7 text-blue-100">Lihat rekap kehadiran, kegiatan terjadwal, serta ringkasan penanganan laporan secara terbuka. Halaman ini hanya menampilkan data agregat dan informasi jadwal umum.</p>
                </div>
                <a href="{{ route('public.keamanan.index') }}" class="w-fit rounded-xl bg-emerald-400 px-5 py-3 font-bold text-blue-950 hover:bg-emerald-300">
                    <i class="fa-solid fa-users mr-2"></i>Direktori Personel
                </a>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 pt-8 sm:px-6 lg:px-8" aria-labelledby="satpol-pp-summary-heading">
        <div class="rounded-2xl border border-sky-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="max-w-3xl">
                <p class="text-sm font-bold uppercase tracking-widest text-sky-700">Akuntabilitas pelayanan publik</p>
                <h2 id="satpol-pp-summary-heading" class="mt-1 text-xl font-extrabold text-blue-950">Ringkasan kinerja petugas Satpol PP</h2>
                <p class="mt-1 text-sm leading-6 text-slate-600">Data agregat tanpa identitas petugas. Kepatuhan dihitung dari pemantauan yang selesai pada bulan {{ $satpolPpSummary['periode_mulai']->translatedFormat('F Y') }}.</p>
            </div>
            <div class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-xl border border-emerald-100 bg-emerald-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-emerald-800">Petugas siaga</p>
                    <p class="mt-2 text-2xl font-extrabold text-emerald-950">{{ number_format($satpolPpSummary['siaga'], 0, ',', '.') }}</p>
                </article>
                <article class="rounded-xl border border-sky-100 bg-sky-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-sky-800">Sedang bertugas</p>
                    <p class="mt-2 text-2xl font-extrabold text-sky-950">{{ number_format($satpolPpSummary['bertugas'], 0, ',', '.') }}</p>
                </article>
                <article class="rounded-xl border border-indigo-100 bg-indigo-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-indigo-800">Rata-rata realisasi / standar</p>
                    <p class="mt-2 text-lg font-extrabold text-indigo-950">
                        @if ($satpolPpSummary['rata_rata_realisasi_menit'] !== null)
                            {{ number_format($satpolPpSummary['rata_rata_realisasi_menit'], 1, ',', '.') }} / {{ number_format($satpolPpSummary['rata_rata_standar_menit'], 1, ',', '.') }} menit
                        @else
                            Belum ada data
                        @endif
                    </p>
                </article>
                <article class="rounded-xl border border-amber-100 bg-amber-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-amber-800">Kepatuhan standar</p>
                    <p class="mt-2 text-2xl font-extrabold text-amber-950">
                        {{ $satpolPpSummary['tingkat_kepatuhan'] === null ? 'Belum ada data' : number_format($satpolPpSummary['tingkat_kepatuhan'], 1, ',', '.').'%' }}
                    </p>
                    @if ($satpolPpSummary['total_pemantauan_selesai'] > 0)
                        <p class="mt-1 text-xs text-amber-800">{{ number_format($satpolPpSummary['total_pemantauan_selesai'], 0, ',', '.') }} pemantauan selesai</p>
                    @endif
                </article>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <form method="GET" action="{{ route('public.linmas-transparency.index') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Filter data</p>
                    <h2 class="mt-1 text-xl font-extrabold text-blue-950">Pilih wilayah dan periode</h2>
                </div>
                <p class="text-sm text-slate-500">Periode data: {{ $periodStart->translatedFormat('d M Y') }} – {{ $periodEnd->translatedFormat('d M Y') }}</p>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-6">
                <div data-searchable-control>
                    <label for="kecamatan_id" class="mb-2 block text-sm font-bold">Kecamatan</label>
                    <input type="search" name="kecamatan_search" data-select-search aria-label="Cari kecamatan" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    <select id="kecamatan_id" name="kecamatan_id" data-kecamatan-select data-searchable-select class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Semua kecamatan</option>
                        @foreach ($kecamatans as $kecamatan)
                            <option value="{{ $kecamatan->id }}" @selected((string) ($filters['kecamatan_id'] ?? '') === (string) $kecamatan->id)>{{ $kecamatan->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div data-searchable-control>
                    <label for="wilayah_linmas_id" class="mb-2 block text-sm font-bold">Desa/Kelurahan</label>
                    <input type="search" name="wilayah_search" data-select-search aria-label="Cari desa atau kelurahan" placeholder="Cari desa/kelurahan..." @disabled(empty($filters['kecamatan_id'])) class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                    <select id="wilayah_linmas_id" name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ $filters['wilayah_linmas_id'] ?? '' }}" @disabled(empty($filters['kecamatan_id'])) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Semua desa/kelurahan</option>
                        @foreach ($wilayahOptions as $wilayah)
                            <option value="{{ $wilayah->id }}" @selected((string) ($filters['wilayah_linmas_id'] ?? '') === (string) $wilayah->id)>{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}</option>
                        @endforeach
                    </select>
                    <p data-area-error role="status" class="mt-2 text-xs text-rose-700"></p>
                </div>
                <div>
                    <label for="bulan" class="mb-2 block text-sm font-bold">Pilih bulan</label>
                    <input id="bulan" type="month" name="bulan" value="{{ $filters['bulan'] }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
                <div>
                    <label for="dari" class="mb-2 block text-sm font-bold">Dari tanggal</label>
                    <input id="dari" type="date" name="dari" value="{{ $filters['bulan'] ? '' : $filters['dari'] }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
                <div>
                    <label for="sampai" class="mb-2 block text-sm font-bold">Sampai tanggal</label>
                    <input id="sampai" type="date" name="sampai" value="{{ $filters['bulan'] ? '' : $filters['sampai'] }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
                <div>
                    <label for="status_kesiapsiagaan" class="mb-2 block text-sm font-bold">Status kesiapsiagaan</label>
                    <select id="status_kesiapsiagaan" name="status_kesiapsiagaan" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Semua status</option>
                        <option value="siaga" @selected(($filters['status_kesiapsiagaan'] ?? '') === 'siaga')>Hijau — Siaga/Aktif</option>
                        <option value="perlu_perhatian" @selected(($filters['status_kesiapsiagaan'] ?? '') === 'perlu_perhatian')>Kuning — Perlu Perhatian</option>
                        <option value="belum_terdata" @selected(($filters['status_kesiapsiagaan'] ?? '') === 'belum_terdata')>Merah — Belum Terdata</option>
                    </select>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-3">
                <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-filter mr-2"></i>Terapkan Filter</button>
                <a href="{{ route('public.linmas-transparency.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        </form>

        <div class="mt-8">
            @include('shared.linmas-attendance-map', ['attendanceMap' => $attendanceMap])
        </div>

        <section id="status-kesiapsiagaan" class="mt-8 scroll-mt-6" aria-labelledby="status-kesiapsiagaan-heading">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Kondisi wilayah</p>
                    <h2 id="status-kesiapsiagaan-heading" class="mt-1 text-xl font-extrabold text-blue-950">Status Kesiapsiagaan &amp; Keaktifan Wilayah</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Jadwal untuk minggu {{ $readinessWeekStart->translatedFormat('d M') }}–{{ $readinessWeekEnd->translatedFormat('d M Y') }}.
                        Hijau: ada personel aktif dan jadwal; kuning: ada personel aktif tanpa jadwal; merah: belum ada personel aktif.
                    </p>
                </div>
            </div>

            @if ($readinessAreas->isNotEmpty())
                <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($readinessAreas as $area)
                        @php
                            $readinessStyle = match ($area['status']) {
                                'siaga' => ['label' => 'Hijau · Siaga/Aktif', 'classes' => 'border-emerald-200 bg-emerald-50 text-emerald-800'],
                                'perlu_perhatian' => ['label' => 'Kuning · Perlu Perhatian', 'classes' => 'border-amber-200 bg-amber-50 text-amber-800'],
                                default => ['label' => 'Merah · Belum Terdata', 'classes' => 'border-rose-200 bg-rose-50 text-rose-800'],
                            };
                        @endphp
                        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 class="font-extrabold text-blue-950">{{ $area['jenis'] === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $area['wilayah'] }}</h3>
                                    <p class="mt-1 text-sm text-slate-600">{{ $area['kecamatan'] }}</p>
                                </div>
                                <span class="inline-flex rounded-full border px-3 py-1 text-xs font-bold {{ $readinessStyle['classes'] }}">{{ $readinessStyle['label'] }}</span>
                            </div>
                            <dl class="mt-4 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-sm">
                                <div>
                                    <dt class="text-slate-500">Personel aktif</dt>
                                    <dd class="mt-1 font-extrabold text-slate-900">{{ number_format($area['personel_aktif'], 0, ',', '.') }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-500">Jadwal minggu ini</dt>
                                    <dd class="mt-1 font-extrabold text-slate-900">{{ number_format($area['jadwal_minggu_ini'], 0, ',', '.') }}</dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Tidak ada wilayah yang cocok dengan filter kesiapsiagaan ini.</p>
            @endif
        </section>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([
                ['Absensi QR', $stats['absensi_qr'], 'fa-qrcode', 'text-sky-700', 'bg-sky-50'],
                ['Kegiatan Linmas', $stats['kegiatan'], 'fa-calendar-check', 'text-emerald-700', 'bg-emerald-50'],
                ['Laporan selesai', $stats['laporan_selesai'], 'fa-circle-check', 'text-blue-700', 'bg-blue-50'],
                ['Terbuka lewat SLA 24 jam', $stats['melewati_sla'], 'fa-clock', 'text-amber-700', 'bg-amber-50'],
            ] as [$label, $count, $icon, $color, $background])
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center gap-4">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl {{ $background }} {{ $color }}"><i class="fa-solid {{ $icon }}"></i></span>
                        <div>
                            <p class="text-2xl font-extrabold text-slate-900">{{ number_format($count, 0, ',', '.') }}</p>
                            <p class="text-sm text-slate-600">{{ $label }}</p>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="absensi-qr-heading">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-sky-700">Rekap kehadiran</p>
                    <h2 id="absensi-qr-heading" class="mt-1 text-xl font-extrabold text-blue-950">Rekap Absensi QR dan kegiatan Linmas</h2>
                </div>
                <p class="text-sm text-slate-500">Rekap QR tidak memuat nama, kontak, foto, atau catatan personel.</p>
            </div>

            <div class="mt-5 grid gap-6 xl:grid-cols-2">
                <div>
                    <h3 class="font-bold text-slate-800">Absensi QR per wilayah</h3>
                    @if ($absensiSummaries->isNotEmpty())
                        <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full min-w-[560px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr><th class="px-4 py-3">Wilayah</th><th class="px-4 py-3">Masuk</th><th class="px-4 py-3">Pulang</th><th class="px-4 py-3">Patroli</th><th class="px-4 py-3">Total</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($absensiSummaries as $summary)
                                        <tr>
                                            <td class="px-4 py-3"><span class="font-semibold text-slate-800">{{ $summary['wilayah'] }}</span><span class="block text-xs text-slate-500">{{ $summary['kecamatan'] }}</span></td>
                                            <td class="px-4 py-3">{{ number_format($summary['masuk'], 0, ',', '.') }}</td>
                                            <td class="px-4 py-3">{{ number_format($summary['pulang'], 0, ',', '.') }}</td>
                                            <td class="px-4 py-3">{{ number_format($summary['patroli'], 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 font-bold">{{ number_format($summary['total'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="mt-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Belum ada catatan absensi QR pada periode dan wilayah ini.</p>
                    @endif
                </div>
                <div>
                    <h3 class="font-bold text-slate-800">Kehadiran penugasan kegiatan</h3>
                    @if ($activityAttendanceSummaries->isNotEmpty())
                        <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full min-w-[500px] text-left text-sm">
                                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                    <tr><th class="px-4 py-3">Wilayah</th><th class="px-4 py-3">Hadir / ditugaskan</th><th class="px-4 py-3">Kehadiran</th></tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($activityAttendanceSummaries as $summary)
                                        <tr>
                                            <td class="px-4 py-3"><span class="font-semibold text-slate-800">{{ $summary['wilayah'] }}</span><span class="block text-xs text-slate-500">{{ $summary['kecamatan'] }}</span></td>
                                            <td class="px-4 py-3">{{ number_format($summary['hadir'], 0, ',', '.') }} / {{ number_format($summary['ditugaskan'], 0, ',', '.') }}</td>
                                            <td class="px-4 py-3 font-semibold">{{ $summary['persentase'] === null ? '—' : number_format($summary['persentase'], 1, ',', '.').'%' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="mt-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Belum ada penugasan kegiatan Linmas pada periode dan wilayah ini.</p>
                    @endif
                </div>
            </div>
        </section>

        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="jadwal-publik-heading">
            <div>
                <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Agenda wilayah</p>
                <h2 id="jadwal-publik-heading" class="mt-1 text-xl font-extrabold text-blue-950">Jadwal kegiatan</h2>
                <p class="mt-1 text-sm text-slate-500">Permohonan pengamanan hanya ditampilkan setelah diproses atau selesai.</p>
            </div>
            @if ($events->isNotEmpty())
                <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-3">Kegiatan</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Wilayah</th><th class="px-4 py-3">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($events as $event)
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $event['title'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $event['type'] }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $event['start_at']->translatedFormat('d M Y, H:i') }}–{{ $event['end_at']->translatedFormat('H:i') }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $event['wilayah'] }}<span class="block text-xs text-slate-500">{{ $event['kecamatan'] }}</span></td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-800">{{ $event['status'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Belum ada jadwal yang dapat ditampilkan pada periode dan wilayah ini.</p>
            @endif
        </section>

        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="evaluasi-publik-heading">
            <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-blue-700">Ringkasan kinerja</p>
                    <h2 id="evaluasi-publik-heading" class="mt-1 text-xl font-extrabold text-blue-950">Ringkasan Evaluasi agregat per wilayah</h2>
                </div>
                <p class="text-sm text-slate-500">Laporan terbuka lewat SLA dihitung untuk kondisi saat ini.</p>
            </div>
            @if ($areaSummaries->isNotEmpty())
                <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-3">Kecamatan</th><th class="px-4 py-3">Desa/Kelurahan</th><th class="px-4 py-3">Laporan masuk</th><th class="px-4 py-3">Selesai</th><th class="px-4 py-3">Rata-rata penanganan</th><th class="px-4 py-3">Terbuka &gt;24 jam</th><th class="px-4 py-3">Kehadiran kegiatan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($areaSummaries as $summary)
                                <tr>
                                    <td class="px-4 py-3 text-slate-600">{{ $summary['kecamatan'] }}</td>
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $summary['wilayah'] }}</td>
                                    <td class="px-4 py-3">{{ number_format($summary['laporan_masuk'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">{{ number_format($summary['laporan_selesai'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">{{ $summary['rata_rata_durasi'] }}</td>
                                    <td class="px-4 py-3">{{ number_format($summary['melewati_sla'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">{{ $summary['persentase_kehadiran'] === null ? '—' : number_format($summary['persentase_kehadiran'], 1, ',', '.').'%' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <h3 class="mt-6 font-bold text-slate-800">Rekapitulasi per kecamatan</h3>
                <div class="mt-3 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full min-w-[800px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr><th class="px-4 py-3">Kecamatan</th><th class="px-4 py-3">Laporan masuk</th><th class="px-4 py-3">Selesai</th><th class="px-4 py-3">Rata-rata penanganan</th><th class="px-4 py-3">Terbuka &gt;24 jam</th><th class="px-4 py-3">Kehadiran kegiatan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($districtSummaries as $summary)
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $summary['kecamatan'] }}</td>
                                    <td class="px-4 py-3">{{ number_format($summary['laporan_masuk'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">{{ number_format($summary['laporan_selesai'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">{{ $summary['rata_rata_durasi'] }}</td>
                                    <td class="px-4 py-3">{{ number_format($summary['melewati_sla'], 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">{{ $summary['persentase_kehadiran'] === null ? '—' : number_format($summary['persentase_kehadiran'], 1, ',', '.').'%' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">Belum ada data agregat pada periode dan wilayah ini.</p>
            @endif
        </section>
    </section>
    @include('shared.linmas-area-select')
@endsection

@push('scripts')
    <script>
        const monthFilter = document.getElementById('bulan');
        const dateFilters = [document.getElementById('dari'), document.getElementById('sampai')];

        monthFilter?.addEventListener('change', () => {
            if (monthFilter.value) {
                dateFilters.forEach((dateFilter) => {
                    dateFilter.value = '';
                });
            }
        });

        dateFilters.forEach((dateFilter) => {
            dateFilter?.addEventListener('change', () => {
                if (dateFilter.value && monthFilter) {
                    monthFilter.value = '';
                }
            });
        });
    </script>
@endpush
