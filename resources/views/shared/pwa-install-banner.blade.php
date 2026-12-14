<aside
    data-pwa-install-banner
    data-service-worker-url="{{ asset('sw.js') }}"
    class="fixed inset-x-4 bottom-4 z-50 hidden rounded-2xl border border-slate-200 bg-white p-4 shadow-xl sm:left-auto sm:right-6 sm:max-w-md"
    role="dialog"
    aria-label="Pasang aplikasi SIRIKSA"
>
    <div class="flex items-start gap-3">
        <img src="{{ asset('images/siriksa-icon-192.png') }}" alt="" class="h-12 w-12 rounded-xl">
        <div class="min-w-0 flex-1">
            <p class="font-extrabold text-blue-950">Pasang SIRIKSA</p>
            <p class="mt-1 text-sm leading-5 text-slate-600">Tambahkan aplikasi layanan masyarakat ini ke perangkat Anda.</p>
        </div>
        <button type="button" data-pwa-dismiss class="rounded-lg px-2 py-1 text-slate-500 hover:bg-slate-100" aria-label="Nanti">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <p data-pwa-install-error class="mt-3 hidden text-sm text-rose-700" role="status">Pemasangan tidak dapat dimulai. Coba melalui menu browser.</p>
    <button type="button" data-pwa-install class="mt-4 w-full rounded-xl bg-blue-950 px-4 py-2.5 text-sm font-bold text-white hover:bg-blue-900">
        <i class="fa-solid fa-download mr-2"></i>Pasang aplikasi
    </button>
</aside>

@pushOnce('scripts')
    <script>
        const pwaBanner = document.querySelector('[data-pwa-install-banner]');
        const pwaInstallButton = pwaBanner.querySelector('[data-pwa-install]');
        const pwaDismissButton = pwaBanner.querySelector('[data-pwa-dismiss]');
        const pwaInstallError = pwaBanner.querySelector('[data-pwa-install-error]');
        let deferredPwaPrompt = null;

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register(pwaBanner.dataset.serviceWorkerUrl)
                    .catch((error) => console.error('SIRIKSA service worker registration failed.', error));
            });
        }

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredPwaPrompt = event;
            if (sessionStorage.getItem('siriksa-install-dismissed') !== '1') {
                pwaBanner.classList.remove('hidden');
            }
        });

        pwaInstallButton.addEventListener('click', async () => {
            if (!deferredPwaPrompt) {
                return;
            }

            try {
                await deferredPwaPrompt.prompt();
                await deferredPwaPrompt.userChoice;
                pwaBanner.classList.add('hidden');
            } catch (error) {
                console.error('SIRIKSA installation prompt failed.', error);
                pwaInstallError.classList.remove('hidden');
            } finally {
                deferredPwaPrompt = null;
            }
        });

        pwaDismissButton.addEventListener('click', () => {
            sessionStorage.setItem('siriksa-install-dismissed', '1');
            pwaBanner.classList.add('hidden');
        });

        window.addEventListener('appinstalled', () => pwaBanner.classList.add('hidden'));
    </script>
@endPushOnce
