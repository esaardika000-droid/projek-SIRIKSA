@extends('layouts.admin')

@section('title', 'Rekap Kinerja')

@section('content')
    <div class="mb-6">
        <p class="text-sm font-bold uppercase tracking-widest text-sky-700">Akuntabilitas pelayanan</p>
        <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Rekap &amp; Ekspor Kinerja</h1>
        <p class="mt-2 text-sm text-slate-600">Periode {{ $periodStart->format('d/m/Y') }} sampai {{ $periodEnd->format('d/m/Y') }} · {{ $selectedKecamatan?->nama ?? 'Semua kecamatan' }}</p>
    </div>

    <form method="GET" action="{{ route('admin.performance-reports.index') }}" class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <label class="text-sm font-bold text-slate-700">
                Bulan
                <input type="month" name="bulan" value="{{ $filters['bulan'] ?? '' }}" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
            </label>
            <label class="text-sm font-bold text-slate-700">
                Dari tanggal
                <input type="date" name="dari" value="{{ $filters['dari'] ?? '' }}" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
            </label>
            <label class="text-sm font-bold text-slate-700">
                Sampai tanggal
                <input type="date" name="sampai" value="{{ $filters['sampai'] ?? '' }}" class="mt-2 w-full rounded-xl border border-slate-300 px-3 py-2.5 font-normal">
            </label>
            <label class="text-sm font-bold text-slate-700">
                Kecamatan
                <select name="kecamatan_id" class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-normal">
                    <option value="">Semua kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected((string) ($filters['kecamatan_id'] ?? '') === (string) $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="mt-4 flex flex-wrap gap-3">
            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white"><i class="fa-solid fa-filter mr-2"></i>Terapkan filter</button>
            <a href="{{ route('admin.performance-reports.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700">Reset</a>
            <a href="{{ route('admin.performance-reports.csv', $filters) }}" class="rounded-xl border border-emerald-200 bg-emerald-50 px-5 py-3 text-sm font-bold text-emerald-900"><i class="fa-solid fa-download mr-2"></i>Unduh CSV</a>
            <a href="{{ route('admin.performance-reports.print', $filters) }}" class="rounded-xl border border-blue-200 bg-blue-50 px-5 py-3 text-sm font-bold text-blue-900"><i class="fa-solid fa-print mr-2"></i>Cetak F4</a>
        </div>
        <p class="mt-3 text-xs text-slate-500">Isi salah satu: bulan, atau kedua tanggal rentang. Data kehadiran Linmas menghitung catatan QR masuk pada periode.</p>
    </form>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        @foreach ([
            ['Laporan masuk', $summary['report_count'], 'fa-inbox', 'text-blue-800'],
            ['Laporan selesai', $summary['completed_report_count'], 'fa-circle-check', 'text-emerald-800'],
            ['Rata-rata penanganan', $summary['average_report_duration'], 'fa-stopwatch', 'text-indigo-800'],
            ['Kepatuhan tugas', $summary['compliance_rate'] === null ? '—' : number_format($summary['compliance_rate'], 1, ',', '.').'%', 'fa-shield-halved', 'text-sky-800'],
            ['Catatan hadir Linmas', $summary['linmas_attendance_count'], 'fa-qrcode', 'text-amber-800'],
        ] as [$label, $value, $icon, $color])
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <i class="fa-solid {{ $icon }} {{ $color }}"></i>
                <p class="mt-3 text-2xl font-extrabold text-blue-950">{{ is_numeric($value) ? number_format((float) $value, 0, ',', '.') : $value }}</p>
                <p class="mt-1 text-xs font-semibold text-slate-500">{{ $label }}</p>
            </article>
        @endforeach
    </div>

    <section class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-extrabold text-blue-950">Kinerja Petugas Satpol PP</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Nama &amp; Regu</th><th class="px-4 py-3">Kecamatan</th><th class="px-4 py-3">Tugas selesai</th><th class="px-4 py-3">Rata-rata realisasi</th><th class="px-4 py-3">Sesuai standar</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($summary['officer_rows'] as $officer)
                        <tr>
                            <td class="px-4 py-3"><p class="font-bold text-blue-950">{{ $officer->name }}</p><p class="text-xs text-slate-500">{{ $officer->team }}</p></td>
                            <td class="px-4 py-3 text-slate-600">{{ $officer->district }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $officer->task_count }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ number_format($officer->average_minutes, 1, ',', '.') }} menit</td>
                            <td class="px-4 py-3 text-slate-600">{{ $officer->compliant_count }} / {{ $officer->task_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada tugas selesai pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-extrabold text-blue-950">Kepatuhan per Jenis Layanan</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Jenis pelayanan</th><th class="px-4 py-3">Standar (menit)</th><th class="px-4 py-3">Rata-rata realisasi</th><th class="px-4 py-3">Jumlah layanan</th><th class="px-4 py-3">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($summary['service_rows'] as $service)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-slate-800">{{ $service->name }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ number_format($service->standard_minutes, 1, ',', '.') }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ number_format($service->average_minutes, 1, ',', '.') }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $service->count }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $service->compliant ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">{{ $service->compliant ? 'Sesuai Standar' : 'Tidak Sesuai' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada data kepatuhan layanan selesai pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
