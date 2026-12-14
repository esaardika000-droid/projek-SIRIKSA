@extends('layouts.admin')

@section('title', 'Absensi QR Linmas')

@section('content')
    <div class="mb-6">
        <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Keamanan &amp; Linmas</p>
        <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Absensi QR Linmas</h1>
        <p class="mt-2 text-sm text-slate-600">Buat QR unik untuk tiap desa/kelurahan dan tinjau catatan piket maupun patroli.</p>
    </div>

    <section class="mb-6 rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-4">
            <h2 class="text-lg font-extrabold text-blue-950">QR Code wilayah</h2>
            <p class="mt-1 text-sm text-slate-500">Pilih wilayah untuk menampilkan QR yang dapat dicetak atau diunduh.</p>
        </div>
        <form method="GET" action="{{ route('admin.absensi-linmas.index') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="grid gap-4 md:grid-cols-[1fr_1fr_auto] md:items-end">
            <div data-searchable-control>
                <label for="qr_kecamatan_id" class="mb-2 block text-sm font-bold">Kecamatan</label>
                <input type="search" name="qr_kecamatan_search" value="{{ request('qr_kecamatan_search') }}" data-select-search aria-label="Cari kecamatan untuk QR" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select id="qr_kecamatan_id" name="qr_kecamatan_id" data-kecamatan-select data-searchable-select class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected(($filters['qr_kecamatan_id'] ?? null) == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div data-searchable-control>
                <label for="qr_wilayah_id" class="mb-2 block text-sm font-bold">Desa/Kelurahan</label>
                <input type="search" name="qr_wilayah_search" value="{{ request('qr_wilayah_search') }}" data-select-search aria-label="Cari desa atau kelurahan untuk QR" placeholder="Cari desa/kelurahan..." @disabled(! ($filters['qr_kecamatan_id'] ?? null)) class="mb-2 w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
                <select id="qr_wilayah_id" name="qr_wilayah_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ $filters['qr_wilayah_id'] ?? '' }}" @disabled(! ($filters['qr_kecamatan_id'] ?? null)) class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm">
                    <option value="">Pilih desa/kelurahan</option>
                    @foreach ($qrWilayahOptions as $wilayah)
                        <option value="{{ $wilayah->id }}" @selected(($filters['qr_wilayah_id'] ?? null) == $wilayah->id)>{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}</option>
                    @endforeach
                </select>
                <p data-area-error role="status" class="mt-1 text-xs text-rose-700"></p>
            </div>
            <button class="rounded-xl bg-blue-950 px-5 py-3 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-qrcode mr-2"></i>Tampilkan QR</button>
            @foreach (['kecamatan_id', 'wilayah_linmas_id', 'dari', 'sampai', 'jenis_absensi', 'q', 'kecamatan_search', 'wilayah_search'] as $preservedFilter)
                <input type="hidden" name="{{ $preservedFilter }}" value="{{ $filters[$preservedFilter] ?? '' }}">
            @endforeach
        </form>

        @if ($qrWilayah)
            <div class="qr-print-area mt-6 grid gap-5 rounded-xl border border-slate-200 p-5 sm:grid-cols-[280px_1fr] sm:items-center">
                <div id="wilayah-qr-code" data-qr-url="{{ $qrUrl }}" class="mx-auto min-h-[280px] w-[280px] rounded-xl bg-white p-3" aria-label="QR Code absensi {{ $qrWilayah->nama }}"></div>
                <div class="no-print">
                    <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">QR Absensi Linmas</p>
                    <h3 class="mt-2 text-xl font-extrabold text-blue-950">{{ $qrWilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $qrWilayah->nama }}</h3>
                    <p class="mt-1 text-sm text-slate-600">Kecamatan {{ $qrWilayah->kecamatan->nama }}</p>
                    <p class="mt-4 break-all rounded-lg bg-slate-50 p-3 text-xs text-slate-600">{{ $qrUrl }}</p>
                    <p data-qr-error role="status" class="mt-3 text-sm text-rose-700"></p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <button id="download-qr" type="button" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700"><i class="fa-solid fa-download mr-2"></i>Unduh PNG</button>
                        <button type="button" onclick="window.print()" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50"><i class="fa-solid fa-print mr-2"></i>Cetak QR</button>
                        <form method="POST" action="{{ route('admin.wilayah-linmas.qr-token', $qrWilayah) }}" onsubmit="return confirm('Token lama akan dinonaktifkan dan QR harus dicetak ulang. Lanjutkan?')">
                            @csrf
                            <button class="rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-bold text-rose-700 hover:bg-rose-50"><i class="fa-solid fa-rotate mr-2"></i>Ganti Token QR</button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </section>

    @include('shared.linmas-attendance-map', ['attendanceMap' => $attendanceMap])

    <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-4">
            <h2 class="text-lg font-extrabold text-blue-950">Rekap absensi</h2>
            <p class="mt-1 text-sm text-slate-500">Filter catatan berdasarkan wilayah, tanggal, atau jenis absensi.</p>
        </div>
        <form method="GET" action="{{ route('admin.absensi-linmas.index') }}" data-linmas-area-form data-area-url-template="{{ route('public.keamanan.areas', ['kecamatan' => '__KECAMATAN__']) }}" class="mb-5 grid gap-3 rounded-xl bg-slate-50 p-4 sm:grid-cols-2 xl:grid-cols-6">
            <div data-searchable-control>
                <label for="filter_kecamatan_id" class="mb-1.5 block text-xs font-bold text-slate-600">Kecamatan</label>
                <input type="search" name="kecamatan_search" value="{{ request('kecamatan_search') }}" data-select-search aria-label="Cari kecamatan absensi" placeholder="Cari kecamatan..." class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select id="filter_kecamatan_id" name="kecamatan_id" data-kecamatan-select data-searchable-select class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua kecamatan</option>
                    @foreach ($kecamatans as $kecamatan)
                        <option value="{{ $kecamatan->id }}" @selected(($filters['kecamatan_id'] ?? null) == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div data-searchable-control>
                <label for="filter_wilayah_id" class="mb-1.5 block text-xs font-bold text-slate-600">Desa/Kelurahan</label>
                <input type="search" name="wilayah_search" value="{{ request('wilayah_search') }}" data-select-search aria-label="Cari desa atau kelurahan absensi" placeholder="Cari desa/kelurahan..." @disabled(! ($filters['kecamatan_id'] ?? null)) class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select id="filter_wilayah_id" name="wilayah_linmas_id" data-wilayah-select data-searchable-select data-selected-wilayah="{{ $filters['wilayah_linmas_id'] ?? '' }}" @disabled(! ($filters['kecamatan_id'] ?? null)) class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua wilayah</option>
                    @foreach ($wilayahOptions as $wilayah)
                        <option value="{{ $wilayah->id }}" @selected(($filters['wilayah_linmas_id'] ?? null) == $wilayah->id)>{{ $wilayah->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $wilayah->nama }}</option>
                    @endforeach
                </select>
                <p data-area-error role="status" class="mt-1 text-xs text-rose-700"></p>
            </div>
            <div>
                <label for="absensi_dari" class="mb-1.5 block text-xs font-bold text-slate-600">Dari tanggal</label>
                <input id="absensi_dari" type="date" name="dari" value="{{ $filters['dari'] ?? '' }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
            </div>
            <div>
                <label for="absensi_sampai" class="mb-1.5 block text-xs font-bold text-slate-600">Sampai tanggal</label>
                <input id="absensi_sampai" type="date" name="sampai" value="{{ $filters['sampai'] ?? '' }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
            </div>
            <div>
                <label for="jenis_absensi_filter" class="mb-1.5 block text-xs font-bold text-slate-600">Jenis absensi</label>
                <select id="jenis_absensi_filter" name="jenis_absensi" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm">
                    <option value="">Semua jenis</option>
                    <option value="masuk" @selected(($filters['jenis_absensi'] ?? null) === 'masuk')>Masuk</option>
                    <option value="pulang" @selected(($filters['jenis_absensi'] ?? null) === 'pulang')>Pulang</option>
                    <option value="patroli" @selected(($filters['jenis_absensi'] ?? null) === 'patroli')>Patroli</option>
                </select>
            </div>
            <div>
                <label for="absensi-nama" class="mb-1.5 block text-xs font-bold text-slate-600">Nama personel</label>
                <input id="absensi-nama" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama personel..." class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm">
            </div>
            <div class="flex items-end gap-2">
                <button class="flex-1 rounded-lg bg-blue-950 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-900"><i class="fa-solid fa-filter mr-1"></i>Filter</button>
                <a href="{{ route('admin.absensi-linmas.index') }}" class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-semibold text-slate-600 hover:bg-white" aria-label="Hapus filter"><i class="fa-solid fa-xmark"></i></a>
            </div>
            @foreach (['qr_kecamatan_id', 'qr_wilayah_id', 'qr_kecamatan_search', 'qr_wilayah_search'] as $preservedFilter)
                <input type="hidden" name="{{ $preservedFilter }}" value="{{ $filters[$preservedFilter] ?? '' }}">
            @endforeach
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Nama personel</th><th class="px-4 py-3">Kecamatan</th><th class="px-4 py-3">Desa/Kelurahan</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Catatan lokasi</th><th class="px-4 py-3">Bukti</th><th class="px-4 py-3">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($absensi as $record)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $record->waktu_absen->timezone(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->format('d/m/Y H:i:s') }} WIB</td>
                            <td class="px-4 py-3 font-semibold text-blue-950">{{ $record->nama_personel }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $record->kecamatan->nama }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $record->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $record->wilayahLinmas->nama }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ ['masuk' => 'bg-emerald-100 text-emerald-800', 'pulang' => 'bg-slate-100 text-slate-700', 'patroli' => 'bg-blue-100 text-blue-800'][$record->jenis_absensi] }}">{{ ['masuk' => 'Masuk', 'pulang' => 'Pulang', 'patroli' => 'Patroli'][$record->jenis_absensi] }}</span></td>
                            <td class="max-w-xs px-4 py-3 text-slate-600">{{ $record->catatan_lokasi ?: '—' }}</td>
                            <td class="px-4 py-3">@if ($record->foto_bukti)<a href="{{ route('admin.absensi-linmas.photo', $record) }}" class="font-semibold text-blue-900 hover:text-emerald-700"><i class="fa-solid fa-download mr-1"></i>Unduh</a>@else<span class="text-slate-400">—</span>@endif</td>
                            <td class="px-4 py-3">
                                @if (in_array($record->id, $openMasukIds, true))
                                    <form method="POST" action="{{ route('admin.absensi-linmas.mark-pulang', $record) }}" onsubmit="return confirm('Jenis dan waktu pada catatan ini akan diganti menjadi Pulang. Riwayat Masuk tidak disimpan terpisah. Lanjutkan?')">
                                        @csrf
                                        <button class="whitespace-nowrap rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100">Tandai Pulang</button>
                                    </form>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">Belum ada catatan absensi yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4 border-t border-slate-100 pt-4">{{ $absensi->links() }}</div>
    </section>
    @include('shared.linmas-area-select')
    @if ($qrUrl)
        @pushOnce('scripts')
            <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
            <script>
                const qrContainer = document.getElementById('wilayah-qr-code');
                const qrError = document.querySelector('[data-qr-error]');
                const downloadQr = document.getElementById('download-qr');

                if (typeof QRCode === 'undefined') {
                    qrError.textContent = 'Generator QR tidak dapat dimuat. Periksa koneksi internet atau coba muat ulang halaman.';
                    downloadQr.disabled = true;
                } else {
                    new QRCode(qrContainer, {
                        text: qrContainer.dataset.qrUrl,
                        width: 256,
                        height: 256,
                        correctLevel: QRCode.CorrectLevel.H,
                    });
                }

                downloadQr.addEventListener('click', () => {
                    const canvas = qrContainer.querySelector('canvas');
                    if (!canvas) {
                        qrError.textContent = 'QR belum siap diunduh. Muat ulang halaman dan coba kembali.';
                        return;
                    }

                    const link = document.createElement('a');
                    link.download = 'qr-absensi-linmas.png';
                    link.href = canvas.toDataURL('image/png');
                    link.click();
                });
            </script>
        @endPushOnce
        @pushOnce('styles')
            <style>
                @media print {
                    body * { visibility: hidden !important; }
                    .qr-print-area, .qr-print-area * { visibility: visible !important; }
                    .qr-print-area { position: absolute; inset: 0; border: 0; box-shadow: none; }
                    .no-print { display: none !important; }
                }
            </style>
        @endPushOnce
    @endif
@endsection
