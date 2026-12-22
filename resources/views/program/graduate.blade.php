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
        </div>
    </div>
</x-app-layout>
