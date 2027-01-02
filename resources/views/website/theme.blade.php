<style id="website-theme-vars">{!! $websiteThemeCss !!}</style>
<script>
    (function () {
        try {
            var storedMode = localStorage.getItem('sai-taxi-website-mode');
            var defaultMode = @json($websiteTheme['mode'] ?? 'light');
            var mode = storedMode || defaultMode;
            var isDark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            if (isDark) {
                document.documentElement.classList.add('dark');
            }
        } catch (e) {}
    })();
</script>
