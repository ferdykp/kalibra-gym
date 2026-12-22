@php
    $bare = isset($hideNav) && $hideNav;
    $items = [
        ['dashboard', 'nav.home', 'M3 11.5 12 4l9 7.5M5.5 10v9.5h4.5v-5h4v5h4.5V10'],
        ['program', 'nav.program', 'M8 6.5h12M8 12h12M8 17.5h12M4 6.5h.01M4 12h.01M4 17.5h.01'],
        ['progress', 'nav.progress', 'M4 19.5V5M4 19.5h16M8 15l3.5-4.5 3 2.5L19 7'],
        ['profile.edit', 'nav.profile', 'M12 12.5a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7.5 8a7.5 7.5 0 0 1 15 0'],
    ];
    $library = ['library', 'nav.library', 'M4 5.5A1.5 1.5 0 0 1 5.5 4H10a2 2 0 0 1 2 2v13.5a2 2 0 0 0-2-2H4V5.5Zm16 0A1.5 1.5 0 0 0 18.5 4H14a2 2 0 0 0-2 2v13.5a2 2 0 0 1 2-2h6V5.5Z'];
    // HP: Profile pindah ke pojok kanan atas, tab bawah = Home · Program · Library · Progress
    $mobileItems = [$items[0], $items[1], $library, $items[2]];
    $isActive = fn ($route) => request()->routeIs(...match ($route) { 'dashboard' => ['dashboard'], 'program' => ['program*', 'routines*'], default => [explode('.', $route)[0].'*'] });
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>@include('layouts.partials.head', ['title' => $attributes->get('title')])</head>
    <body class="font-sans">
        <div class="nav-progress" aria-hidden="true"></div>
        @php $flash = session('status'); @endphp
        @if (is_string($flash) && ! in_array($flash, ['profile-updated', 'password-updated', 'verification-link-sent'], true))
            <div x-data="{ open: true }" x-init="setTimeout(() => open = false, 4500)" x-show="open" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 -translate-y-3" x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="opacity-0 -translate-y-3"
                 class="fixed inset-x-0 top-[calc(.75rem+env(safe-area-inset-top))] z-[60] flex justify-center px-4 lg:pl-72" role="status">
                <button type="button" @click="open = false" class="glass flex max-w-md items-center gap-3 rounded-2xl border px-4 py-3 text-left text-sm text-gray-100 shadow-soft">
                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand-400 text-gray-950"><svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M7.7 13.3 4.4 10l-1.1 1.1 4.4 4.4 9-9-1.1-1.1z"/></svg></span>
                    <span>{{ $flash }}</span>
                </button>
            </div>
        @endif
        @if ($bare)
            {{ $slot }}
        @else
            {{-- Sidebar: layar lebar --}}
            <aside style="view-transition-name: sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-72 flex-col border-r hairline bg-gray-950 px-5 py-7 lg:flex">
                <a href="{{ route('dashboard') }}" class="px-2"><x-brand /></a>
                <nav class="mt-10 space-y-1.5" aria-label="{{ __('nav.main') }}">
                    @foreach ($items as [$route, $label, $icon])
                        <a href="{{ route($route) }}" class="nav-link {{ $isActive($route) ? 'nav-link-active' : '' }}" @if ($isActive($route)) aria-current="page" @endif>
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                            {{ __($label) }}
                        </a>
                    @endforeach
                    <p class="px-3.5 pb-1 pt-6 text-[11px] font-semibold text-gray-500">{{ __('nav.learn') }}</p>
                    <a href="{{ route('library') }}" class="nav-link {{ $isActive('library') ? 'nav-link-active' : '' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $library[2] }}"/></svg>
                        {{ __('nav.library') }}
                    </a>
                </nav>
                <div class="mt-auto">
                    <div class="rule-gold mb-5"></div>
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 rounded-xl p-2 transition hover:bg-white/[.05]">
                        <span class="grid h-10 w-10 place-items-center rounded-full bg-gray-800 text-sm font-bold text-gray-100">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="min-w-0"><span class="block truncate text-sm font-semibold">{{ auth()->user()->name }}</span><span class="block truncate text-xs text-gray-400">{{ auth()->user()->email }}</span></span>
                    </a>
                </div>
            </aside>

            <div class="min-h-screen pb-24 lg:pb-12 lg:pl-72">
                {{-- Bar atas --}}
                <header class="sticky top-0 z-30 border-b hairline bg-gray-950/75 pt-[env(safe-area-inset-top)] backdrop-blur-xl">
                    <div class="mx-auto flex max-w-page items-center gap-4 px-5 py-3.5 lg:px-10 lg:py-6">
                        <a href="{{ route('dashboard') }}" class="header-logo shrink-0 lg:hidden" aria-label="Kalibra"><x-application-logo class="h-9 w-9 rounded-xl" /></a>
                        <div class="min-w-0 flex-1">
                            @isset($header){{ $header }}@endisset
                        </div>
                        <a href="{{ route('profile.edit') }}" aria-label="{{ __('nav.profile') }}" @if ($isActive('profile.edit')) aria-current="page" @endif
                           class="grid h-10 w-10 shrink-0 place-items-center rounded-full text-sm font-bold transition lg:hidden {{ $isActive('profile.edit') ? 'bg-brand-400 text-gray-950' : 'bg-gray-800 text-gray-100 hover:bg-gray-700' }}">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}</a>
                    </div>
                </header>

                <main class="mx-auto max-w-page px-5 py-6 lg:px-10 lg:py-10">
                    {{ $slot }}
                </main>
            </div>

            {{-- Navigasi bawah: HP dan tablet --}}
            <nav style="view-transition-name: bottomnav" class="glass fixed inset-x-0 bottom-0 z-40 border-t pb-[env(safe-area-inset-bottom)] lg:hidden" aria-label="{{ __('nav.main') }}">
                <ul class="mx-auto grid max-w-xl grid-cols-4">
                    @foreach ($mobileItems as [$route, $label, $icon])
                        @php $active = $isActive($route); @endphp
                        <li>
                            <a href="{{ route($route) }}" @if ($active) aria-current="page" @endif
                               class="relative flex min-h-[60px] flex-col items-center justify-center gap-1 text-[11px] font-semibold transition {{ $active ? 'text-brand-400' : 'text-gray-500 hover:text-gray-100' }}">
                                                                <svg class="h-[22px] w-[22px]" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                                {{ __($label) }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </body>
</html>
