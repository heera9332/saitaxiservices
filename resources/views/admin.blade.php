<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Sai Taxi Services') }} — Admin Panel</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

    @viteReactRefresh
    @vite(['resources/admin/src/index.css', 'resources/admin/src/main.tsx'])

    <style id="admin-theme-vars">{!! $adminThemeCss !!}</style>
    <script>
        (function () {
            try {
                var storedMode = localStorage.getItem('sai-taxi-admin-mode');
                var defaultMode = @json($adminTheme['mode'] ?? 'light');
                var mode = storedMode || defaultMode;
                var isDark = mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                if (isDark) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body class="min-h-screen bg-background text-foreground antialiased">
    <div id="admin-root" data-initial-theme='@json($adminTheme)' data-app-name="{{ config('app.name', 'Sai Taxi Services') }}"></div>
</body>
</html>
