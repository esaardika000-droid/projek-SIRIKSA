<div class="grid gap-6 rounded-3xl border border-violet-200 bg-white p-5 shadow-sm sm:p-7 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
    <div>
        <p class="text-sm font-bold uppercase tracking-widest text-violet-700">Pendaftaran terbuka</p>
        <h2 class="mt-2 text-2xl font-extrabold text-blue-950">Pendaftaran Anggota Linmas</h2>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Daftarkan diri melalui formulir terpadu. Pilih kecamatan dan desa/kelurahan tempat bertugas; pendaftaran akan menunggu verifikasi admin sebelum personel diaktifkan.</p>

        @if ($unifiedRegistrationUrl)
            <a href="{{ $unifiedRegistrationUrl }}" class="mt-5 inline-flex items-center rounded-xl bg-violet-700 px-5 py-3 font-bold text-white hover:bg-violet-800">
                <i class="fa-solid fa-arrow-up-right-from-square mr-2"></i>Buka Formulir Pendaftaran
            </a>
            <p class="mt-3 text-xs text-slate-500">Buka formulir langsung jika Anda mengakses halaman ini dari ponsel.</p>
        @elseif ($unifiedRegistrationTokenActive)
            <p role="alert" class="mt-5 rounded-xl bg-amber-50 p-4 text-sm leading-6 text-amber-900">Link pendaftaran aktif belum dapat ditampilkan. Silakan hubungi admin untuk mengganti Token Terpadu.</p>
        @else
            <p role="status" class="mt-5 rounded-xl bg-violet-50 p-4 text-sm leading-6 text-violet-900">Pendaftaran online belum dibuka. Admin perlu membuat Token Terpadu di Panel Admin terlebih dahulu.</p>
        @endif
    </div>

    @if ($unifiedRegistrationUrl)
        <div class="mx-auto w-fit rounded-2xl border border-violet-100 bg-white p-3 text-center">
            <div id="unified-registration-qr-public" data-qr-url="{{ $unifiedRegistrationUrl }}" role="img" aria-label="QR Code untuk pendaftaran Anggota Linmas terpadu" class="flex min-h-[224px] min-w-[224px] items-center justify-center rounded-xl bg-white"></div>
            <p data-public-registration-qr-error role="status" class="mt-2 max-w-56 text-xs text-rose-700"></p>
            <noscript><p class="mt-2 max-w-56 text-xs text-slate-500">QR membutuhkan JavaScript. Gunakan tombol Buka Formulir Pendaftaran.</p></noscript>
        </div>
    @else
        <div aria-hidden="true" class="mx-auto flex h-48 w-48 flex-col items-center justify-center rounded-2xl border-2 border-dashed border-violet-200 bg-violet-50 text-violet-400 sm:h-56 sm:w-56">
            <i class="fa-solid fa-qrcode text-5xl"></i>
            <span class="mt-3 text-center text-xs font-semibold">QR akan tersedia setelah token dibuat</span>
        </div>
    @endif
</div>

@if ($unifiedRegistrationUrl)
    @pushOnce('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
        <script>
            const publicRegistrationQr = document.querySelector('#unified-registration-qr-public');
            const publicRegistrationQrError = document.querySelector('[data-public-registration-qr-error]');

            if (publicRegistrationQr && publicRegistrationQrError) {
                if (typeof QRCode === 'undefined') {
                    publicRegistrationQrError.textContent = 'Generator QR tidak dapat dimuat. Periksa koneksi internet atau gunakan tombol Buka Formulir Pendaftaran.';
                } else {
                    new QRCode(publicRegistrationQr, {
                        text: publicRegistrationQr.dataset.qrUrl,
                        width: 224,
                        height: 224,
                        correctLevel: QRCode.CorrectLevel.H,
                    });
                }
            }
        </script>
    @endPushOnce
@endif
