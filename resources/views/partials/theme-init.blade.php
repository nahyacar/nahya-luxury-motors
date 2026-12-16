<script>
    (function () {
        try {
            if (localStorage.getItem('luxury-showroom-theme') === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        } catch (e) {
            // Storage can be unavailable in private mode; the light theme is the fallback.
        }
    })();
</script>
