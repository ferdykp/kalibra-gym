<x-app-layout :title="__('onboarding.summary_title')">
    <x-slot name="hideNav">1</x-slot>
    <div x-data="{ tab: 'A' }" class="relative flex h-[100dvh] flex-col overflow-hidden">
        <div class="pointer-events-none absolute -top-40 left-1/2 h-[32rem] w-[48rem] -translate-x-1/2 rounded-full bg-brand-400/[.12] blur-[120px]"></div>

        <div class="relative mx-auto flex min-h-0 w-full max-w-4xl flex-1 flex-col justify-center overflow-y-auto px-5 py-4 lg:py-8">
            <x-brand class="shrink-0" />
            @php $types = $program->sessionTypes(); $ph = __('program.phases')[$program->current_phase]; @endphp
            <p class="eyebrow mt-6 [@media(max-height:760px)]:mt-3 lg:mt-10">{{ __('program.phase_n', ['n' => $program->current_phase]) }} · {{ $ph[0] }} · {{ __('program.split_label.'.$program->split) }}</p>
            <h1 class="display mt-2 text-4xl leading-[1.02] sm:text-5xl lg:text-7xl [@media(max-height:760px)]:!text-4xl">{{ __('onboarding.summary_title_named', ['name' => \Illuminate\Support\Str::of(auth()->user()->name)->before(' ')]) }}</h1>
            @if ($capped)<p class="card card-pad mt-3 max-w-2xl text-sm text-gray-300">{{ __('onboarding.frequency_capped', ['requested' => $capped]) }}</p>@endif
            <p class="mt-3 max-w-2xl leading-relaxed text-gray-300 lg:mt-5 lg:text-lg [@media(max-height:760px)]:hidden">{{ $program->current_phase === 1 ? __('onboarding.summary_phase1') : __('onboarding.summary_phase_later', ['goal' => $ph[1]]) }}</p>
            <p class="mt-3 inline-flex w-fit items-center gap-2 rounded-full border border-brand-300/30 bg-brand-300/10 px-4 py-1.5 text-sm text-brand-100">{{ __('program.schedule.first_session', ['day' => __('program.weekdays')[$firstDay->isoWeekday()].', '.$firstDay->translatedFormat('j M')]) }}</p>

            {{-- Tab A/B di HP; berdampingan di layar lebar --}}
            <div class="mt-4 grid {{ count($types) === 3 ? 'grid-cols-3' : 'grid-cols-2' }} gap-1 rounded-2xl bg-gray-900 p-1 md:hidden" role="tablist">
                @foreach ($types as $t)
                    <button type="button" role="tab" @click="tab = '{{ $t }}'" :aria-selected="tab === '{{ $t }}'" class="min-h-[40px] rounded-xl text-sm font-semibold transition" :class="tab === '{{ $t }}' ? 'bg-brand-400 text-gray-950' : 'text-gray-300'">{{ workout_name($t) }}</button>
                @endforeach
            </div>

            <div class="mt-3 grid grid-cols-1 gap-4 md:mt-8 {{ count($types) === 3 ? 'md:grid-cols-3' : 'md:grid-cols-2' }} md:gap-5">
                @foreach ($byType as $type => $list)
                    <section class="card card-pad !py-3 md:!py-5" :class="tab !== '{{ $type }}' && 'hidden md:block'">
                        <div class="hidden items-center gap-3 md:flex"><span class="display grid h-10 w-10 place-items-center rounded-full border border-brand-300/40 text-2xl text-brand-200">{{ workout_number($type) }}</span><h2 class="text-lg font-semibold">{{ workout_name($type) }}</h2></div>
                        <ol class="divide-y divide-white/[.06] md:mt-3">
                            @foreach ($list as $e)
                                <li class="flex items-center justify-between gap-3 py-2 text-sm md:py-2.5 [@media(max-height:700px)]:!py-1.5"><span class="truncate">{{ $e->exercise->displayName() }}</span><span class="num shrink-0 text-gray-400">{{ $e->measure_type === 'time' ? __('program.sets_time', ['sets' => $e->sets, 'min' => $e->rep_min, 'max' => $e->rep_max]) : $e->sets.' × '.$e->rep_min.'–'.$e->rep_max }}</span></li>
                            @endforeach
                        </ol>
                    </section>
                @endforeach
            </div>
        </div>

        <div class="glass relative z-10 shrink-0 border-t px-5 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] lg:border-0 lg:bg-transparent lg:pb-8 lg:backdrop-blur-none">
            <div class="mx-auto w-full max-w-4xl"><a href="{{ route('dashboard') }}" class="btn-primary min-h-[52px] w-full text-base sm:w-auto sm:px-14">{{ __('onboarding.summary_home') }}</a></div>
        </div>
    </div>
</x-app-layout>
