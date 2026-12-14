@extends('layouts.admin')

@section('title', 'Evaluasi Kinerja Linmas')

@section('content')
    <div class="mb-6">
        <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Keamanan &amp; Linmas</p>
        <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Evaluasi Kinerja Linmas</h1>
        <p class="mt-2 text-sm text-slate-600">
            Periode {{ $periodStart->format('d/m/Y') }}–{{ $periodEnd->format('d/m/Y') }} WIB
        </p>
    </div>

    <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <form id="evaluation-filter-form" method="GET" action="{{ route('admin.evaluasi-linmas.index') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div data-searchable-control>
                <label for="kecamatan_id" class="mb-1.5 block text-xs font-bold text-slate-600">Kecamatan</label>
                <input type="search" name="kecamatan_search" value="{{ request('kecamatan_search') }}" data-select-search aria-label="Cari kecamatan" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select id="kecamatan_id" name="kecamatan_id" data-kecamatan-select data-searchable-select class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected(($filters['kecamatan_id'] ?? null) == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div data-searchable-control>
                <label for="wilayah_linmas_id" class="mb-1.5 block text-xs font-bold text-slate-600">Desa/Kelurahan</label>
                <input type="search" name="wilayah_search" value="{{ request('wilayah_search') }}" data-select-search aria-label="Cari desa atau kelurahan" placeholder="Cari desa/kelurahan..." @disabled(! ($filters['kecamatan_id'] ?? null)) class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select id="wilayah_linmas_id" name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ $filters['wilayah_linmas_id'] ?? '' }}" @disabled(! ($filters['kecamatan_id'] ?? null)) class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua wilayah</option>
                    @foreach ($wilayahOptions as $wilayah)
                        <option value="{{ $wilayah->id }}" @selected(($filters['wilayah_linmas_id'] ?? null) == $wilayah->id)>{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}</option>
                    @endforeach
                </select>
                <p data-area-error role="status" class="mt-1 text-xs text-rose-700"></p>
            </div>
            <div>
                <label for="personel-nama" class="mb-1.5 block text-xs font-bold text-slate-600">Nama personel</label>
                <input id="personel-nama" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama Linmas..." class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
                <p class="mt-1 text-xs text-slate-500">Pencarian nama hanya menyaring tabel kinerja personel.</p>
            </div>
            <div data-period-control="month">
                <label for="bulan" class="mb-1.5 block text-xs font-bold text-slate-600">Bulan</label>
                <input id="bulan" name="bulan" type="month" value="{{ $selectedMonth }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3" data-period-control="range">
                <div>
                    <label for="dari" class="mb-1.5 block text-xs font-bold text-slate-600">Dari tanggal</label>
                    <input id="dari" name="dari" type="date" value="{{ $filters['dari'] ?? '' }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label for="sampai" class="mb-1.5 block text-xs font-bold text-slate-600">Sampai tanggal</label>
                    <input id="sampai" name="sampai" type="date" value="{{ $filters['sampai'] ?? '' }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                </div>
            </div>
            <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-4">
                <button class="rounded-lg bg-blue-950 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-filter mr-2"></i>Terapkan filter</button>
                <a href="{{ route('admin.evaluasi-linmas.index') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a>
                <p class="ml-auto hidden text-xs text-slate-500 sm:block">Pilih bulan atau rentang tanggal.</p>
            </div>
        </form>
    </section>

    <div class="mt-6 grid grid-cols-2 gap-3 xl:grid-cols-5">
        @foreach ([
            ['Kegiatan terjadwal', $stats['kegiatan'], 'fa-calendar-check', 'bg-blue-50 text-blue-800'],
            ['Kehadiran Linmas', $stats['persentase_kehadiran'] === null ? '—' : number_format($stats['persentase_kehadiran'], 1).'%', 'fa-user-check', 'bg-emerald-50 text-emerald-700'],
            ['Laporan masuk', $stats['laporan_masuk'], 'fa-inbox', 'bg-amber-50 text-amber-700'],
            ['Laporan selesai', $stats['laporan_selesai'], 'fa-circle-check', 'bg-indigo-50 text-indigo-700'],
            ['Rata-rata penanganan', $stats['rata_rata_durasi'], 'fa-stopwatch', 'bg-slate-100 text-slate-700'],
        ] as [$label, $value, $icon, $style])
            <article class="rounded-2xl bg-white p-4 shadow-sm sm:p-5">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $style }}"><i class="fa-solid {{ $icon }}"></i></span>
                <p class="mt-4 text-xl font-extrabold text-slate-900 sm:text-2xl">{{ $value }}</p>
                <p class="mt-1 text-xs font-medium text-slate-500 sm:text-sm">{{ $label }}</p>
                @if ($label === 'Kehadiran Linmas')
                    <p class="mt-1 text-xs text-slate-500">{{ $stats['kehadiran'] }} dari {{ $stats['penugasan'] }} penugasan</p>
                @endif
            </article>
        @endforeach
    </div>

    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-4">
            <h2 class="text-lg font-extrabold text-blue-950">Kinerja per personel</h2>
            <p class="mt-1 text-sm text-slate-500">Jumlah kegiatan adalah kegiatan terjadwal yang dihadiri; persentase memakai seluruh penugasan sebagai penyebut.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Personel</th><th class="px-4 py-3">Kecamatan</th><th class="px-4 py-3">Desa/Kelurahan</th><th class="px-4 py-3">Kegiatan diikuti</th><th class="px-4 py-3">Kehadiran</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($personels as $personel)
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-semibold text-blue-950">{{ $personel->nama }}</p>
                                <p class="text-xs text-slate-500">{{ $personel->jabatan_peran }} · {{ $personel->status }}</p>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $personel->wilayahLinmas->kecamatan->nama }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $personel->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $personel->wilayahLinmas->nama }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-700">{{ $personel->kegiatan_dihadiri_count }} / {{ $personel->kegiatan_ditugaskan_count }}</td>
                            <td class="px-4 py-3">
                                @if ($personel->persentase_kehadiran === null)
                                    <span class="text-slate-400">Belum ada penugasan</span>
                                @else
                                    <div class="flex items-center gap-3">
                                        <span class="w-12 font-bold text-blue-950">{{ number_format($personel->persentase_kehadiran, 1) }}%</span>
                                        <div class="h-2 w-24 overflow-hidden rounded-full bg-slate-100">
                                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ min(100, $personel->persentase_kehadiran) }}%"></div>
                                        </div>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-10 text-center text-slate-500">Tidak ada personel pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 border-t border-slate-100 pt-4">{{ $personels->links() }}</div>
    </section>

    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-4">
            <h2 class="text-lg font-extrabold text-blue-950">Rekapitulasi per kecamatan</h2>
            <p class="mt-1 text-sm text-slate-500">Kehadiran adalah jumlah absensi QR kegiatan dibanding seluruh penugasan di wilayah tersebut.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Kecamatan</th><th class="px-4 py-3">Laporan masuk</th><th class="px-4 py-3">Laporan selesai</th><th class="px-4 py-3">Rata-rata penanganan</th><th class="px-4 py-3">Kehadiran Linmas</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($districtSummaries as $summary)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-blue-950">{{ $summary['kecamatan']->nama }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $summary['laporan_masuk'] }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $summary['laporan_selesai'] }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $summary['rata_rata_durasi'] }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $summary['persentase_kehadiran'] === null ? '—' : number_format($summary['persentase_kehadiran'], 1).'%' }}
                                @if ($summary['personel_ditugaskan'] > 0)<span class="block text-xs text-slate-500">{{ $summary['personel_hadir'] }} / {{ $summary['personel_ditugaskan'] }} penugasan</span>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Tidak ada kecamatan pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-4">
            <h2 class="text-lg font-extrabold text-blue-950">Rekapitulasi per desa/kelurahan</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Desa/Kelurahan</th><th class="px-4 py-3">Kecamatan</th><th class="px-4 py-3">Laporan masuk</th><th class="px-4 py-3">Laporan selesai</th><th class="px-4 py-3">Rata-rata penanganan</th><th class="px-4 py-3">Kehadiran Linmas</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($areaSummaries as $summary)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-blue-950">{{ $summary['wilayah']->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $summary['wilayah']->nama }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $summary['wilayah']->kecamatan->nama }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $summary['laporan_masuk'] }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $summary['laporan_selesai'] }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $summary['rata_rata_durasi'] }}</td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $summary['persentase_kehadiran'] === null ? '—' : number_format($summary['persentase_kehadiran'], 1).'%' }}
                                @if ($summary['personel_ditugaskan'] > 0)<span class="block text-xs text-slate-500">{{ $summary['personel_hadir'] }} / {{ $summary['personel_ditugaskan'] }} penugasan</span>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada wilayah pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <p class="mt-4 text-xs leading-5 text-slate-500">Waktu penyelesaian laporan lama sebelum pencatatan `completed_at` menggunakan `updated_at` sebagai estimasi. Absensi dihitung berdasarkan roster kegiatan dan pemindaian QR unik pada tanggal kegiatan.</p>

    @include('shared.linmas-area-select')
    @pushOnce('scripts')
        <script>
            const monthFilter = document.getElementById('bulan');
            const startDateFilter = document.getElementById('dari');
            const endDateFilter = document.getElementById('sampai');

            monthFilter.addEventListener('change', () => {
                if (monthFilter.value) {
                    startDateFilter.value = '';
                    endDateFilter.value = '';
                }
            });

            for (const dateFilter of [startDateFilter, endDateFilter]) {
                dateFilter.addEventListener('change', () => {
                    if (dateFilter.value) {
                        monthFilter.value = '';
                    }
                });
            }
        </script>
    @endPushOnce
@endsection
