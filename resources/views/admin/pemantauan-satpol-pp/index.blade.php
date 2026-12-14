@extends('layouts.admin')

@section('title', 'Pemantauan Satpol PP')

@section('content')
    <div class="mb-6 flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-bold uppercase tracking-widest text-sky-700">Tema 14 PjBL</p>
            <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Pemantauan Petugas Satpol PP</h1>
            <p class="mt-2 text-sm text-slate-600">Pantau SLA, kepatuhan SOP, biaya, dan progres tugas pada tiga bidang resmi.</p>
        </div>
        <a href="{{ route('admin.petugas-satpol-pp.create') }}" class="w-fit rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-user-plus mr-2"></i>Tambah petugas</a>
    </div>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-500">Total petugas</p>
            <p class="mt-2 text-3xl font-extrabold text-blue-950">{{ number_format($stats['total_petugas'], 0, ',', '.') }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-500">Sedang bertugas</p>
            <p class="mt-2 text-3xl font-extrabold text-sky-800">{{ number_format($stats['bertugas'], 0, ',', '.') }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-500">Rata-rata realisasi / standar</p>
            <p class="mt-2 text-xl font-extrabold text-indigo-900">
                @if ($stats['rata_rata_realisasi_menit'] !== null)
                    {{ number_format($stats['rata_rata_realisasi_menit'], 1, ',', '.') }} / {{ number_format($stats['rata_rata_standar_menit'], 1, ',', '.') }} menit
                @else
                    Belum ada data
                @endif
            </p>
            <p class="mt-1 text-xs text-slate-500">Log selesai bulan ini</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-500">Tingkat kepatuhan SOP</p>
            <p class="mt-2 text-3xl font-extrabold text-emerald-800">
                {{ $stats['tingkat_kepatuhan'] === null ? '—' : number_format($stats['tingkat_kepatuhan'], 1, ',', '.').'%' }}
            </p>
            <p class="mt-1 text-xs text-slate-500">{{ number_format($stats['total_pemantauan_selesai'], 0, ',', '.') }} log selesai bulan ini</p>
        </article>
    </div>

    @php
        $performanceBadges = [
            'merah' => ['label' => 'Merah — Perlu evaluasi', 'classes' => 'bg-rose-100 text-rose-800 dark:bg-rose-900/50 dark:text-rose-200'],
            'kuning' => ['label' => 'Kuning — Perlu perhatian', 'classes' => 'bg-amber-100 text-amber-900 dark:bg-amber-900/50 dark:text-amber-200'],
            'hijau' => ['label' => 'Hijau — Baik', 'classes' => 'bg-emerald-100 text-emerald-900 dark:bg-emerald-900/50 dark:text-emerald-200'],
            'berjalan' => ['label' => 'Berjalan', 'classes' => 'bg-sky-100 text-sky-900 dark:bg-sky-900/50 dark:text-sky-200'],
            'belum_ada_data' => ['label' => 'Belum ada data', 'classes' => 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-200'],
        ];
    @endphp

    <section class="mb-7 space-y-5" aria-labelledby="officer-performance-heading">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 id="officer-performance-heading" class="text-lg font-extrabold text-blue-950">Indikator kinerja per Regu / Bidang</h2>
            <p class="mt-1 text-sm text-slate-500">Tugas aktif: kuning saat sisa SLA maksimal 20%, merah setelah tenggat. Tugas selesai: kuning bila terlambat sampai 20%, merah bila lebih dari 20% atau SOP/biaya tidak sesuai.</p>
            <div class="mt-3 flex flex-wrap gap-2 text-xs font-bold">
                <span class="rounded-full bg-rose-100 px-2.5 py-1 text-rose-800 dark:bg-rose-900/50 dark:text-rose-200">Merah — Perlu evaluasi</span>
                <span class="rounded-full bg-amber-100 px-2.5 py-1 text-amber-900 dark:bg-amber-900/50 dark:text-amber-200">Kuning — Perlu perhatian</span>
                <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-emerald-900 dark:bg-emerald-900/50 dark:text-emerald-200">Hijau — Baik</span>
                <span class="rounded-full bg-sky-100 px-2.5 py-1 text-sky-900 dark:bg-sky-900/50 dark:text-sky-200">Berjalan</span>
                <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-700 dark:bg-slate-800 dark:text-slate-200">Belum ada data</span>
            </div>
        </div>

        @forelse ($officerPerformanceSummary['groups'] as $reguBidang => $officerRows)
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Kinerja {{ $reguBidang }}">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="font-extrabold text-blue-950">{{ $reguBidang }}</h3>
                    <p class="mt-1 text-xs text-slate-500">{{ number_format($officerRows->count(), 0, ',', '.') }} petugas</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Nama petugas</th>
                                <th class="px-4 py-3">Tugas selesai</th>
                                <th class="px-4 py-3">Tugas aktif</th>
                                <th class="px-4 py-3">Indikator kinerja</th>
                                <th class="px-4 py-3">Catatan / rekomendasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($officerRows as $officerRow)
                                @php
                                    $performanceBadge = $performanceBadges[$officerRow->status_warna] ?? $performanceBadges['belum_ada_data'];
                                @endphp
                                <tr>
                                    <td class="px-4 py-4 font-bold text-blue-950">{{ $officerRow->nama }}</td>
                                    <td class="px-4 py-4 text-slate-700">{{ number_format($officerRow->jumlah_tugas_selesai, 0, ',', '.') }}</td>
                                    <td class="px-4 py-4 text-slate-700">{{ number_format($officerRow->jumlah_tugas_aktif, 0, ',', '.') }}</td>
                                    <td class="px-4 py-4">
                                        <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold {{ $performanceBadge['classes'] }}">{{ $performanceBadge['label'] }}</span>
                                    </td>
                                    <td class="max-w-xl px-4 py-4">
                                        @if ($officerRow->catatan_manual)
                                            <p class="font-semibold text-slate-700">Catatan terbaru: {{ $officerRow->catatan_manual }}</p>
                                        @endif
                                        @if ($officerRow->rekomendasi_manual)
                                            <p class="font-semibold text-slate-700">Rekomendasi admin: {{ $officerRow->rekomendasi_manual }}</p>
                                        @endif
                                        <p class="text-slate-600">{{ $officerRow->rekomendasi }}</p>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada petugas pada bidang ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white px-5 py-8 text-center text-sm text-slate-500">Belum ada profil petugas untuk dinilai.</div>
        @endforelse

        <section class="overflow-hidden rounded-2xl border border-blue-200 bg-white shadow-sm" aria-labelledby="overall-performance-heading">
            <div class="border-b border-blue-100 px-5 py-4">
                <h3 id="overall-performance-heading" class="font-extrabold text-blue-950">Rekap keseluruhan</h3>
                <p class="mt-1 text-sm text-slate-500">Gabungan seluruh bidang, tidak terpengaruh filter atau pagination tabel tugas.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Nama petugas</th>
                            <th class="px-4 py-3">Regu / bidang</th>
                            <th class="px-4 py-3">Tugas selesai</th>
                            <th class="px-4 py-3">Tugas aktif</th>
                            <th class="px-4 py-3">Indikator kinerja</th>
                            <th class="px-4 py-3">Catatan / rekomendasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($officerPerformanceSummary['overall'] as $officerRow)
                            @php
                                $performanceBadge = $performanceBadges[$officerRow->status_warna] ?? $performanceBadges['belum_ada_data'];
                            @endphp
                            <tr>
                                <td class="px-4 py-4 font-bold text-blue-950">{{ $officerRow->nama }}</td>
                                <td class="px-4 py-4 text-slate-600">{{ $officerRow->regu_bidang }}</td>
                                <td class="px-4 py-4 text-slate-700">{{ number_format($officerRow->jumlah_tugas_selesai, 0, ',', '.') }}</td>
                                <td class="px-4 py-4 text-slate-700">{{ number_format($officerRow->jumlah_tugas_aktif, 0, ',', '.') }}</td>
                                <td class="px-4 py-4">
                                    <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold {{ $performanceBadge['classes'] }}">{{ $performanceBadge['label'] }}</span>
                                </td>
                                <td class="max-w-xl px-4 py-4">
                                    @if ($officerRow->catatan_manual)
                                        <p class="font-semibold text-slate-700">Catatan terbaru: {{ $officerRow->catatan_manual }}</p>
                                    @endif
                                    <p class="text-slate-600">{{ $officerRow->rekomendasi }}</p>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada profil petugas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>

    <section class="mb-7 space-y-5" aria-labelledby="task-performance-heading">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 id="task-performance-heading" class="text-lg font-extrabold text-blue-950">Tugas aktual per bidang</h2>
            <p class="mt-1 text-sm text-slate-500">Tabel tugas menggunakan indikator warna yang sama dengan penilaian petugas dan tidak terpengaruh filter/pagination monitoring.</p>
        </div>

        @foreach ($taskPerformanceSummary['groups'] as $reguBidang => $taskRows)
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Tugas {{ $reguBidang }}">
                <div class="border-b border-slate-100 px-5 py-4">
                    <h3 class="font-extrabold text-blue-950">{{ $reguBidang }}</h3>
                    <p class="mt-1 text-xs text-slate-500">{{ number_format($taskRows->count(), 0, ',', '.') }} tugas aktif atau selesai bulan ini</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1120px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-3">Petugas</th>
                                <th class="px-4 py-3">Tugas</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Standar / realisasi</th>
                                <th class="px-4 py-3">Indikator</th>
                                <th class="px-4 py-3">Catatan / rekomendasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($taskRows as $taskRow)
                                @php
                                    $taskBadge = $performanceBadges[$taskRow->status_warna] ?? $performanceBadges['belum_ada_data'];
                                @endphp
                                <tr>
                                    <td class="px-4 py-4 font-bold text-blue-950">{{ $taskRow->petugas_nama }}</td>
                                    <td class="px-4 py-4 text-slate-700">{{ $taskRow->jenis_layanan_tugas }}</td>
                                    <td class="px-4 py-4">
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">{{ ucfirst($taskRow->status_tugas) }}</span>
                                    </td>
                                    <td class="px-4 py-4 whitespace-nowrap text-slate-700">
                                        {{ number_format($taskRow->standar_waktu_menit, 0, ',', '.') }} /
                                        {{ $taskRow->realisasi_waktu_menit === null ? '—' : number_format($taskRow->realisasi_waktu_menit, 0, ',', '.') }} menit
                                    </td>
                                    <td class="px-4 py-4">
                                        <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold {{ $taskBadge['classes'] }}">{{ $taskRow->label_indikator }}</span>
                                    </td>
                                    <td class="max-w-xl px-4 py-4 text-xs leading-5 text-slate-600">
                                        @if ($taskRow->catatan_lapangan)
                                            <p class="font-semibold text-slate-700">Catatan lapangan: {{ $taskRow->catatan_lapangan }}</p>
                                        @endif
                                        @if ($taskRow->rekomendasi_manual)
                                            <p class="font-semibold text-blue-800">Rekomendasi admin: {{ $taskRow->rekomendasi_manual }}</p>
                                        @endif
                                        <p>{{ $taskRow->rekomendasi_otomatis }}</p>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada tugas pada bidang ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach

        <section class="overflow-hidden rounded-2xl border border-blue-200 bg-white shadow-sm" aria-labelledby="overall-task-heading">
            <div class="border-b border-blue-100 px-5 py-4">
                <h3 id="overall-task-heading" class="font-extrabold text-blue-950">Rekap tugas keseluruhan</h3>
                <p class="mt-1 text-sm text-slate-500">Gabungan tugas dari tiga bidang resmi.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1120px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Petugas</th>
                            <th class="px-4 py-3">Bidang</th>
                            <th class="px-4 py-3">Tugas</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Indikator</th>
                            <th class="px-4 py-3">Catatan / rekomendasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($taskPerformanceSummary['overall'] as $taskRow)
                            @php
                                $taskBadge = $performanceBadges[$taskRow->status_warna] ?? $performanceBadges['belum_ada_data'];
                            @endphp
                            <tr>
                                <td class="px-4 py-4 font-bold text-blue-950">{{ $taskRow->petugas_nama }}</td>
                                <td class="px-4 py-4 text-slate-600">{{ $taskRow->regu_bidang }}</td>
                                <td class="px-4 py-4 text-slate-700">{{ $taskRow->jenis_layanan_tugas }}</td>
                                <td class="px-4 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">{{ ucfirst($taskRow->status_tugas) }}</span></td>
                                <td class="px-4 py-4"><span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold {{ $taskBadge['classes'] }}">{{ $taskRow->label_indikator }}</span></td>
                                <td class="max-w-xl px-4 py-4 text-xs leading-5 text-slate-600">
                                    @if ($taskRow->catatan_lapangan)
                                        <p class="font-semibold text-slate-700">Catatan lapangan: {{ $taskRow->catatan_lapangan }}</p>
                                    @endif
                                    @if ($taskRow->rekomendasi_manual)
                                        <p class="font-semibold text-blue-800">Rekomendasi admin: {{ $taskRow->rekomendasi_manual }}</p>
                                    @endif
                                    <p>{{ $taskRow->rekomendasi_otomatis }}</p>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">Belum ada tugas pemantauan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>

    <form method="GET" action="{{ route('admin.pemantauan-satpol-pp.index') }}" class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label for="filter-regu" class="mb-2 block text-sm font-bold">Regu / Bidang Internal</label>
                <select id="filter-regu" name="regu_bidang" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Semua regu/bidang</option>
                    @foreach ($reguBidangOptions as $reguBidang)
                        <option value="{{ $reguBidang }}" @selected(($filters['regu_bidang'] ?? '') === $reguBidang)>{{ $reguBidang }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-status-tugas" class="mb-2 block text-sm font-bold">Status tugas</label>
                <select id="filter-status-tugas" name="status_tugas" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Semua status tugas</option>
                    @foreach (['siaga' => 'Siaga', 'bertugas' => 'Bertugas', 'selesai' => 'Selesai', 'nonaktif' => 'Nonaktif'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status_tugas'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter-status-kepatuhan" class="mb-2 block text-sm font-bold">Status kepatuhan tugas</label>
                <select id="filter-status-kepatuhan" name="status_kepatuhan" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Semua hasil pemantauan</option>
                    <option value="sesuai" @selected(($filters['status_kepatuhan'] ?? '') === 'sesuai')>Sesuai Standar</option>
                    <option value="tidak_sesuai" @selected(($filters['status_kepatuhan'] ?? '') === 'tidak_sesuai')>Perlu Evaluasi</option>
                    <option value="belum_selesai" @selected(($filters['status_kepatuhan'] ?? '') === 'belum_selesai')>Tugas Aktif</option>
                </select>
            </div>
        </div>
        <div class="mt-4 flex flex-wrap gap-3">
            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-filter mr-2"></i>Terapkan filter</button>
            <a href="{{ route('admin.pemantauan-satpol-pp.index') }}" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">Reset</a>
        </div>
    </form>

    <section class="mb-7 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="service-compliance-heading">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 id="service-compliance-heading" class="text-lg font-extrabold text-blue-950">Kepatuhan per jenis layanan</h2>
            <p class="mt-1 text-sm text-slate-500">Rekap tugas selesai bulan ini. Status sesuai hanya jika seluruh tugas memenuhi waktu, prosedur, dan biaya.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Jenis pelayanan</th>
                        <th class="px-4 py-3">Standar waktu</th>
                        <th class="px-4 py-3">Rata-rata realisasi</th>
                        <th class="px-4 py-3">Jumlah layanan</th>
                        <th class="px-4 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($serviceComplianceRows as $serviceRow)
                        <tr>
                            <td class="px-4 py-4 font-semibold text-slate-800">{{ $serviceRow->nama_layanan }}</td>
                            <td class="px-4 py-4 text-slate-600">{{ number_format($serviceRow->standar_waktu_menit, 1, ',', '.') }} menit</td>
                            <td class="px-4 py-4 text-slate-600">{{ number_format($serviceRow->rata_rata_realisasi_menit, 1, ',', '.') }} menit</td>
                            <td class="px-4 py-4 text-slate-600">{{ number_format($serviceRow->jumlah_layanan, 0, ',', '.') }}</td>
                            <td class="px-4 py-4">
                                @if ($serviceRow->sesuai_standar)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200">Sesuai Standar</span>
                                @else
                                    <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-800 dark:bg-rose-900/50 dark:text-rose-200">Tidak Sesuai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada data layanan selesai pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="mb-7 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="pemantauan-log-heading">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 id="pemantauan-log-heading" class="text-lg font-extrabold text-blue-950">Monitoring tugas petugas</h2>
            <p class="mt-1 text-sm text-slate-500">Log selesai bulan ini dan seluruh tugas yang masih aktif.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1320px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Nama Petugas</th>
                        <th class="px-4 py-3">Regu / Bidang</th>
                        <th class="px-4 py-3">Status Lapangan</th>
                        <th class="px-4 py-3">Tugas</th>
                        <th class="px-4 py-3">Standar / Realisasi</th>
                        <th class="px-4 py-3">Kepatuhan</th>
                        <th class="px-4 py-3">Indikator kinerja</th>
                        <th class="px-4 py-3">Catatan / rekomendasi</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pemantauans as $pemantauan)
                        <tr>
                            <td class="px-4 py-4">
                                <p class="font-bold text-blue-950">{{ $pemantauan->petugasSatpolPp->nama }}</p>
                            </td>
                            <td class="px-4 py-4 text-slate-600">{{ $pemantauan->petugasSatpolPp->regu_bidang }}</td>
                            <td class="px-4 py-4">
                                <span class="rounded-full bg-sky-50 px-2.5 py-1 text-xs font-bold text-sky-800">{{ ucfirst($pemantauan->petugasSatpolPp->status_tugas) }}</span>
                            </td>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-800">{{ $pemantauan->jenis_layanan_tugas }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($pemantauan->laporan)
                                        Tiket {{ $pemantauan->laporan->nomor_tiket }}
                                    @elseif ($pemantauan->laporanKeamanan)
                                        Tiket {{ $pemantauan->laporanKeamanan->nomor_tiket }}
                                    @else
                                        {{ ['siaga' => 'Siaga — menunggu check-in', 'bertugas' => 'Sedang berjalan', 'selesai' => 'Selesai'][$pemantauan->status_tugas] ?? '—' }}
                                    @endif
                                </p>
                                @if ($pemantauan->prioritas)
                                    <p class="mt-1 text-xs text-slate-500">Prioritas {{ ucfirst($pemantauan->prioritas) }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <p class="font-semibold text-slate-800">
                                    {{ number_format($pemantauan->standar_waktu_menit, 0, ',', '.') }} menit /
                                    {{ $pemantauan->realisasi_waktu_menit === null ? '—' : number_format($pemantauan->realisasi_waktu_menit, 0, ',', '.').' menit' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    @if ($pemantauan->waktu_mulai)
                                        Mulai {{ $pemantauan->waktu_mulai->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                    @else
                                        Menunggu petugas check-in
                                    @endif
                                </p>
                                @if ($pemantauan->deadline_at)
                                    <p class="mt-1 text-xs text-slate-500">Tenggat {{ $pemantauan->deadline_at->timezone('Asia/Jakarta')->format('d/m/Y H:i') }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                @if ($pemantauan->status_kepatuhan === 'sesuai')
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-200">Sesuai Standar</span>
                                @elseif ($pemantauan->status_kepatuhan === 'tidak_sesuai')
                                    <span class="rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold text-rose-800 dark:bg-rose-900/50 dark:text-rose-200">Perlu Evaluasi</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900 dark:bg-amber-900/50 dark:text-amber-200">Belum Selesai</span>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                @php
                                    $taskBadge = $performanceBadges[$pemantauan->performance_indicator['status_warna']] ?? $performanceBadges['belum_ada_data'];
                                @endphp
                                <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-bold {{ $taskBadge['classes'] }}">{{ $pemantauan->performance_indicator['label'] }}</span>
                            </td>
                            <td class="max-w-sm px-4 py-4 text-xs leading-5 text-slate-600">
                                <p>{{ $pemantauan->performance_indicator['rekomendasi'] }}</p>
                                @if ($pemantauan->catatan_lapangan)
                                    <p class="mt-1 font-semibold text-slate-700">Catatan lapangan: {{ $pemantauan->catatan_lapangan }}</p>
                                @endif
                                @if ($pemantauan->catatan)
                                    <p class="mt-1 font-semibold text-slate-700">Evaluasi: {{ $pemantauan->catatan }}</p>
                                @endif
                                @if ($pemantauan->rekomendasi_manual)
                                    <p class="mt-1 font-semibold text-blue-800">Rekomendasi admin: {{ $pemantauan->rekomendasi_manual }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-4">
                                <a href="{{ route('admin.pemantauan-satpol-pp.edit', ['pemantauanPetugasSatpolPp' => $pemantauan, ...$filters]) }}" class="mb-2 inline-flex whitespace-nowrap rounded-lg border border-blue-200 px-3 py-2 text-xs font-bold text-blue-900 hover:bg-blue-50">Edit tugas</a>
                                @if ($pemantauan->status_tugas === 'bertugas' && $pemantauan->waktu_selesai === null)
                                    <form method="POST" action="{{ route('admin.pemantauan-satpol-pp.complete', $pemantauan) }}">
                                        @csrf
                                        <button class="whitespace-nowrap rounded-lg border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-800 hover:bg-emerald-50">Tandai selesai</button>
                                    </form>
                                @elseif ($pemantauan->status_tugas === 'siaga')
                                    <span class="text-xs text-slate-500">Siaga — menunggu check-in</span>
                                @else
                                    <span class="text-xs text-slate-400">Tersimpan</span>
                                @endif
                                @php
                                    $handoverRecipients = $assignablePetugas->where('id', '!=', $pemantauan->petugas_satpol_pp_id);
                                @endphp
                                @if ($pemantauan->status_tugas !== 'selesai' && $handoverRecipients->isNotEmpty())
                                    <form method="POST" action="{{ route('admin.pemantauan-satpol-pp.handover', $pemantauan) }}" class="mt-2 space-y-2">
                                        @csrf
                                        <select name="petugas_satpol_pp_id" required aria-label="Petugas penerima serah-terima" class="max-w-40 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
                                            <option value="">Serah-terima ke...</option>
                                            @foreach ($handoverRecipients->groupBy('regu_bidang') as $reguBidang => $recipients)
                                                <optgroup label="{{ $reguBidang }}">
                                                    @foreach ($recipients as $recipient)
                                                        <option value="{{ $recipient->id }}">{{ $recipient->nama }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endforeach
                                        </select>
                                        <input name="catatan" maxlength="2000" aria-label="Catatan serah-terima" placeholder="Catatan serah-terima (opsional)" class="max-w-40 rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                        <button class="whitespace-nowrap rounded-lg border border-blue-200 px-3 py-2 text-xs font-bold text-blue-900 hover:bg-blue-50">Alihkan tugas</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-5 py-10 text-center text-slate-500">Belum ada log yang cocok dengan filter. Catat pemantauan baru di bawah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $pemantauans->links() }}</div>
    </section>

    <section class="mb-7 rounded-2xl border border-blue-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="assign-pemantauan-heading">
        <div>
            <p class="text-sm font-bold uppercase tracking-widest text-blue-700">Penugasan lapangan</p>
            <h2 id="assign-pemantauan-heading" class="mt-1 text-xl font-extrabold text-blue-950">Buat tugas dari Standar Layanan</h2>
            <p class="mt-1 text-sm text-slate-500">SLA dan tenggat diambil otomatis dari layanan terpilih. Waktu mulai baru dicatat petugas saat check-in.</p>
        </div>
        <form method="POST" action="{{ route('admin.pemantauan-satpol-pp.assign') }}" class="mt-5 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="assign-petugas-satpol" class="mb-2 block text-sm font-bold">Petugas penerima</label>
                    <select id="assign-petugas-satpol" name="petugas_satpol_pp_id" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih petugas</option>
                        @foreach ($assignablePetugas->groupBy('regu_bidang') as $reguBidang => $items)
                            <optgroup label="{{ $reguBidang }}">
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}" @selected((string) old('petugas_satpol_pp_id') === (string) $item->id)>{{ $item->nama }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="assign-layanan" class="mb-2 block text-sm font-bold">Jenis layanan</label>
                    <select id="assign-layanan" name="layanan_id" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih layanan dengan SLA</option>
                        @foreach ($layanans as $layanan)
                            <option value="{{ $layanan->id }}" @selected((string) old('layanan_id') === (string) $layanan->id)>{{ $layanan->nama_layanan }} ({{ $layanan->standar_waktu_menit }} menit)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="assign-prioritas" class="mb-2 block text-sm font-bold">Prioritas</label>
                    <select id="assign-prioritas" name="prioritas" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        @foreach (['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('prioritas', 'sedang') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="assign-catatan-pemantauan" class="mb-2 block text-sm font-bold">Catatan tindak lanjut</label>
                    <input id="assign-catatan-pemantauan" name="catatan_tindak_lanjut" value="{{ old('catatan_tindak_lanjut') }}" maxlength="5000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm" placeholder="Opsional">
                </div>
            </div>
            <button @disabled($assignablePetugas->isEmpty() || $layanans->isEmpty()) class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900 disabled:cursor-not-allowed disabled:opacity-50"><i class="fa-solid fa-user-check mr-2"></i>Buat penugasan</button>
            @if ($assignablePetugas->isEmpty())
                <p class="text-sm text-amber-800">Tautkan akun login ke profil Petugas Satpol PP terlebih dahulu.</p>
            @elseif ($layanans->isEmpty())
                <p class="text-sm text-amber-800">Atur SLA numerik pada Standar Layanan terlebih dahulu.</p>
            @endif
        </form>
    </section>

    <section class="mb-7 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="catat-pemantauan-heading">
        <div>
            <p class="text-sm font-bold uppercase tracking-widest text-sky-700">Pencatatan kegiatan</p>
            <h2 id="catat-pemantauan-heading" class="mt-1 text-xl font-extrabold text-blue-950">Catat pemantauan petugas</h2>
            <p class="mt-1 text-sm text-slate-500">Durasi dan status kepatuhan dihitung otomatis saat waktu selesai diisi atau tugas ditandai selesai.</p>
        </div>
        <form method="POST" action="{{ route('admin.pemantauan-satpol-pp.store') }}" class="mt-5 space-y-4">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="petugas_satpol_pp_id" class="mb-2 block text-sm font-bold">Petugas</label>
                    <select id="petugas_satpol_pp_id" name="petugas_satpol_pp_id" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih petugas</option>
                        @foreach ($petugas->groupBy('regu_bidang') as $reguBidang => $items)
                            <optgroup label="{{ $reguBidang }}">
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}" @selected((string) old('petugas_satpol_pp_id') === (string) $item->id)>{{ $item->nama }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="jenis_layanan_tugas" class="mb-2 block text-sm font-bold">Jenis layanan / tugas</label>
                    <input id="jenis_layanan_tugas" name="jenis_layanan_tugas" type="text" value="{{ old('jenis_layanan_tugas') }}" maxlength="255" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm" placeholder="Contoh: Penanganan gangguan ketertiban">
                </div>
                <div>
                    <label for="waktu_mulai" class="mb-2 block text-sm font-bold">Waktu mulai (WIB)</label>
                    <input id="waktu_mulai" name="waktu_mulai" type="datetime-local" value="{{ old('waktu_mulai', now('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
                <div>
                    <label for="waktu_selesai" class="mb-2 block text-sm font-bold">Waktu selesai (WIB) <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input id="waktu_selesai" name="waktu_selesai" type="datetime-local" value="{{ old('waktu_selesai') }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
                <div>
                    <label for="standar_waktu_menit" class="mb-2 block text-sm font-bold">Standar waktu (menit)</label>
                    <input id="standar_waktu_menit" name="standar_waktu_menit" type="number" min="1" max="10080" value="{{ old('standar_waktu_menit', 60) }}" required class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                </div>
                <div>
                    <label for="sesuai_prosedur" class="mb-2 block text-sm font-bold">Prosedur SOP</label>
                    <select id="sesuai_prosedur" name="sesuai_prosedur" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih hasil pemeriksaan</option>
                        <option value="1" @selected(old('sesuai_prosedur') === '1')>Sesuai</option>
                        <option value="0" @selected(old('sesuai_prosedur') === '0')>Tidak sesuai</option>
                    </select>
                </div>
                <div>
                    <label for="status_biaya" class="mb-2 block text-sm font-bold">Kesesuaian biaya</label>
                    <select id="status_biaya" name="status_biaya" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Pilih status biaya</option>
                        <option value="gratis" @selected(old('status_biaya') === 'gratis')>Gratis</option>
                        <option value="sesuai_standar" @selected(old('status_biaya') === 'sesuai_standar')>Sesuai standar</option>
                        <option value="tidak_sesuai" @selected(old('status_biaya') === 'tidak_sesuai')>Tidak sesuai</option>
                    </select>
                </div>
                <div>
                    <label for="laporan_id" class="mb-2 block text-sm font-bold">Laporan pelayanan <span class="font-normal text-slate-500">(opsional)</span></label>
                    <select id="laporan_id" name="laporan_id" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Tidak dikaitkan</option>
                        @foreach ($laporans as $laporan)
                            <option value="{{ $laporan->id }}" @selected((string) old('laporan_id') === (string) $laporan->id)>{{ $laporan->nomor_tiket }} — {{ $laporan->judul_laporan }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="laporan_keamanan_id" class="mb-2 block text-sm font-bold">Laporan keamanan <span class="font-normal text-slate-500">(opsional)</span></label>
                    <select id="laporan_keamanan_id" name="laporan_keamanan_id" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                        <option value="">Tidak dikaitkan</option>
                        @foreach ($laporanKeamanans as $laporanKeamanan)
                            <option value="{{ $laporanKeamanan->id }}" @selected((string) old('laporan_keamanan_id') === (string) $laporanKeamanan->id)>{{ $laporanKeamanan->nomor_tiket }} — {{ $laporanKeamanan->jenis_kejadian }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Pilih salah satu jenis laporan saja.</p>
                </div>
                <div class="sm:col-span-2 lg:col-span-3">
                    <label for="catatan-log" class="mb-2 block text-sm font-bold">Catatan pemantauan <span class="font-normal text-slate-500">(opsional)</span></label>
                    <textarea id="catatan-log" name="catatan" rows="2" maxlength="5000" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">{{ old('catatan') }}</textarea>
                </div>
            </div>
            <button @disabled($petugas->isEmpty()) class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900 disabled:cursor-not-allowed disabled:opacity-50"><i class="fa-solid fa-clipboard-check mr-2"></i>Simpan pemantauan</button>
            @if ($petugas->isEmpty())
                <p class="text-sm text-amber-800">Tambahkan petugas terlebih dahulu untuk mencatat pemantauan.</p>
            @endif
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="daftar-petugas-heading">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 id="daftar-petugas-heading" class="text-lg font-extrabold text-blue-950">Daftar petugas</h2>
            <p class="mt-1 text-sm text-slate-500">NIP/NRP, lokasi terakhir, dan catatan hanya ditampilkan dalam Panel Admin.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Nama Petugas</th><th class="px-4 py-3">Regu / Bidang</th><th class="px-4 py-3">NIP/NRP</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Tugas aktif / selesai bulan ini</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($petugas as $item)
                        <tr>
                            <td class="px-4 py-4 font-bold text-blue-950">{{ $item->nama }}</td>
                            <td class="px-4 py-4 text-slate-600">{{ $item->regu_bidang }}</td>
                            <td class="px-4 py-4 text-slate-600">{{ $item->nip_nrp ?: '—' }}</td>
                            <td class="px-4 py-4"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-700">{{ ucfirst($item->status_tugas) }}</span></td>
                            <td class="px-4 py-4 text-slate-600">{{ $item->tugas_aktif_count }} aktif / {{ $item->tugas_selesai_count }} selesai</td>
                            <td class="px-4 py-4 text-right"><a href="{{ route('admin.petugas-satpol-pp.edit', $item) }}" class="font-bold text-blue-900 hover:text-emerald-700">Ubah</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada data petugas untuk filter regu/bidang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
