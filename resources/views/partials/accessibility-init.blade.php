<script>
    (function () {
        try {
            var root = document.documentElement;
            var saved = JSON.parse(localStorage.getItem('luxury-showroom-a11y') || '{}');

            if (saved.contrast) root.classList.add('a11y-contrast');
            if (saved.grayscale) root.classList.add('a11y-grayscale');
            if (saved.readable) root.classList.add('a11y-readable');
            if (saved.links) root.classList.add('a11y-links');
            if (saved.no_motion) root.classList.add('a11y-no-motion');
            if (saved.big_cursor) root.classList.add('a11y-big-cursor');

            if (saved.font && saved.font !== 100) {
                root.style.setProperty('--a11y-font-scale', saved.font / 100);
                root.setAttribute('data-a11y-font', '1');
            }
        } catch (e) {
            // Ignore unavailable storage.
        }
    })();
</script>
