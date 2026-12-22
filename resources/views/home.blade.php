<x-app-layout :title="__('nav.home')">
    <x-slot name="header">
        <x-page-header :eyebrow="__('program.home.greeting', ['name' => \Illuminate\Support\Str::of($user->name)->before(' ')])" :title="__('nav.home')" />
    </x-slot>

    @if (! $program)
        <div class="card card-pad mx-auto max-w-lg text-center">
            <p class="text-gray-300">{{ __('program.home.no_program') }}</p>
            <a href="{{ route('onboarding.show') }}" class="btn-primary mt-5">{{ __('program.home.create') }}</a>
        </div>
    @else

        @if ($program->current_phase > $program->phase_announced)
            @php $pn = __('program.phases')[$program->current_phase]; @endphp
            <section class="relative mb-6 overflow-hidden rounded-3xl border border-brand-300/40 bg-gradient-to-br from-brand-400/[.18] via-gray-900 to-gray-950 p-6 lg:p-8">
                <p class="eyebrow">{{ __('program.phase_up.eyebrow') }}</p>
                <h2 class="display mt-2 text-3xl sm:text-4xl lg:text-5xl">{{ __('program.phase_up.title', ['n' => $program->current_phase, 'name' => $pn[0]]) }}</h2>
                <ul class="mt-4 space-y-2 text-gray-300">
                    @foreach (__('program.phase_up.changes')[$program->current_phase] ?? [] as $line)
                        <li class="flex gap-3"><span class="text-brand-300">→</span><span>{{ $line }}</span></li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('program.phase.seen') }}" class="mt-6">@csrf<button class="btn-primary">{{ __('program.phase_up.ok') }}</button></form>
            </section>
        @endif

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            {{-- Kolom utama --}}
            <div class="space-y-6 lg:col-span-2">
                <section class="relative overflow-hidden rounded-3xl border border-brand-300/25 bg-gradient-to-br from-gray-800 via-gray-900 to-gray-950 p-6 shadow-card lg:p-10">
                    <div class="pointer-events-none absolute -right-16 -top-16 h-72 w-72 rounded-full bg-brand-400/[.18] blur-[80px]"></div>
                    <svg class="pointer-events-none absolute -bottom-16 -right-10 h-72 w-72 text-brand-300/[.08]" viewBox="0 0 400 400" fill="none" stroke="currentColor"><circle cx="200" cy="200" r="70"/><circle cx="200" cy="200" r="120"/><circle cx="200" cy="200" r="170"/></svg>
                    <div class="relative">
                        <div>
                            <p class="eyebrow">{{ __('program.home.next') }}</p>
                            @php $todayKey = now(auth()->user()->profile->timezone ?? 'Asia/Jakarta')->toDateString(); @endphp
                            <p class="mt-2 text-sm text-gray-300" x-data="{ skipped: localStorage.getItem('kalibra:skip') === @js($todayKey) }">
                                @if ($schedule['today_done'])
                                    {{ __('program.schedule.today_done', ['day' => $schedule['next_label'] ?? '-']) }}
                                @elseif ($schedule['today_planned'])
                                    <span x-show="!skipped">{{ __('program.schedule.today_training') }} · <button type="button" class="text-brand-200 underline-offset-2 hover:underline" @click="localStorage.setItem('kalibra:skip', @js($todayKey)); skipped = true">{{ __('program.schedule.skip_today') }}</button></span>
                                    <span x-show="skipped" x-cloak>{{ __('program.schedule.skipped', ['day' => collect($schedule['days'])->first(fn ($d) => $d['planned'] && ! $d['today'] && $d['iso'] > now(auth()->user()->profile->timezone ?? 'Asia/Jakarta')->isoWeekday())['label'] ?? __('program.schedule.tomorrow')]) }} <button type="button" class="text-brand-200" @click="localStorage.removeItem('kalibra:skip'); skipped = false">{{ __('program.schedule.undo') }}</button></span>
                                @else
                                    {{ __('program.schedule.today_rest', ['day' => $schedule['next_label'] ?? '-']) }}. {{ __('program.schedule.rest_anyway') }}
                                @endif
                            </p>
                            <h2 class="display mt-3 whitespace-nowrap text-5xl leading-none sm:text-6xl xl:text-7xl">{{ workout_name($type) }}</h2>
                            <p class="mt-3 text-lg text-gray-200">{{ workout_focus($type) }}</p>
                            <p class="mt-1 flex gap-5 text-gray-400"><span class="num">{{ __('program.home.minutes', ['n' => $minutes]) }}</span><span>{{ __('program.home.exercises', ['n' => $count]) }}</span></p>
                        </div>
                        <div class="mt-6 sm:max-w-xs">
                            @if (! empty($openSession))
                                <a href="{{ route('session.show', $openSession) }}" class="btn-primary min-h-[56px] w-full text-base">{{ __('program.home.resume') }}</a>
                            @else
                                <form method="POST" action="{{ route('session.start') }}" x-data="{ busy: false, online: navigator.onLine }" @online.window="online = true" @offline.window="online = false" @submit="if (!online) { $event.preventDefault(); return } busy = true">
                                    @csrf
                                    <button class="btn-primary min-h-[56px] w-full text-base" :disabled="busy || !online">{{ __('program.home.start') }}</button>
                                    <p x-show="!online" x-cloak class="mt-2 text-sm text-warn-200">{{ __('program.start_offline') }}</p>
                                </form>
                            @endif
                        </div>
                    </div>
                    {{-- Pratinjau isi sesi (layar lebar) --}}
                    <ol class="relative mt-6 grid grid-cols-1 gap-x-8 gap-y-0.5 border-t hairline pt-4 sm:mt-8 sm:grid-cols-2 sm:pt-6">
                        @foreach ($preview as $i => $e)
                            <li class="flex items-center gap-3 py-1.5 text-sm sm:py-2"><span class="num w-5 text-gray-500">{{ $i + 1 }}</span><span class="flex-1 truncate">{{ $e->exercise->displayName() }}</span><span class="num text-gray-400">{{ $e->sets }}×{{ $e->rep_min }}–{{ $e->rep_max }}</span></li>
                        @endforeach
                    </ol>
                </section>

                @if (! empty($offers))
                    @php $offer = $offers[0]; @endphp
                    <section class="card card-pad border-brand-300/30" x-data="{ pick: @js($offer['alternatives'][0]['id'] ?? null), why: false }">
                        <div class="flex items-center justify-between gap-3">
                            <p class="eyebrow">Tawaran</p>
                            <button type="button" class="text-sm text-brand-200 hover:text-brand-100" @click="why = !why" :aria-expanded="why">{{ __('program.offer_why') }}</button>
                        </div>
                        <p class="mt-2 text-lg leading-relaxed">{{ $offer['text'] }}</p>
                        <p x-show="why" x-cloak x-transition class="mt-3 rounded-xl bg-white/[.04] p-3 text-sm leading-relaxed text-gray-300">{{ __('program.offer_reasons')[$offer['type']] ?? '' }}</p>
                        <form method="POST" action="{{ route('offers.respond', $offer['id']) }}" class="mt-5 space-y-4">
                            @csrf
                            @if (in_array($offer['type'], ['swap_after_reset', 'bodyweight_upgrade']) && count($offer['alternatives']) > 1)
                                <div class="flex flex-wrap gap-2">@foreach ($offer['alternatives'] as $alt)<button type="button" class="chip" :class="pick === {{ $alt['id'] }} && 'chip-active'" @click="pick = {{ $alt['id'] }}">{{ $alt['name'] }}</button>@endforeach</div>
                            @elseif (in_array($offer['type'], ['swap_after_reset', 'bodyweight_upgrade']))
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
            <div class="space-y-6">
                <section x-data="installHint" x-show="show" x-cloak class="card card-pad !border-brand-300/30">
                    <div class="flex items-start justify-between gap-3"><p class="eyebrow">{{ __('program.install.title') }}</p><button type="button" class="text-gray-500 hover:text-gray-300" @click="dismiss()" aria-label="{{ __('program.close') }}">✕</button></div>
                    <p class="mt-2 text-sm leading-relaxed text-gray-300">{{ __('program.install.body') }}</p>
                    <button x-show="canPrompt" type="button" class="btn-primary mt-4 w-full" @click="install()">{{ __('program.install.cta') }}</button>
                    <p x-show="!canPrompt && ios" class="mt-3 text-sm text-gray-400">{{ __('program.install.ios') }}</p>
                </section>
                @php $phase = __('program.phases')[$journey['phase']]; $pct = $journey['phase_total'] ? round($journey['in_phase'] / $journey['phase_total'] * 100) : 100; @endphp
                <section class="card card-pad">
                    <p class="eyebrow">{{ __('program.home.journey') }}</p>
                    <p class="mt-3 flex items-baseline gap-2"><span class="display num text-5xl">{{ __('program.home.week_of', ['n' => $journey['week']]) }}</span><span class="text-sm text-gray-400">{{ __('program.home.week_total') }}</span></p>
                    <h2 class="mt-2 text-lg font-semibold">Fase {{ $journey['phase'] }} · {{ $phase[0] }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-gray-400">{{ $phase[1] }}</p>
                    <div class="mt-5 h-1.5 overflow-hidden rounded-full bg-white/10"><div class="h-full rounded-full bg-gradient-to-r from-brand-200 to-brand-400" style="width: {{ $pct }}%"></div></div>
                    <p class="num mt-3 text-xs text-gray-400">{{ __('program.home.phase_progress', ['a' => $journey['in_phase'], 'b' => $journey['phase_total']]) }}</p>
                    <p class="num text-xs text-gray-500">{{ __('program.home.overall_progress', ['a' => $journey['overall'], 'b' => $journey['overall_total']]) }}</p>
                </section>

                <section class="card card-pad">
                    <p class="eyebrow">{{ __('program.home.week') }}</p>
                    <ol class="mt-4 grid grid-cols-7 gap-1 text-center" aria-label="{{ $week['done'] }}/{{ $week['planned'] }}">
                        @foreach ($schedule['days'] as $d)
                            <li class="flex flex-col items-center gap-1.5">
                                <span class="text-[11px] uppercase tracking-wider {{ $d['today'] ? 'font-semibold text-brand-200' : 'text-gray-500' }}">{{ $d['label'] }}</span>
                                <span class="num grid h-9 w-9 place-items-center rounded-full text-sm transition
                                    {{ $d['done'] ? 'bg-gradient-to-b from-brand-200 to-brand-400 font-semibold text-gray-950 shadow-glow' : ($d['partial'] ? 'border-2 border-brand-300/70 text-brand-200' : ($d['planned'] ? 'border border-brand-300/50 text-gray-200' : 'text-gray-600')) }}
                                    {{ $d['today'] && ! $d['done'] ? 'ring-2 ring-white/30 ring-offset-2 ring-offset-gray-900' : '' }}">
                                    @if ($d['done'])<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M7.7 13.3 4.4 10l-1.1 1.1 4.4 4.4 9-9-1.1-1.1z"/></svg>@else{{ $d['date'] }}@endif
                                </span>
                                <span class="h-3 text-[10px] font-semibold leading-3 text-brand-300/80">@isset($ahead[$d['ymd']])FB{{ workout_number($ahead[$d['ymd']]) }}@endisset</span>
                            </li>
                        @endforeach
                    </ol>
                    <p class="num mt-3 text-sm text-gray-400">{{ $week['done'] }} / {{ $week['planned'] }} · <a href="{{ route('program') }}" class="text-brand-200 hover:text-brand-100">{{ __('program.home.see_plan') }}</a> · <a href="{{ route('profile.edit') }}" class="text-brand-200 hover:text-brand-100">{{ __('program.schedule.edit') }}</a></p>
                </section>

                @if ($recap)
                    <section class="card card-pad">
                        <p class="eyebrow">{{ __('program.recap.title') }}</p>
                        @if ($recap['sessions'] > 0)
                            <p class="display num mt-3 text-4xl">{{ __('program.recap.sessions', ['a' => $recap['sessions'], 'b' => $recap['planned']]) }}</p>
                            <ul class="mt-3 space-y-1.5 text-sm text-gray-300">
                                @foreach ($recap['ups'] as $u)<li class="flex gap-2"><span class="text-brand-300">↑</span>{{ __('program.recap.weight_up', ['exercise' => $u['exercise'], 'weight' => $u['weight']]) }}</li>@endforeach
                                @if ($recap['prs'] > 0)<li class="flex gap-2"><span class="text-brand-300">★</span>{{ __('program.recap.prs', ['n' => $recap['prs']]) }}</li>@endif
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
