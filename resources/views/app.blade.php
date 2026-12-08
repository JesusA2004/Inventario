<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"  @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        {{-- SEO / metadata --}}
        @php
            $seoTitle = 'Inventario · MR. LANA';
            $seoDescription = 'Activos, etiquetas QR, fotos y rondas de revisión del equipo de cómputo de MR. LANA, en un solo lugar.';
            $seoImage = asset('og-image.png').'?v=2';
        @endphp
        <meta name="description" content="{{ $seoDescription }}">
        <meta name="robots" content="noindex, nofollow">
        <meta name="theme-color" content="#f5f8fd" media="(prefers-color-scheme: light)">
        <meta name="theme-color" content="#0b1428" media="(prefers-color-scheme: dark)">
        <meta name="color-scheme" content="light dark">
        <link rel="manifest" href="/manifest.webmanifest">
        <meta name="application-name" content="Inventario">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="Inventario">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">

        {{-- Vista previa al compartir el enlace (WhatsApp, Facebook, Teams, X) --}}
        <meta property="og:type" content="website">
        <meta property="og:locale" content="es_MX">
        <meta property="og:site_name" content="Inventario MR. LANA">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:title" content="{{ $seoTitle }}">
        <meta property="og:description" content="{{ $seoDescription }}">
        <meta property="og:image" content="{{ $seoImage }}">
        <meta property="og:image:secure_url" content="{{ $seoImage }}">
        <meta property="og:image:type" content="image/png">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="Inventario MR. LANA: etiqueta con código QR de un equipo">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $seoTitle }}">
        <meta name="twitter:description" content="{{ $seoDescription }}">
        <meta name="twitter:image" content="{{ $seoImage }}">
        <link rel="canonical" href="{{ url()->current() }}">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #f5f8fd;
            }

            html.dark {
                background-color: #0b1428;
            }
        </style>

        <link rel="icon" href="/favicon.ico?v=2" sizes="48x48">
        <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=2">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
