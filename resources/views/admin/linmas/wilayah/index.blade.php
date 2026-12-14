@extends('layouts.admin')

@section('title', 'Data Wilayah Linmas')

@section('content')
    <div class="mb-6">
        <p class="text-sm font-bold uppercase tracking-widest text-emerald-700">Master wilayah</p>
        <h1 class="mt-1 text-3xl font-extrabold text-blue-950">Data desa dan kelurahan</h1>
        <p class="mt-2 text-sm text-slate-600">Perbarui nama wilayah dan koordinat pusat peta.</p>
    </div>

    @can('manage-users')
        <section class="unified-registration-qr-print-area mb-6 rounded-2xl border border-violet-200 bg-white p-4 shadow-sm sm:p-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-sm font-bold uppercase tracking-widest text-violet-700">Pendaftaran seluruh wilayah</p>
                    <h2 class="mt-1 text-xl font-extrabold text-blue-950">QR Code Pendaftaran Terpadu</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-600">Satu link untuk semua calon personel. Pendaftar memilih Kecamatan dan Desa/Kelurahan sendiri pada formulir.</p>
                </div>
                @unless ($unifiedRegistrationTokenActive)
                    <form method="POST" action="{{ route('admin.linmas-registration-token.store') }}" class="no-print">
                        @csrf
                        <button class="whitespace-nowrap rounded-xl bg-violet-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-violet-800">Buat Token Terpadu</button>
                    </form>
                @endunless
            </div>

            @if ($unifiedRegistrationTokenActive)
                @if ($unifiedRegistrationLink)
                    <div class="mt-5 grid gap-5 sm:grid-cols-[280px_1fr] sm:items-center">
                        <div id="unified-registration-qr" data-qr-url="{{ $unifiedRegistrationLink }}" class="mx-auto min-h-[280px] w-[280px] rounded-xl bg-white p-3" aria-label="QR Code pendaftaran Linmas terpadu"></div>
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-widest text-violet-700">Link aktif</p>
                            <h3 class="mt-1 text-lg font-extrabold text-blue-950">Pendaftaran Linmas Terpadu</h3>
                            <p class="mt-2 break-all rounded-lg bg-slate-50 p-3 text-xs text-slate-700">{{ $unifiedRegistrationLink }}</p>
                            <p data-unified-qr-error role="status" class="mt-2 text-sm text-rose-700"></p>
                            <div class="no-print mt-4 flex flex-wrap gap-2">
                                <input id="unified-registration-link" type="text" readonly value="{{ $unifiedRegistrationLink }}" class="min-w-[220px] flex-1 rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-xs text-slate-700">
                                <button type="button" data-copy-link-target="unified-registration-link" data-copy-status-target="unified-registration-link-status" class="rounded-xl border border-violet-700 px-4 py-2.5 text-sm font-bold text-violet-900 hover:bg-violet-50">Salin Link</button>
                                <button id="download-unified-registration-qr" type="button" class="rounded-xl bg-violet-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-violet-800">Unduh QR</button>
                                <button type="button" onclick="window.print()" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">Cetak QR</button>
                                <form method="POST" action="{{ route('admin.linmas-registration-token.replace') }}" onsubmit="return confirm('Ganti token pendaftaran terpadu? Link dan QR lama akan langsung tidak berlaku.')">
                                    @csrf
                                    <button class="rounded-xl border border-rose-700 px-4 py-2.5 text-sm font-bold text-rose-800 hover:bg-rose-50">Ganti Token Terpadu</button>
                                </form>
                            </div>
                            <p id="unified-registration-link-status" aria-live="polite" class="no-print mt-2 text-xs text-emerald-800"></p>
                        </div>
                    </div>
                @else
                    <p role="alert" class="mt-4 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Token tercatat aktif, tetapi link QR tidak dapat ditampilkan. Gunakan Ganti Token Terpadu untuk menerbitkan link baru.</p>
                    <form method="POST" action="{{ route('admin.linmas-registration-token.replace') }}" class="no-print mt-3" onsubmit="return confirm('Ganti token pendaftaran terpadu? Link dan QR lama akan langsung tidak berlaku.')">
                        @csrf
                        <button class="rounded-xl border border-rose-700 px-4 py-2.5 text-sm font-bold text-rose-800 hover:bg-rose-50">Ganti Token Terpadu</button>
                    </form>
                @endif
            @endif
        </section>
    @endcan

    <form method="GET" action="{{ route('admin.wilayah-linmas.index') }}" class="mb-5 grid gap-3 rounded-2xl bg-white p-4 shadow-sm sm:grid-cols-[1fr_1fr_auto]">
        <div data-searchable-control>
            <label for="wilayah-kecamatan-search" class="sr-only">Cari kecamatan</label>
            <input id="wilayah-kecamatan-search" type="search" name="kecamatan_search" value="{{ request('kecamatan_search') }}" data-select-search placeholder="Cari kecamatan..." class="mb-2 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="kecamatan_id" data-searchable-select class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm">
                <option value="">Semua kecamatan</option>
                @foreach ($kecamatans as $kecamatan)
                    <option value="{{ $kecamatan->id }}" @selected(request('kecamatan_id') == $kecamatan->id)>{{ $kecamatan->nama }}</option>
                @endforeach
            </select>
        </div>
        <input name="q" value="{{ request('q') }}" placeholder="Cari nama desa/kelurahan" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm">
        <button class="rounded-xl bg-blue-950 px-5 py-2.5 text-sm font-bold text-white"><i class="fa-solid fa-filter mr-2"></i>Filter</button>
    </form>

    <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] table-fixed text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="w-[18%] px-3 py-4">Kecamatan</th>
                        <th class="w-[11%] px-3 py-4">Jenis</th>
                        <th class="w-[19%] px-3 py-4">Nama wilayah</th>
                        <th class="w-[10%] px-3 py-4">Personel</th>
                        <th class="w-[27%] px-3 py-4">Koordinat peta</th>
                        <th class="sticky right-0 z-20 w-[15%] bg-slate-50 px-3 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($wilayah as $item)
                        <tr>
                            <td class="px-3 py-4">{{ $item->kecamatan->nama }}</td>
                            <td class="px-3 py-4">{{ $item->jenis === 'desa' ? 'Desa' : 'Kelurahan' }}</td>
                            <td class="break-words px-3 py-4 font-semibold">{{ $item->nama }}</td>
                            <td class="px-3 py-4">{{ $item->personel_linmas_count }}</td>
                            <td class="px-3 py-4">
                                @if ($item->latitude !== null && $item->longitude !== null)
                                    <span class="inline-flex whitespace-nowrap rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800">Siap di Peta</span>
                                    <p class="mt-1 whitespace-nowrap font-mono text-xs text-slate-600">{{ number_format($item->latitude, 4, '.', '') }}, {{ number_format($item->longitude, 4, '.', '') }}</p>
                                @else
                                    <span class="inline-flex whitespace-nowrap rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-900">Belum Diatur</span>
                                @endif
                            </td>
                            <td class="sticky right-0 z-10 whitespace-nowrap bg-white px-3 py-4 text-right">
                                <a href="{{ route('admin.wilayah-linmas.edit', $item) }}" class="inline-flex items-center gap-1 font-bold text-blue-900 hover:text-emerald-700">Ubah <i class="fa-solid fa-arrow-right"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-12 text-center text-slate-500">Data wilayah tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-5 py-4">{{ $wilayah->links() }}</div>
    </div>
    @include('shared.linmas-area-select')
    @pushOnce('scripts')
        @if ($unifiedRegistrationLink)
            <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        @endif
        <script>
            async function copyRegistrationLink(input, status) {
                try {
                    await navigator.clipboard.writeText(input.value);
                    status.textContent = 'Link berhasil disalin.';
                } catch {
                    input.focus();
                    input.select();
                    status.textContent = 'Link sudah dipilih. Tekan Ctrl+C untuk menyalinnya.';
                }
            }

            document.querySelectorAll('[data-copy-link-target]').forEach((button) => {
                button.addEventListener('click', () => {
                    const input = document.getElementById(button.dataset.copyLinkTarget);
                    const status = document.getElementById(button.dataset.copyStatusTarget);
                    if (input && status) {
                        copyRegistrationLink(input, status);
                    }
                });
            });

            const unifiedQrContainer = document.querySelector('#unified-registration-qr');
            const unifiedQrError = document.querySelector('[data-unified-qr-error]');
            const downloadUnifiedQr = document.querySelector('#download-unified-registration-qr');

            if (unifiedQrContainer && unifiedQrError && downloadUnifiedQr) {
                if (typeof QRCode === 'undefined') {
                    unifiedQrError.textContent = 'Generator QR tidak dapat dimuat. Periksa koneksi internet atau muat ulang halaman.';
                    downloadUnifiedQr.disabled = true;
                } else {
                    new QRCode(unifiedQrContainer, {
                        text: unifiedQrContainer.dataset.qrUrl,
                        width: 256,
                        height: 256,
                        correctLevel: QRCode.CorrectLevel.H,
                    });
                }

                downloadUnifiedQr.addEventListener('click', () => {
                    const canvas = unifiedQrContainer.querySelector('canvas');
                    if (!canvas) {
                        unifiedQrError.textContent = 'QR belum siap diunduh. Muat ulang halaman dan coba kembali.';
                        return;
                    }

                    const downloadLink = document.createElement('a');
                    downloadLink.download = 'qr-pendaftaran-linmas-terpadu.png';
                    downloadLink.href = canvas.toDataURL('image/png');
                    downloadLink.click();
                });
            }
        </script>
    @endPushOnce
    @pushOnce('styles')
        <style>
            @media print {
                body * { visibility: hidden !important; }
                .unified-registration-qr-print-area, .unified-registration-qr-print-area * { visibility: visible !important; }
                .unified-registration-qr-print-area { position: absolute; inset: 0; border: 0; box-shadow: none; }
                .unified-registration-qr-print-area .no-print { display: none !important; }
            }
        </style>
    @endPushOnce
@endsection
