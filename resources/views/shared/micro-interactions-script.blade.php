<script>
    (() => {
        const progress = document.querySelector('[data-page-progress]');
        const progressFill = document.querySelector('[data-page-progress-fill]');
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let progressTimer;
        let progressWidth = 0;

        const startProgress = () => {
            if (!progress || !progressFill || progress.dataset.active === 'true') {
                return;
            }

            progress.dataset.active = 'true';
            progressWidth = reducedMotion.matches ? 100 : 10;
            progressFill.style.width = `${progressWidth}%`;

            if (reducedMotion.matches) {
                return;
            }

            progressTimer = window.setInterval(() => {
                progressWidth = Math.min(progressWidth + Math.max(1, (88 - progressWidth) * 0.08), 88);
                progressFill.style.width = `${progressWidth}%`;

                if (progressWidth >= 88) {
                    window.clearInterval(progressTimer);
                }
            }, 180);
        };

        const resetProgress = () => {
            if (!progress || !progressFill || progress.dataset.active !== 'true') {
                return;
            }

            window.clearInterval(progressTimer);
            progressFill.style.width = '100%';
            window.setTimeout(() => {
                progress.dataset.active = 'false';
                progressFill.style.width = '0%';
            }, 120);
        };

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element) || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            const link = event.target.closest('a[href]');
            if (!link || link.hasAttribute('download') || (link.target && link.target.toLowerCase() !== '_self')) {
                return;
            }

            const destination = new URL(link.href, window.location.href);
            if (destination.origin !== window.location.origin || (destination.pathname === window.location.pathname && destination.search === window.location.search)) {
                return;
            }

            startProgress();
        });

        document.addEventListener('submit', (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.method.toLowerCase() === 'dialog') {
                return;
            }

            const target = event.submitter?.formTarget || form.target;
            if (target && target.toLowerCase() !== '_self') {
                return;
            }

            if (form.matches('[data-disable-on-submit]')) {
                form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]')
                    .forEach((button) => {
                        button.disabled = true;
                        button.setAttribute('aria-busy', 'true');
                    });
            }

            if (new URL(form.action, window.location.href).origin === window.location.origin) {
                startProgress();
            }
        });

        document.querySelectorAll('[data-character-counter]').forEach((field) => {
            const counter = document.getElementById(field.dataset.characterCounter);
            const maximum = field.maxLength;

            if (!counter || maximum < 1) {
                console.error('Penghitung karakter memerlukan elemen penghitung dan maxlength yang valid.', field);
                return;
            }

            const updateCounter = () => {
                const length = field.value.length;
                const ratio = length / maximum;

                counter.textContent = new Intl.NumberFormat('id-ID').format(length);
                counter.dataset.counterState = ratio >= 0.95 ? 'limit' : ratio >= 0.8 ? 'warning' : 'normal';
            };

            field.addEventListener('input', updateCounter);
            updateCounter();
        });

        window.addEventListener('pageshow', resetProgress);
    })();
</script>
