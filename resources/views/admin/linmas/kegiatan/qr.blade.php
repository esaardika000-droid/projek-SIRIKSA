@extends('layouts.admin')

@section('title', 'QR Absensi Kegiatan Linmas')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.kegiatan-linmas.index') }}" class="text-sm font-semibold text-slate-500 hover:text-blue-900"><i class="fa-solid fa-arrow-left mr-1"></i>Kembali ke jadwal kegiatan</a>
        <h1 class="mt-3 text-3xl font-extrabold text-blue-950">QR Absensi Kegiatan</h1>
    </div>

    <section class="qr-print-area grid gap-6 rounded-2xl bg-white p-5 shadow-sm sm:grid-cols-[280px_1fr] sm:items-center sm:p-7">
        <div id="kegiatan-qr-code" data-qr-url="{{ $qrUrl }}" class="mx-auto min-h-[280px] w-[280px] rounded-xl bg-white p-3" aria-label="QR absensi {{ $kegiatan->nama }}"></div>
        <div class="no-print">
            <p class="text-xs font-bold uppercase tracking-widest text-emerald-700">Jadwal Linmas</p>
            <h2 class="mt-2 text-2xl font-extrabold text-blue-950">{{ $kegiatan->nama }}</h2>
            <p class="mt-2 text-sm text-slate-600">
                {{ $kegiatan->wilayahLinmas->jenis === 'desa' ? 'Desa' : 'Kelurahan' }} {{ $kegiatan->wilayahLinmas->nama }},
                Kecamatan {{ $kegiatan->wilayahLinmas->kecamatan->nama }}
            </p>
            <p class="mt-1 text-sm text-slate-600">{{ $kegiatan->waktu_kegiatan->timezone(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->format('d/m/Y H:i') }} WIB</p>
            <p class="mt-4 break-all rounded-lg bg-slate-50 p-3 text-xs text-slate-600">{{ $qrUrl }}</p>
            <p data-qr-error role="status" class="mt-3 text-sm text-rose-700"></p>
            <div class="mt-4 flex flex-wrap gap-2">
                <button id="download-activity-qr" type="button" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-700"><i class="fa-solid fa-download mr-2"></i>Unduh PNG</button>
                <button type="button" onclick="window.print()" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50"><i class="fa-solid fa-print mr-2"></i>Cetak QR</button>
                <a href="{{ route('admin.kegiatan-linmas.edit', $kegiatan) }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700 hover:bg-slate-50">Ubah jadwal</a>
            </div>
        </div>
    </section>

    <section class="mt-6 rounded-2xl bg-white p-5 shadow-sm sm:p-7">
        <h2 class="text-lg font-extrabold text-blue-950">Roster dan kehadiran</h2>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[520px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-4 py-3">Personel</th><th class="px-4 py-3">Jabatan/peran</th><th class="px-4 py-3">Kehadiran</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($kegiatan->personelLinmas as $personel)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-blue-950">{{ $personel->nama }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $personel->jabatan_peran }}</td>
                            <td class="px-4 py-3">
                                @if ($personel->pivot->hadir_at)
                                    <span class="font-semibold text-emerald-700">Hadir · {{ \Illuminate\Support\Carbon::parse($personel->pivot->hadir_at)->timezone(\App\Models\AbsensiLinmas::LOCAL_TIMEZONE)->format('d/m/Y H:i') }} WIB</span>
                                @else
                                    <span class="text-amber-700">Belum hadir</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @pushOnce('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script>
            const qrContainer = document.getElementById('kegiatan-qr-code');
            const qrError = document.querySelector('[data-qr-error]');
            const downloadQr = document.getElementById('download-activity-qr');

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
                link.download = 'qr-kegiatan-linmas.png';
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
@endsection
