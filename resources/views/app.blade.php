<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#4070b3">
        <link rel="icon" href="/favicon.ico" sizes="32x32">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <meta property="og:site_name" content="Magang Jaya Intero">
        <meta property="og:locale" content="id_ID">
        @include('partials.seo', ['seo' => $seo ?? null])

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <x-inertia::head>
            <title>{{ isset($seo) ? $seo->fullTitle() : config('app.name') }}</title>
        </x-inertia::head>
    </head>
    <body class="bg-white font-sans text-ink antialiased">
        <x-inertia::app />
    </body>
</html>
