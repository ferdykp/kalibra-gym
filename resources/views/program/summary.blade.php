<x-app-layout>
    <x-slot name="hideNav">1</x-slot>
    <div class="mx-auto max-w-md pb-10">
        <p class="eyebrow">GymPemula</p>
        <h1 class="mt-2 text-3xl font-extrabold leading-tight">{{ __('onboarding.summary_title') }}</h1>
        @if ($capped)<p class="card card-pad mt-4 text-sm text-gray-300">{{ __('onboarding.frequency_capped', ['requested' => $capped]) }}</p>@endif
        <p class="mt-4 leading-relaxed text-gray-300">{{ __('onboarding.summary_phase1') }}</p>

        @foreach (['A' => $a, 'B' => $b] as $type => $list)
            <section class="card card-pad mt-5">
                <h2 class="text-lg font-bold">{{ __('onboarding.summary_session', ['type' => $type]) }}</h2>
                <ol class="mt-3 space-y-2">
                    @foreach ($list as $e)
                        <li class="flex items-center justify-between gap-3 text-sm"><span>{{ $e->exercise->displayName() }}</span><span class="num text-gray-400">{{ $e->measure_type === 'time' ? $e->sets.' × '.$e->rep_min.'–'.$e->rep_max.' dtk' : $e->sets.' × '.$e->rep_min.'–'.$e->rep_max }}</span></li>
                    @endforeach
                </ol>
            </section>
        @endforeach

        <a href="{{ route('dashboard') }}" class="btn-primary mt-8 min-h-[56px] w-full">{{ __('onboarding.summary_home') }}</a>
    </div>
</x-app-layout>
