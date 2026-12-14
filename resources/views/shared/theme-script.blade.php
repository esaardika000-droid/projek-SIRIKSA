<script>
    (() => {
        const storageKey = 'siriksa-theme';
        const root = document.documentElement;
        const systemTheme = () => window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        const updateButtons = () => {
            const isDark = root.classList.contains('dark');
            document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
                button.setAttribute('aria-pressed', String(isDark));
                button.setAttribute('aria-label', isDark ? 'Aktifkan tema terang' : 'Aktifkan tema gelap');
                const icon = button.querySelector('[data-theme-icon]');
                const label = button.querySelector('[data-theme-label]');

                if (icon) {
                    icon.classList.toggle('fa-moon', !isDark);
                    icon.classList.toggle('fa-sun', isDark);
                }
                if (label) {
                    label.textContent = isDark ? 'Terang' : 'Gelap';
                }
            });
        };
        const applyTheme = (theme) => {
            root.classList.toggle('dark', theme === 'dark');
            updateButtons();
        };
        let preference = null;

        try {
            preference = localStorage.getItem(storageKey);
        } catch (error) {
            console.error('Preferensi tema SIRIKSA tidak dapat dibaca dari localStorage.', error);
        }

        applyTheme(preference === 'dark' || preference === 'light' ? preference : systemTheme());
        document.addEventListener('DOMContentLoaded', updateButtons);
        document.addEventListener('click', (event) => {
            const button = event.target instanceof Element ? event.target.closest('[data-theme-toggle]') : null;
            if (!button) {
                return;
            }

            const nextTheme = root.classList.contains('dark') ? 'light' : 'dark';
            applyTheme(nextTheme);

            try {
                localStorage.setItem(storageKey, nextTheme);
            } catch (error) {
                console.error('Preferensi tema SIRIKSA tidak dapat disimpan ke localStorage.', error);
            }
        });
        window.addEventListener('storage', (event) => {
            if (event.key === storageKey) {
                applyTheme(event.newValue === 'dark' || event.newValue === 'light' ? event.newValue : systemTheme());
            }
        });
    })();
</script>
