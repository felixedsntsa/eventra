<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" type="image/png" sizes="16x16" href="/images/favicon/eventra-icon-indigo-16x16.png" media="(prefers-color-scheme: light)">
        <link rel="icon" type="image/png" sizes="16x16" href="/images/favicon/eventra-icon-white-16x16.png" media="(prefers-color-scheme: dark)">
        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx'])
        <x-inertia::head />
    </head>
    <body class="antialiased">
        <x-inertia::app />
    </body>
</html>
