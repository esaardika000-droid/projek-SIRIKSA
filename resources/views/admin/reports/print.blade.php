<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Laporan | SIRIKSA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: Arial, sans-serif; }
        @media print {
            .no-print { display: none !important; }
            body { background: white !important; }
            table { page-break-inside: auto; }
            tr { page-break-inside: avoid; page-break-after: auto; }
        }
    </style>
</head>
<body class="bg-slate-100 p-4 text-slate-900 sm:p-8">
    <main class="mx-auto max-w-6xl rounded-xl bg-white p-5 shadow-sm sm:p-8">
        <div class="no-print mb-7 flex flex-wrap items-end justify-between gap-4">
            <form method="GET" action="{{ route('admin.laporan.reports') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="flex flex-wrap items-end gap-3">
                <div><label for="q" class="mb-1 block text-xs font-bold">Nama/tiket</label><input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Cari pelapor atau tiket" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                <div><label for="dari" class="mb-1 block text-xs font-bold">Dari tanggal</label><input id="dari" type="date" name="dari" value="{{ $filters['dari'] ?? '' }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                <div><label for="sampai" class="mb-1 block text-xs font-bold">Sampai tanggal</label><input id="sampai" type="date" name="sampai" value="{{ $filters['sampai'] ?? '' }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm"></div>
                <div><label for="status" class="mb-1 block text-xs font-bold">Status</label><select id="status" name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Semua status</option>@foreach (['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
                <div data-searchable-control><label for="print-kecamatan-search" class="mb-1 block text-xs font-bold">Kecamatan</label><input id="print-kecamatan-search" type="search" name="kecamatan_search" value="{{ request('kecamatan_search') }}" data-select-search placeholder="Cari kecamatan..." class="mb-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><select name="kecamatan_id" data-kecamatan-select data-searchable-select class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Semua kecamatan</option>@foreach ($kecamatans as $kecamatan)<option value="{{ $kecamatan->id }}" @selected(($filters['kecamatan_id'] ?? null) == $kecamatan->id)>{{ $kecamatan->nama }}</option>@endforeach</select></div>
                <div data-searchable-control><label for="print-wilayah-search" class="mb-1 block text-xs font-bold">Desa/Kelurahan</label><input id="print-wilayah-search" type="search" name="wilayah_search" value="{{ request('wilayah_search') }}" data-select-search placeholder="Cari desa/kelurahan..." @disabled(! ($filters['kecamatan_id'] ?? null)) class="mb-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"><select name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ $filters['wilayah_linmas_id'] ?? '' }}" @disabled(! ($filters['kecamatan_id'] ?? null)) class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"><option value="">Semua desa/kelurahan</option>@foreach ($wilayahOptions as $wilayah)<option value="{{ $wilayah->id }}" @selected(($filters['wilayah_linmas_id'] ?? null) == $wilayah->id)>{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}</option>@endforeach</select><p data-area-error role="status" class="mt-1 text-xs text-rose-700"></p></div>
                <button class="rounded-lg bg-blue-950 px-4 py-2 text-sm font-bold text-white">Tampilkan</button>
            </form>
            <div class="flex gap-2"><a href="{{ route('admin.laporan.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-bold">Kembali</a><button onclick="window.print()" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-bold text-white"><i class="fa-solid fa-print mr-1"></i>Cetak</button></div>
        </div>
        <header class="border-b-2 border-slate-900 pb-5 text-center">
            <p class="text-sm font-bold uppercase tracking-widest">SIRIKSA</p>
            <p class="mt-1 text-xs">Sistem Informasi Respons Kepatuhan dan Perlindungan Masyarakat</p>
            <h1 class="mt-2 text-2xl font-bold">Rekapitulasi Laporan Pelayanan</h1>
            <p class="mt-2 text-sm">Dicetak pada {{ now()->format('d/m/Y H:i') }}</p>
            <p class="mt-1 text-sm">Periode: {{ $filters['dari'] ?? 'Semua tanggal' }} s.d. {{ $filters['sampai'] ?? 'Semua tanggal' }}{{ isset($filters['status']) ? ' | Status: '.ucfirst($filters['status']) : '' }}</p>
        </header>
        <p class="my-4 text-sm font-bold">Jumlah laporan: {{ $laporans->count() }}</p>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[1000px] border-collapse text-left text-xs sm:text-sm">
                <thead><tr class="bg-slate-100"><th class="border border-slate-400 px-2 py-2">No.</th><th class="border border-slate-400 px-2 py-2">Nomor Tiket</th><th class="border border-slate-400 px-2 py-2">Tanggal</th><th class="border border-slate-400 px-2 py-2">Pelapor</th><th class="border border-slate-400 px-2 py-2">Kecamatan</th><th class="border border-slate-400 px-2 py-2">Desa/Kelurahan</th><th class="border border-slate-400 px-2 py-2">Layanan</th><th class="border border-slate-400 px-2 py-2">Status</th></tr></thead>
                <tbody>
                    @forelse ($laporans as $laporan)
                        <tr><td class="border border-slate-400 px-2 py-2">{{ $loop->iteration }}</td><td class="border border-slate-400 px-2 py-2 font-mono">{{ $laporan->nomor_tiket }}</td><td class="border border-slate-400 px-2 py-2">{{ $laporan->created_at->format('d/m/Y') }}</td><td class="border border-slate-400 px-2 py-2">{{ $laporan->nama_pelapor }}</td><td class="border border-slate-400 px-2 py-2">{{ $laporan->wilayahLinmas?->kecamatan?->nama ?? '—' }}</td><td class="border border-slate-400 px-2 py-2">{{ $laporan->wilayahLinmas?->nama ?? '—' }}</td><td class="border border-slate-400 px-2 py-2">{{ $laporan->layanan->nama_layanan }}</td><td class="border border-slate-400 px-2 py-2">{{ ['menunggu' => 'Menunggu Verifikasi', 'diproses' => 'Diproses', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'][$laporan->status] }}</td></tr>
                    @empty
                        <tr><td colspan="8" class="border border-slate-400 px-2 py-8 text-center">Tidak ada laporan yang cocok dengan pencarian atau filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="mt-14 text-right text-sm">Petugas, <span class="ml-20">____________________</span></footer>
    </main>
    @include('shared.linmas-area-select')
    @stack('scripts')
</body>
</html>
