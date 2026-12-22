<x-app-layout :title="__('nav.home')">
    <x-slot name="header">
        <x-page-header :eyebrow="now($user->profile?->timezone ?? 'Asia/Jakarta')->translatedFormat('l, j F')" :title="__('program.home.greeting', ['name' => \Illuminate\Support\Str::of($user->name)->before(' ')])" />
    </x-slot>

    @if (! $program)
        <div class="card card-pad mx-auto max-w-lg text-center">
            <p class="text-gray-300">{{ __('program.home.no_program') }}</p>
            <a href="{{ route('onboarding.show') }}" class="btn-primary mt-5">{{ __('program.home.create') }}</a>
        </div>
    @else

        @if ($program->current_phase > $program->phase_announced)
            @php $pn = __('program.phases')[$program->current_phase]; @endphp
            <section class="card card-pad mb-5 !ring-brand-400/40 lg:mb-6" x-data="{ more: false }">
                <p class="text-[13px] font-semibold text-brand-300">{{ __('program.phase_up.eyebrow') }}</p>
                <h2 class="display mt-1 text-2xl sm:text-3xl">{{ __('program.phase_up.title', ['n' => $program->current_phase, 'name' => $pn[0]]) }}</h2>
                <ul class="mt-3 space-y-1.5 text-[15px] text-gray-300">
                    @foreach (__('program.phase_up.changes')[$program->current_phase] ?? [] as $line)
                        <li class="flex gap-3"><span class="text-gray-500">→</span><span>{{ $line }}</span></li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('program.phase.seen') }}" class="mt-5">@csrf<button class="btn-ghost">{{ __('program.phase_up.ok') }}</button></form>
            </section>
        @endif

        @php
            $first = $preview->first();
            $heroA = $first?->exercise->images->get(0)?->url();
            $heroB = $first?->exercise->images->get(1)?->url();
            $whenLabel = $schedule['today_planned'] && ! $schedule['today_done'] ? __('program.schedule.today') : ($schedule['next_label'] ?? '');
        @endphp
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3 lg:gap-6">
            {{-- Kolom utama --}}
            <div class="space-y-5 lg:col-span-2 lg:space-y-6">
                <section class="overflow-hidden rounded-[26px] bg-gray-900 shadow-card ring-1 ring-white/[.06]">
                    {{-- Foto gerakan pertama, bergerak --}}
                    <div class="relative h-56 bg-gray-800 sm:h-64 lg:h-80">
                        @if ($heroA)
                            <x-exercise-thumb :src="$heroA" :src2="$heroB" :alt="$first->exercise->displayName()" class="absolute inset-0" />
                        @endif
                        <div class="absolute inset-0 bg-gradient-to-b from-black/10 via-black/25 to-black/90"></div>
                        <span class="absolute left-4 top-4 inline-flex h-8 items-center gap-2 rounded-full bg-black/60 px-3 text-[13px] font-semibold text-[#fff] backdrop-blur lg:left-6 lg:top-6">
                            <span class="h-1.5 w-1.5 rounded-full bg-brand-400"></span>{{ __('program.home.next') }}{{ $whenLabel ? ' · '.\Illuminate\Support\Str::ucfirst($whenLabel) : '' }}
                        </span>
                        <div class="absolute inset-x-5 bottom-4 lg:inset-x-8 lg:bottom-6">
                            <h2 class="display text-[2.5rem] text-[#fff] sm:text-5xl lg:text-6xl">{{ workout_name($type) }}</h2>
                            <p class="mt-1.5 text-[15px] text-[#fff]/80">{{ workout_focus($type) }}</p>
                            @if ($deload)<p class="mt-2 inline-flex rounded-full bg-brand-400 px-2.5 py-0.5 text-xs font-semibold text-gray-950">{{ __('session.deload_title') }}</p>@endif
                        </div>
                    </div>

                    <div class="space-y-4 p-5 lg:p-8">
                        @php $todayKey = now(auth()->user()->profile->timezone ?? 'Asia/Jakarta')->toDateString(); @endphp
                        <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 text-sm text-gray-300">
                            <span class="inline-flex items-center gap-1.5"><svg class="h-4 w-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><span class="num !font-normal">{{ __('program.home.minutes', ['n' => $minutes]) }}</span></span>
                            <span class="inline-flex items-center gap-1.5"><svg class="h-4 w-4 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg>{{ __('program.home.exercises', ['n' => $count]) }}</span>
                            <span>{{ __('program.phase_n', ['n' => $journey['phase']]) }}</span>
                        </div>
                        <p class="text-sm text-gray-400" x-data="{ skipped: localStorage.getItem('kalibra:skip') === @js($todayKey) }">
                            @if ($schedule['today_done'])
                                {{ __('program.schedule.today_done', ['day' => $schedule['next_label'] ?? '-']) }}
                            @elseif ($schedule['today_planned'])
                                <span x-show="!skipped">{{ __('program.schedule.today_training') }} · <button type="button" class="font-medium text-gray-200 underline-offset-2 hover:underline" @click="localStorage.setItem('kalibra:skip', @js($todayKey)); skipped = true">{{ __('program.schedule.skip_today') }}</button></span>
                                <span x-show="skipped" x-cloak>{{ __('program.schedule.skipped', ['day' => collect($schedule['days'])->first(fn ($d) => $d['planned'] && ! $d['today'] && $d['iso'] > now(auth()->user()->profile->timezone ?? 'Asia/Jakarta')->isoWeekday())['label'] ?? __('program.schedule.tomorrow')]) }} <button type="button" class="font-medium text-gray-200" @click="localStorage.removeItem('kalibra:skip'); skipped = false">{{ __('program.schedule.undo') }}</button></span>
                            @else
                                {{ __('program.schedule.today_rest', ['day' => $schedule['next_label'] ?? '-']) }}. {{ __('program.schedule.rest_anyway') }}
                            @endif
                        </p>
                        <div class="sm:max-w-sm">
                            @if (! empty($openSession))
                                <a href="{{ route('session.show', $openSession) }}" class="btn-primary min-h-[54px] w-full text-base">{{ __('program.home.resume') }}</a>
                            @else
                                <form method="POST" action="{{ route('session.start') }}" x-data="{ busy: false, online: navigator.onLine }" @online.window="online = true" @offline.window="online = false" @submit="if (!online) { $event.preventDefault(); return } busy = true">
                                    @csrf
                                    <button class="btn-primary min-h-[54px] w-full text-base" :disabled="busy || !online"><svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13l11-6.5z"/></svg>{{ __('program.home.start') }}</button>
                                    <p x-show="!online" x-cloak class="mt-2 text-sm text-warn-300">{{ __('program.start_offline') }}</p>
                                </form>
                            @endif
                        </div>
                        {{-- Semua gerakan sesi ini: thumbnail bergerak, ketuk untuk detail program --}}
                        <a href="{{ route('program') }}" class="group block pt-1" aria-label="{{ __('program.home.see_plan') }}">
                            <ol class="flex gap-2 overflow-x-auto pb-1">
                                <li class="w-[4.5rem] shrink-0 lg:w-24">
                                    <span class="relative block h-[4.5rem] overflow-hidden rounded-2xl bg-gray-800 lg:h-24"><x-exercise-thumb :src="$warmup['images'][0] ?? null" :src2="$warmup['images'][1] ?? null" /><span class="absolute inset-x-1 bottom-1 rounded-md bg-black/70 py-0.5 text-center text-[10px] font-semibold text-[#fff]">{{ __('program.cardio_minutes', ['n' => $warmup['minutes']]) }}</span></span>
                                    <span class="mt-1.5 block truncate text-[11px] text-brand-300 lg:text-xs">{{ __('session.warmup_label') }}</span>
                                </li>
                                @foreach ($preview as $i => $e)
                                    <li class="w-[4.5rem] shrink-0 lg:w-24">
                                        <span class="block h-[4.5rem] overflow-hidden rounded-2xl bg-gray-800 lg:h-24"><x-exercise-thumb :src="$e->exercise->images->get(0)?->url()" :src2="$e->exercise->images->get(1)?->url()" :delay="$i * 0.3" /></span>
                                        <span class="mt-1.5 block truncate text-[11px] text-gray-400 lg:text-xs">{{ $e->exercise->displayName() }}</span>
                                        <span class="num block text-[11px] text-gray-300 lg:text-xs">{{ $e->sets }} × {{ $e->measure_type === 'time' ? $e->rep_max.'s' : ($e->rep_min === $e->rep_max ? $e->rep_max : $e->rep_min.'–'.$e->rep_max) }}</span>
                                    </li>
                                @endforeach
                            </ol>
                            <span class="mt-1 inline-flex items-center gap-1 text-sm font-semibold text-gray-100 group-hover:text-brand-200">{{ __('program.home.see_plan') }}<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></span>
                        </a>
                    </div>
                </section>

                @if (! empty($routines) && $routines->isNotEmpty() && empty($openSession))
                    <section class="card card-pad">
                        <div class="flex items-center justify-between gap-3"><p class="eyebrow">{{ __('routines.title') }}</p><a href="{{ route('routines') }}" class="text-sm text-gray-300 hover:text-gray-50">{{ __('routines.see_all') }} →</a></div>
                        <ul class="mt-3 divide-y divide-white/[.06]">
                            @foreach ($routines as $r)
                                <li class="flex items-center justify-between gap-3 py-2.5">
                                    <span class="min-w-0"><span class="block truncate font-semibold">{{ $r->name }}</span><span class="text-xs text-gray-400">{{ trans_choice('routines.exercises_n', $r->exercises_count, ['n' => $r->exercises_count]) }}</span></span>
                                    <form method="POST" action="{{ route('routines.start', $r) }}">@csrf<button class="chip shrink-0">{{ __('routines.start_short') }}</button></form>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if (! empty($offers))
                    @php $offer = $offers[0]; @endphp
                    <section class="card card-pad border-brand-300/30" x-data="{ pick: @js($offer['alternatives'][0]['id'] ?? null), why: false }">
                        <div class="flex items-center justify-between gap-3">
                            <p class="eyebrow">{{ __('program.offer_title') }}</p>
                            <button type="button" class="text-sm text-brand-200 hover:text-brand-100" @click="why = !why" :aria-expanded="why">{{ __('program.offer_why') }}</button>
                        </div>
                        <p class="mt-2 text-lg leading-relaxed">{{ $offer['text'] }}</p>
                        <p x-show="why" x-cloak x-transition class="mt-3 rounded-xl bg-white/[.04] p-3 text-sm leading-relaxed text-gray-300">{{ __('program.offer_reasons.'.$offer['type'], ['n' => $offer['exposures'] ?? '']) }}</p>
                        <form method="POST" action="{{ route('offers.respond', $offer['id']) }}" class="mt-5 space-y-4">
                            @csrf
                            @if (in_array($offer['type'], ['swap_after_reset', 'bodyweight_upgrade', 'accessory_rotate']) && count($offer['alternatives']) > 1)
                                <div class="flex flex-wrap gap-2">@foreach ($offer['alternatives'] as $alt)<button type="button" class="chip" :class="pick === {{ $alt['id'] }} && 'chip-active'" @click="pick = {{ $alt['id'] }}">{{ $alt['name'] }}</button>@endforeach</div>
                            @elseif (in_array($offer['type'], ['swap_after_reset', 'bodyweight_upgrade', 'accessory_rotate']))
                                <p class="text-sm text-brand-200">{{ $offer['alternatives'][0]['name'] ?? '' }}</p>
                            @endif
                            <input type="hidden" name="exercise_id" :value="pick">
                            <div class="grid grid-cols-2 gap-3 sm:max-w-sm">
                                <button name="accept" value="0" class="btn-ghost">{{ __('program.offers.decline') }}</button>
                                <button name="accept" value="1" class="btn-primary">{{ __('program.offers.accept') }}</button>
                            </div>
                        </form>
                        @if (count($offers) > 1)<p class="mt-4 text-xs text-gray-500">{{ __('program.offer_more', ['n' => count($offers) - 1]) }}</p>@endif
                    </section>
                @endif
            </div>

            {{-- Kolom samping --}}
            <div class="space-y-5 lg:space-y-6">
                <section class="card card-pad">
                    <div class="flex items-baseline justify-between"><p class="eyebrow">{{ __('program.home.week') }}</p><p class="num text-sm text-gray-400">{{ $week['done'] }}/{{ $week['planned'] }} {{ __('program.home.sessions_short') }}</p></div>
                    <ol class="mt-4 grid grid-cols-7 gap-1 text-center" aria-label="{{ $week['done'] }}/{{ $week['planned'] }}">
                        @foreach ($schedule['days'] as $d)
                            <li class="flex flex-col items-center gap-1.5">
                                <span class="text-[11px] font-medium {{ $d['today'] ? 'text-gray-50' : 'text-gray-500' }}">{{ $d['label'] }}</span>
                                <span class="num grid h-9 w-9 place-items-center rounded-full text-sm
                                    {{ $d['done'] ? 'bg-brand-400 text-gray-950' : ($d['partial'] ? 'text-gray-100 ring-2 ring-inset ring-brand-400' : ($d['planned'] ? 'text-gray-100 ring-[1.5px] ring-inset ring-gray-600' : 'text-gray-500')) }}
                                    {{ $d['today'] && ! $d['done'] ? '!ring-2 !ring-gray-100' : '' }}">
                                    @if ($d['done'])<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M7.7 13.3 4.4 10l-1.1 1.1 4.4 4.4 9-9-1.1-1.1z"/></svg>@else{{ $d['date'] }}@endif
                                </span>
                                <span class="h-3 text-[10px] font-semibold leading-3 text-gray-400">@isset($ahead[$d['ymd']]){{ workout_short($ahead[$d['ymd']]) }}@endisset</span>
                            </li>
                        @endforeach
                    </ol>
                    <a href="{{ route('profile.edit') }}" class="mt-3 inline-block text-sm font-medium text-gray-300 hover:text-gray-50">{{ __('program.schedule.edit') }} →</a>
                </section>

                {{-- NUT-01..03: estimasi kebutuhan harian --}}
                <section class="card card-pad">
                    <div class="flex items-baseline justify-between"><p class="eyebrow">{{ __('program.nutrition.title') }}</p><a href="{{ route('profile.edit') }}" class="text-xs font-medium text-gray-400 hover:text-gray-100">{{ __('program.nutrition.edit') }}</a></div>
                    @if ($nutrition)
                        <dl class="mt-3 grid grid-cols-3 gap-2 text-center">
                            <div class="rounded-xl bg-gray-800 px-2 py-3"><dt class="text-[11px] text-gray-400">{{ __('program.nutrition.protein') }}</dt><dd class="display num mt-0.5 text-xl">{{ $nutrition['protein_g'] }}<span class="text-xs font-medium text-gray-400"> g</span></dd></div>
                            <div class="rounded-xl bg-gray-800 px-2 py-3"><dt class="text-[11px] text-gray-400">{{ __('program.nutrition.calories') }}</dt><dd class="display num mt-0.5 text-xl">@if ($nutrition['kcal']){{ number_format($nutrition['kcal']) }}<span class="text-xs font-medium text-gray-400"> kcal</span>@else<span class="text-gray-500">—</span>@endif</dd></div>
                            <div class="rounded-xl bg-gray-800 px-2 py-3"><dt class="text-[11px] text-gray-400">{{ __('program.nutrition.water') }}</dt><dd class="display num mt-0.5 text-xl">{{ $nutrition['water_l'] }}<span class="text-xs font-medium text-gray-400"> L</span></dd></div>
                        </dl>
                        <p class="mt-3 text-xs leading-relaxed text-gray-400">{{ __('program.nutrition.goal_'.$program->goal) }} @unless ($nutrition['kcal']){{ __('program.nutrition.need_more') }}@endunless</p>
                        <p class="mt-1 text-[11px] text-gray-500">{{ __('program.nutrition.disclaimer') }}</p>
                    @else
                        <p class="mt-2 text-sm text-gray-400">{{ __('program.nutrition.need_weight') }}</p>
                    @endif
                </section>

                @php $phase = __('program.phases')[$journey['phase']]; $pct = $journey['phase_total'] ? round($journey['in_phase'] / $journey['phase_total'] * 100) : 100; @endphp
                <section class="card card-pad">
                    <p class="eyebrow">{{ __('program.home.journey') }}</p>
                    <p class="mt-1 flex items-baseline gap-1.5"><span class="display num text-4xl">{{ __('program.home.week_of', ['n' => $journey['week']]) }}</span><span class="text-sm text-gray-500">{{ __('program.home.week_total') }}</span></p>
                    <p class="mt-1 font-semibold">{{ __('program.phase_n', ['n' => $journey['phase']]) }} · {{ $phase[0] }}</p>
                    <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-gray-700"><div class="h-full rounded-full bg-brand-400" style="width: {{ $pct }}%"></div></div>
                    <p class="num mt-2 text-xs !font-normal text-gray-400">{{ __('program.home.phase_progress', ['a' => $journey['in_phase'], 'b' => $journey['phase_total']]) }} · {{ __('program.home.overall_progress', ['a' => $journey['overall'], 'b' => $journey['overall_total']]) }}</p>
                    <p class="mt-3 text-sm leading-relaxed text-gray-400">{{ $phase[1] }}</p>
                </section>

                <section x-data="installHint" x-show="show" x-cloak class="card card-pad">
                    <div class="flex items-start justify-between gap-3"><p class="font-semibold">{{ __('program.install.title') }}</p><button type="button" class="-m-2 p-2 text-gray-500 hover:text-gray-300" @click="dismiss()" aria-label="{{ __('program.close') }}">✕</button></div>
                    <p class="mt-1 text-sm leading-relaxed text-gray-400">{{ __('program.install.body') }}</p>
                    <button x-show="canPrompt" type="button" class="btn-ghost mt-4 w-full" @click="install()">{{ __('program.install.cta') }}</button>
                    <p x-show="!canPrompt && ios" class="mt-3 text-sm text-gray-300">{{ __('program.install.ios') }}</p>
                </section>

                @if ($recap)
                    <section class="card card-pad">
                        <p class="eyebrow">{{ __('program.recap.title') }}</p>
                        @if ($recap['sessions'] > 0)
                            <p class="display num mt-1 text-3xl">{{ __('program.recap.sessions', ['a' => $recap['sessions'], 'b' => $recap['planned']]) }}</p>
                            <ul class="mt-3 space-y-1.5 text-sm text-gray-300">
                                @foreach ($recap['ups'] as $u)<li class="flex gap-2"><span class="text-ok-400">↑</span>{{ __('program.recap.weight_up', ['exercise' => $u['exercise'], 'weight' => $u['weight']]) }}</li>@endforeach
                                @if ($recap['prs'] > 0)<li class="flex gap-2"><span class="text-brand-400">★</span>{{ __('program.recap.prs', ['n' => $recap['prs']]) }}</li>@endif
                            </ul>
                        @else
                            <p class="mt-3 text-sm text-gray-400">{{ __('program.recap.none') }}</p>
                        @endif
                    </section>
                @endif
            </div>
        </div>
    @endif
</x-app-layout>
