<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>@include('layouts.partials.head', ['title' => $attributes->get('title')])</head>
    <body class="font-sans">
        <div class="min-h-[100dvh] lg:grid lg:h-screen lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:overflow-hidden">
            {{-- Panel merek (desktop) --}}
            <aside class="relative hidden overflow-hidden border-r hairline lg:flex lg:h-screen lg:flex-col lg:justify-between lg:gap-8 lg:p-12 xl:p-16">
                <div class="pointer-events-none absolute inset-0">
                    <div class="absolute -left-32 top-1/4 h-[34rem] w-[34rem] rounded-full bg-brand-400/[.12] blur-[110px]"></div>
                    <svg class="absolute -right-24 -top-24 h-[36rem] w-[36rem] text-brand-300/[.12]" viewBox="0 0 400 400" fill="none" stroke="currentColor" stroke-width="1"><circle cx="200" cy="200" r="60"/><circle cx="200" cy="200" r="100"/><circle cx="200" cy="200" r="140"/><circle cx="200" cy="200" r="180"/><path d="M200 20v360M20 200h360" stroke-dasharray="2 6"/></svg>
                </div>
                <a href="/" class="relative"><x-brand size="lg" /></a>
                <div class="relative max-w-xl">
                    <p class="eyebrow">{{ __('brand.eyebrow') }}</p>
                    <h2 class="display mt-4 text-5xl leading-[.98] xl:text-6xl [@media(max-height:760px)]:!text-4xl">{{ __('brand.headline_1') }} <span class="italic text-brand-200">{{ __('brand.headline_2') }}</span></h2>
                    <p class="mt-4 max-w-md text-base leading-relaxed text-gray-300 xl:text-lg [@media(max-height:760px)]:hidden">{{ __('brand.sub') }}</p>
                    <ul class="mt-8 space-y-4 [@media(max-height:820px)]:hidden">
                        @foreach (__('brand.points') as [$t, $d])
                            <li class="flex gap-4">
                                <span class="mt-1 grid h-6 w-6 shrink-0 place-items-center rounded-full border border-brand-300/40 text-brand-200"><svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path d="M7.7 13.3 4.4 10l-1.1 1.1 4.4 4.4 9-9-1.1-1.1z"/></svg></span>
                                <span><span class="block font-semibold">{{ $t }}</span><span class="text-sm text-gray-400">{{ $d }}</span></span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <p class="relative text-sm text-gray-500">{{ __('brand.footer') }}</p>
            </aside>

            <main class="flex min-h-[100dvh] flex-col items-center justify-center px-5 py-6 sm:px-10 lg:h-screen lg:overflow-y-auto lg:py-8 [@media(max-height:760px)]:py-3">
                <a href="/" class="mb-5 lg:hidden [@media(max-height:700px)]:mb-3"><x-brand /></a>
                <div class="w-full max-w-md">
                    {{ $slot }}
                </div>
                <p class="mt-6 text-xs text-gray-600 lg:hidden [@media(max-height:760px)]:hidden">{{ __('brand.footer') }}</p>
            </main>
        </div>
    </body>
</html>
