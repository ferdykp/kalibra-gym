<!DOCTYPE html>
<html lang="id" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0E0D0B">
        <script src="/theme.js"></script>
        <title>@yield('title') · Kalibra</title>
        <link href="https://fonts.bunny.net/css?family=barlow:400,500,600,700|barlow-condensed:600,700,800,800i&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css'])
    </head>
    <body class="font-sans">
        <main class="flex min-h-[100dvh] flex-col items-center justify-center px-6 text-center">
            <a href="/"><x-brand /></a>
            <p class="display num mt-10 text-8xl text-brand-300/80">@yield('code')</p>
            <h1 class="display mt-2 text-4xl">@yield('title')</h1>
            <p class="mt-3 max-w-md leading-relaxed text-gray-400">@yield('message')</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @yield('actions')
                <a href="{{ url('/beranda') }}" class="btn-primary">Ke Beranda</a>
            </div>
        </main>
    </body>
</html>
