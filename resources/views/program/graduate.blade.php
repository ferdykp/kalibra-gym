<x-app-layout :title="__('program.graduate.title')">
    <x-slot name="hideNav">1</x-slot>
    <div class="relative flex h-[100dvh] flex-col items-center justify-center overflow-hidden px-6 text-center">
        <div class="pointer-events-none absolute left-1/2 top-1/3 h-[36rem] w-[36rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-brand-400/[.18] blur-[120px]"></div>
        <svg class="pointer-events-none absolute left-1/2 top-1/3 h-[40rem] w-[40rem] -translate-x-1/2 -translate-y-1/2 text-brand-300/[.12]" viewBox="0 0 400 400" fill="none" stroke="currentColor"><circle cx="200" cy="200" r="70"/><circle cx="200" cy="200" r="120"/><circle cx="200" cy="200" r="170"/></svg>
        <div class="relative max-w-2xl">
            <x-application-logo class="mx-auto h-16 w-16 rounded-2xl shadow-glow" />
            <p class="eyebrow mt-8">{{ __('program.graduate.eyebrow') }}</p>
            <h1 class="display mt-3 text-5xl leading-[.95] sm:text-7xl">{{ __('program.graduate.title') }}</h1>
            <p class="mx-auto mt-5 max-w-lg text-lg leading-relaxed text-gray-300">{{ __('program.graduate.body') }}</p>
            <p class="num mt-4 text-brand-200">{{ __('program.graduate.stats', ['sessions' => $program->counted_sessions, 'prs' => $prs]) }}</p>
            <form method="POST" action="{{ route('program.graduate.seen') }}" class="mt-10">@csrf<button class="btn-primary min-h-[56px] px-14 text-base">{{ __('program.graduate.cta') }}</button></form>
            <p class="mx-auto mt-4 max-w-md text-sm text-gray-400">{{ __('program.graduate.continue_hint') }}</p>
            @if (in_array(auth()->user()->profile->experience ?? 'none', ['none', 'novice'], true))
                <div class="card card-pad mx-auto mt-8 max-w-md text-left">
                    <p class="font-semibold">{{ __('program.graduate.level_up_title') }}</p>
                    <p class="mt-1 text-sm text-gray-400">{{ __('program.graduate.level_up_body') }}</p>
                    <form method="POST" action="{{ route('program.level-up') }}" class="mt-4" onsubmit="return confirm(@js(__('program.graduate.level_up_confirm')))">@csrf<button class="btn-ghost w-full">{{ __('program.graduate.level_up') }}</button></form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
