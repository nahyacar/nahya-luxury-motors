<script>
    (function () {
        try {
            if (localStorage.getItem('nahya-theme') === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        } catch (e) {
            // Storage can be unavailable in private mode; the light theme is the fallback.
        }
    })();
</script>
