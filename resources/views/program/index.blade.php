<x-app-layout :title="__('program.title')">
    <x-slot name="header"><x-page-header :eyebrow="__('program.phases')[$program->current_phase][0]" :title="__('program.title')" /></x-slot>


    <div x-data="{ tab: @js($nextType), sheet: null, item: null, alt: [], histories: @js($histories ?? []), how: false }" @keydown.escape.window="sheet = null">
        <a href="{{ route('routines') }}" class="card card-hover mb-6 flex items-center justify-between gap-4 p-4 lg:max-w-2xl">
            <span><span class="block font-semibold">{{ __('routines.program_link') }}</span><span class="text-sm text-gray-400">{{ __('routines.program_link_hint') }}</span></span>
            <span aria-hidden="true" class="text-brand-300">→</span>
        </a>

        {{-- Jadwal ke depan: hari → latihan --}}
        <section class="mb-6">
            <p class="eyebrow mb-2.5">{{ __('program.plan.ahead') }}</p>
            <ol class="grid grid-cols-4 gap-2 lg:max-w-2xl">
                @foreach ($upcoming as $i => $u)
                    <li>
                        <button type="button" @click="tab = '{{ $u['type'] }}'"
                            class="w-full rounded-2xl px-3 py-2.5 text-left transition {{ $i === 0 ? 'bg-gray-800 ring-[1.5px] ring-inset ring-brand-400' : 'bg-gray-900 hover:bg-gray-800' }}">
                            <span class="block truncate text-xs font-semibold {{ $i === 0 ? 'text-brand-300' : 'text-gray-400' }}">{{ $u['today'] ? \Illuminate\Support\Str::ucfirst($u['label']) : $u['date']->translatedFormat('D') }}</span>
                            <span class="display block text-xl">{{ workout_short($u['type']) }}</span>
                            <span class="num block text-[11px] !font-normal text-gray-500">{{ $u['date']->format('j') }} {{ $u['date']->translatedFormat('M') }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Pilih latihan (HP). Di layar lebar keduanya berdampingan --}}
        @php $types = $program->sessionTypes(); @endphp
        <div class="grid {{ count($types) === 3 ? 'grid-cols-3' : 'grid-cols-2' }} gap-1 rounded-2xl bg-gray-900 p-1 lg:hidden" role="tablist">
            @foreach ($types as $t)
                <button type="button" role="tab" @click="tab = '{{ $t }}'" :aria-selected="tab === '{{ $t }}'" class="inline-flex min-h-[42px] items-center justify-center gap-1.5 rounded-xl text-sm font-semibold transition" :class="tab === '{{ $t }}' ? 'bg-gray-700 text-gray-50' : 'text-gray-400'">
                    {{ workout_name($t) }}
                    @if ($t === $nextType)<span class="h-1.5 w-1.5 rounded-full bg-brand-400" aria-hidden="true"></span>@endif
                </button>
            @endforeach
        </div>

        <div class="mt-4 grid grid-cols-1 gap-8 lg:mt-0 {{ count($types) === 3 ? 'lg:grid-cols-3 lg:gap-6' : 'lg:grid-cols-2 lg:gap-10' }}">
            @foreach ($types as $t)
                <section :class="tab !== '{{ $t }}' && 'hidden lg:block'">
                    <div class="mb-1 flex items-end justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="hidden items-center gap-2 text-xl font-bold lg:flex">{{ workout_name($t) }}@if ($t === $nextType)<span class="badge">{{ __('program.plan.badge') }}</span>@endif</h2>
                            <p class="text-sm text-gray-400">{{ workout_focus($t) }}</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="text-sm text-gray-500">{{ __('program.plan.meta', ['n' => $minutes[$t], 'count' => count($sessions[$t])]) }}</p>
                            <form method="POST" action="{{ route('routines.from-program', $t) }}">@csrf<button class="text-xs font-medium text-brand-300 hover:text-brand-200">{{ __('routines.copy') }}</button></form>
                        </div>
                    </div>
                    <ul class="stagger">
                        {{-- STR-08: pemanasan selalu di awal sesi --}}
                        <li class="flex items-center gap-4 border-b hairline py-3">
                            <span class="h-16 w-16 shrink-0 overflow-hidden rounded-2xl bg-gray-800 lg:h-[4.5rem] lg:w-[4.5rem]"><x-exercise-thumb :src="$warmup['images'][0] ?? null" :src2="$warmup['images'][1] ?? null" /></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold text-brand-300">{{ __('session.warmup_label') }}</p>
                                <p class="truncate font-semibold">{{ $warmup['name'] }}</p>
                                <p class="text-sm text-gray-400">{{ __('session.warmup_minutes', ['n' => $warmup['minutes']]) }}</p>
                            </div>
                        </li>
                        @foreach ($sessions[$t] as $i => $row)
                            @php $e = $row['model']; $imgs = $e->exercise->images; @endphp
                            <li class="flex items-center gap-4 border-b hairline py-3">
                                <a href="{{ route('library.show', $e->exercise) }}" class="h-16 w-16 shrink-0 overflow-hidden rounded-2xl bg-gray-800 lg:h-[4.5rem] lg:w-[4.5rem]" aria-label="{{ $e->exercise->displayName() }}"><x-exercise-thumb :src="$imgs->get(0)?->url()" :src2="$imgs->get(1)?->url()" :delay="$i * 0.35" /></a>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold">{{ $e->exercise->displayName() }}</p>
                                    <p class="text-sm text-gray-400">
                                        <span class="num !font-normal">{{ __($e->measure_type === 'time' ? 'program.sets_time' : 'program.sets_range', ['sets' => $e->sets, 'min' => $e->rep_min, 'max' => $e->rep_max]) }}</span>
                                        @if ($e->measure_type === 'weight_reps')
                                            · <span class="{{ $e->working_weight_kg !== null ? 'font-medium text-gray-100' : '' }}">{{ $e->working_weight_kg !== null ? rtrim(rtrim(number_format($e->working_weight_kg, 2, ',', ''), '0'), ',').($e->load_type === 'dumbbell' ? ' '.__('session.kg_per_hand') : ' kg') : __('program.calibrate_later') }}</span>
                                        @endif
                                    </p>
                                    <p class="text-xs text-gray-500">{{ __('program.rest', ['s' => $e->rest_seconds]) }}</p>
                                    @if (! empty($notes[$e->exercise_id]))<p class="mt-0.5 truncate text-xs text-gray-300">✎ {{ $notes[$e->exercise_id] }}</p>@endif
                                </div>
                                <button type="button" class="grid h-11 w-11 shrink-0 place-items-center rounded-xl text-gray-400 transition hover:bg-gray-800 hover:text-gray-100" aria-label="{{ __('program.menu') }}" @click="item = @js(['id' => $e->id, 'name' => $e->exercise->displayName(), 'weighted' => $e->measure_type === 'weight_reps', 'step' => $e->step_kg, 'note' => $notes[$e->exercise_id] ?? '', 'progress' => route('progress.exercise', $e->exercise)]); alt = @js($row['alternatives']); sheet = 'menu'">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    @if ($t === $nextType)
                        <form method="POST" action="{{ route('session.start') }}" class="mt-4 lg:max-w-xs">@csrf<button class="btn-primary w-full">{{ __('program.plan.start') }}</button></form>
                    @endif
                </section>
            @endforeach
        </div>

        @if ($cardio)
            <p class="mt-4 text-sm text-gray-400">+ Cardio: {{ $cardio->exercise->displayName() }} · {{ __('program.cardio_minutes', ['n' => $cardio->target_reps[0]]) }}</p>
        @endif
        <div class="mt-6 space-y-2">
            <p class="text-xs text-gray-500">{{ __('program.plan.tap_hint') }}</p>
            <button type="button" class="inline-flex items-center gap-1.5 text-sm font-semibold text-gray-200 hover:text-gray-50" @click="how = !how" :aria-expanded="how">
                {{ ['upper_lower' => __('program.plan.how_ul'), 'ppl' => __('program.plan.how_ppl')][$program->split] ?? __('program.plan.how') }}
                <svg class="h-4 w-4 transition" :class="how && 'rotate-90'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
            </button>
            <p x-show="how" x-transition x-cloak class="max-w-2xl text-sm leading-relaxed text-gray-400">{{ ['upper_lower' => __('program.plan.how_body_ul'), 'ppl' => __('program.plan.how_body_ppl')][$program->split] ?? __('program.plan.how_body') }}</p>
        </div>

        {{-- Peta fase --}}
        <section class="mt-12">
            <h2 class="mb-3 text-lg font-bold">{{ __('program.phase_map') }}</h2>
            @php $b = $program->phase_boundaries; @endphp
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                @foreach (__('program.phases') as $n => [$name, $goal])
                    @php $from = $n === 1 ? 1 : $b[$n - 2] + 1; $to = $b[$n - 1] ?? null; $current = $n === $program->current_phase; $past = $n < $program->current_phase; @endphp
                    <div class="card card-pad relative {{ $current ? '!ring-brand-400/60 !bg-brand-400/[.08]' : '' }} {{ $past ? 'opacity-70' : '' }}">
                        <div class="flex items-center justify-between"><span class="display text-3xl leading-none {{ $current ? 'text-brand-300' : 'text-gray-500' }} lg:text-5xl">{{ $n }}</span>@if ($current)<span class="badge">{{ __('program.phase_current') }}</span>@endif</div>
                        <p class="mt-2 font-semibold lg:mt-4">{{ $name }}</p>
                        <p class="num text-xs text-gray-500">{{ $to === 0 ? __('program.phase_skipped') : ($to ? __('program.phase_sessions', ['from' => $from, 'to' => $to]) : __('program.phase_sessions_open', ['from' => $from])) }}</p>
                        <p class="mt-2 text-sm leading-relaxed text-gray-400">{{ $goal }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Sheet: bottom sheet di HP, dialog di tengah di layar lebar --}}
        <div x-show="sheet" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-black/65 backdrop-blur-sm sm:items-center" @click.self="sheet = null">
            <div class="card w-full max-w-md rounded-b-none p-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] sm:rounded-2xl sm:pb-6" role="dialog" aria-modal="true">
                <p class="display text-3xl" x-text="item?.name"></p>

                <div x-show="sheet === 'menu'" class="mt-5 grid gap-2">
                    <button type="button" class="btn-ghost justify-start" @click="sheet = 'swap'">{{ __('program.swap') }}</button>
                    <button type="button" class="btn-ghost justify-start" x-show="item?.weighted" @click="sheet = 'step'">{{ __('program.step') }}</button>
                    <button type="button" class="btn-ghost justify-start" @click="sheet = 'history'">{{ __('program.history') }}</button>
                    <button type="button" class="btn-ghost justify-start" @click="sheet = 'note'">{{ __('program.note') }}</button>
                    <a :href="item?.progress" class="btn-ghost justify-start">{{ __('program.progress_link') }}</a>
                    <button type="button" class="btn-quiet" @click="sheet = null">{{ __('program.close') }}</button>
                </div>

                <div x-show="sheet === 'swap'" x-cloak class="mt-4">
                    <p class="text-sm text-gray-400">{{ __('program.swap_title') }}</p>
                    <p x-show="alt.length === 0" class="mt-3 text-gray-300">{{ __('program.swap_none') }} <a class="text-brand-200 underline" href="{{ route('profile.edit') }}">{{ __('program.swap_none_link') }}</a></p>
                    <div class="mt-3 space-y-2">
                        <template x-for="a in alt" :key="a.id">
                            <form method="POST" :action="`{{ url('program/exercises') }}/${item.id}/swap`" @submit="if (!confirm(@js(__('program.swap_confirm', ['name' => ':n'])).replace(':n', a.name))) $event.preventDefault()">
                                @csrf
                                <input type="hidden" name="exercise_id" :value="a.id">
                                <button class="card card-hover flex w-full items-center gap-3 p-3 text-left">
                                    <span class="h-12 w-12 overflow-hidden rounded-lg bg-gray-800"><img x-show="a.image" :src="a.image" alt="" class="h-full w-full object-cover"></span>
                                    <span class="flex-1"><span class="block font-semibold" x-text="a.name"></span><span class="text-xs text-gray-400" x-text="a.equipment + ' · ' + a.level"></span></span>
                                </button>
                            </form>
                        </template>
                    </div>
                    <button type="button" class="btn-quiet mt-3 w-full" @click="sheet = null">{{ __('program.close') }}</button>
                </div>

                <form x-show="sheet === 'step'" x-cloak method="POST" :action="`{{ url('program/exercises') }}/${item?.id}/step`" class="mt-4">
                    @csrf
                    <p class="text-sm text-gray-400">{{ __('program.step_hint') }}</p>
                    <input type="number" name="step_kg" step="0.5" min="0.5" max="25" :value="item?.step" class="field mt-3" inputmode="decimal">
                    <button class="btn-primary mt-4 w-full">{{ __('program.save') }}</button>
                </form>

                <form x-show="sheet === 'note'" x-cloak method="POST" :action="`{{ url('program/exercises') }}/${item?.id}/note`" class="mt-4">
                    @csrf
                    <p class="text-sm text-gray-400">{{ __('program.note_hint') }}</p>
                    <textarea name="note" maxlength="280" rows="3" class="field mt-3 min-h-[96px] py-3" x-text="item?.note"></textarea>
                    <button class="btn-primary mt-4 w-full">{{ __('program.save') }}</button>
                </form>

                <div x-show="sheet === 'history'" x-cloak class="mt-4">
                    <template x-if="!(histories[item?.id] || []).length"><p class="text-gray-300">{{ __('program.history_empty') }}</p></template>
                    <ul class="space-y-3">
                        <template x-for="h in (histories[item?.id] || [])" :key="h.at + h.text"><li class="text-sm"><span class="num text-gray-500" x-text="h.at"></span><br><span x-text="h.text"></span></li></template>
                    </ul>
                    <button type="button" class="btn-quiet mt-3 w-full" @click="sheet = null">{{ __('program.close') }}</button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
