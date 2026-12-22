<x-app-layout :title="__('onboarding.summary_title')">
    <x-slot name="hideNav">1</x-slot>
    <div class="relative min-h-screen overflow-hidden">
        <div class="pointer-events-none absolute -top-40 left-1/2 h-[32rem] w-[48rem] -translate-x-1/2 rounded-full bg-brand-400/[.12] blur-[120px]"></div>
        <div class="relative mx-auto max-w-4xl px-5 py-12 lg:py-24">
            <x-brand />
            <p class="eyebrow mt-12">{{ __('onboarding.summary_phase_label') }}</p>
            <h1 class="display mt-3 text-6xl leading-[1.05] lg:text-8xl">{{ __('onboarding.summary_title') }}</h1>
            @if ($capped)<p class="card card-pad mt-6 max-w-2xl text-sm text-gray-300">{{ __('onboarding.frequency_capped', ['requested' => $capped]) }}</p>@endif
            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-gray-300">{{ __('onboarding.summary_phase1') }}</p>

            <div class="mt-10 grid gap-5 md:grid-cols-2">
                @foreach (['A' => $a, 'B' => $b] as $type => $list)
                    <section class="card card-pad">
                        <div class="flex items-center gap-3"><span class="display grid h-11 w-11 place-items-center rounded-full border border-brand-300/40 text-3xl text-brand-200">{{ $type }}</span><h2 class="text-lg font-semibold">{{ __('onboarding.summary_session', ['type' => $type]) }}</h2></div>
                        <ol class="mt-5 divide-y divide-white/[.06]">
                            @foreach ($list as $e)
                                <li class="flex items-center justify-between gap-3 py-3 text-sm"><span>{{ $e->exercise->displayName() }}</span><span class="num text-gray-400">{{ $e->measure_type === 'time' ? $e->sets.' × '.$e->rep_min.'–'.$e->rep_max.' dtk' : $e->sets.' × '.$e->rep_min.'–'.$e->rep_max }}</span></li>
                            @endforeach
                        </ol>
                    </section>
                @endforeach
            </div>
            <a href="{{ route('dashboard') }}" class="btn-primary mt-10 min-h-[56px] w-full text-base sm:w-auto sm:px-14">{{ __('onboarding.summary_home') }}</a>
        </div>
    </div>
</x-app-layout>
