<script>
    (function () {
        const root = document.documentElement;
        const buttons = document.querySelectorAll('[data-theme-toggle]');
        const labels = {
            dark: @json(__('ui.common.dark_mode')),
            light: @json(__('ui.common.light_mode')),
        };

        const apply = function (theme) {
            const dark = theme === 'dark';

            if (dark) {
                root.setAttribute('data-theme', 'dark');
            } else {
                root.removeAttribute('data-theme');
            }

            buttons.forEach(function (button) {
                button.setAttribute('aria-pressed', dark ? 'true' : 'false');
                button.setAttribute('aria-label', dark ? labels.light : labels.dark);
                button.setAttribute('title', dark ? labels.light : labels.dark);
            });
        };

        apply(root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                const next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';

                apply(next);

                try {
                    localStorage.setItem('luxury-showroom-theme', next);
                } catch (e) {
                    // Ignore storage failures; the current page still switches.
                }
            });
        });
    })();
</script>
