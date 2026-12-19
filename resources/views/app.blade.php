<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <meta name="theme-color" content="#f8fafc">
        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('eventra-theme')
                    var theme =
                        stored === 'light' || stored === 'dark'
                            ? stored
                            : window.matchMedia('(prefers-color-scheme: dark)').matches
                              ? 'dark'
                              : 'light'
                    document.documentElement.dataset.theme = theme
                    document.documentElement.style.colorScheme = theme
                    var meta = document.querySelector('meta[name="theme-color"]')

                    if (meta) {
                        meta.setAttribute('content', theme === 'dark' ? '#020617' : '#f8fafc')
                    }
                } catch (error) {
                    document.documentElement.dataset.theme = 'light'
                }
            })()
        </script>
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" sizes="16x16" href="/images/favicon/eventra-icon-indigo-16x16.png" media="(prefers-color-scheme: light)">
        <link rel="icon" type="image/png" sizes="16x16" href="/images/favicon/eventra-icon-white-16x16.png" media="(prefers-color-scheme: dark)">
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        <x-inertia::head />
    </head>
    <body class="min-h-screen bg-canvas text-ink antialiased">
        <x-inertia::app />
    </body>
</html>
