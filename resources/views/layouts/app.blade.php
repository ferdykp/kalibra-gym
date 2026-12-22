<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="color-scheme" content="dark">
        <meta name="theme-color" content="#030712">

        <title>{{ config('app.name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="icon" type="image/png" href="/icons/icon-192.png">
        <link rel="apple-touch-icon" href="/icons/icon-192.png">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="GymPemula">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans">
        <div class="min-h-screen pb-20">
            @isset($header)
                <header class="sticky top-0 z-30 border-b border-white/5 bg-gray-950/80 backdrop-blur-xl pt-[env(safe-area-inset-top)]">
                    <div class="max-w-3xl mx-auto py-4 px-5">{{ $header }}</div>
                </header>
            @endisset

            <main class="max-w-3xl mx-auto px-5 py-6">
                {{ $slot }}
            </main>
        </div>

        @unless (isset($hideNav) && $hideNav)
            @php
                $items = [
                    ['dashboard', 'nav.home', 'M3 12l9-9 9 9M5 10v10h5v-6h4v6h5V10'],
                    ['program', 'nav.program', 'M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01'],
                    ['library', 'nav.library', 'M4 5a1 1 0 011-1h5a2 2 0 012 2v14a2 2 0 00-2-2H4V5zm16 0a1 1 0 00-1-1h-5a2 2 0 00-2 2v14a2 2 0 012-2h6V5z'],
                    ['progress', 'nav.progress', 'M4 19V5M4 19h16M8 15l3-4 3 2 4-6'],
                    ['profile.edit', 'nav.profile', 'M12 12a4 4 0 100-8 4 4 0 000 8zm-7 9a7 7 0 0114 0'],
                ];
            @endphp
            <nav class="fixed bottom-0 inset-x-0 z-40 border-t border-white/5 bg-gray-950/85 backdrop-blur-xl pb-[env(safe-area-inset-bottom)]" aria-label="Navigasi utama">
                <ul class="max-w-3xl mx-auto grid grid-cols-5">
                    @foreach ($items as [$route, $label, $icon])
                        @php $active = request()->routeIs($route); @endphp
                        <li>
                            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                               class="relative flex min-h-[56px] flex-col items-center justify-center gap-1 text-[11px] font-medium {{ $active ? 'text-brand-400' : 'text-gray-400 hover:text-gray-100' }}">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                                @if ($active)<span class="absolute top-0 h-0.5 w-8 rounded-full bg-brand-400"></span>@endif
                                {{ __($label) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endunless
    </body>
</html>
