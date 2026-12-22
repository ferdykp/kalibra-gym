<x-app-layout :title="__('program.title')">
    <x-slot name="header"><x-page-header :eyebrow="__('program.phases')[$program->current_phase][0]" :title="__('program.title')" /></x-slot>


    <div x-data="{ tab: @js($nextType), sheet: null, item: null, alt: [], histories: @js($histories ?? []), how: false }" @keydown.escape.window="sheet = null">
        {{-- Latihan berikutnya + urutan hari ke depan: menjawab "hari ini latihan apa?" --}}
        <section class="reveal relative mb-8 overflow-hidden rounded-3xl border border-brand-300/25 bg-gradient-to-br from-gray-800 via-gray-900 to-gray-950 p-5 shadow-card sm:p-7">
            <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-brand-400/[.16] blur-[70px]"></div>
            <div class="relative flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex items-center gap-4">
                    <span class="display grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-gradient-to-b from-brand-200 to-brand-400 text-5xl text-gray-950 shadow-glow sm:h-20 sm:w-20 sm:text-6xl">{{ workout_number($nextType) }}</span>
                    <div class="min-w-0">
                        <p class="eyebrow">{{ __('program.plan.next') }} · {{ $upcoming[0]['label'] ?? '' }}</p>
                        <h2 class="display mt-1 text-4xl sm:text-5xl">{{ workout_name($nextType) }}</h2>
                        <p class="mt-1 text-sm text-gray-300">{{ workout_focus($nextType) }} <span class="text-gray-500">· {{ __('program.plan.meta', ['n' => $minutes[$nextType], 'count' => count($sessions[$nextType])]) }}</span></p>
                    </div>
                </div>
                <form method="POST" action="{{ route('session.start') }}" class="lg:w-64">
                    @csrf
                    <button class="btn-primary w-full">{{ __('program.plan.start') }}</button>
                </form>
            </div>
            @if (count($upcoming) > 1)
                <div class="relative mt-6 border-t hairline pt-5">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-[.18em] text-gray-500">{{ __('program.plan.ahead') }}</p>
                    <ol class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($upcoming as $i => $u)
                            <li>
                                <button type="button" @click="tab = '{{ $u['type'] }}'; $refs.list.scrollIntoView({ behavior: 'smooth', block: 'start' })"
                                    class="flex w-full items-center gap-3 rounded-xl border px-3 py-2.5 text-left transition hover:border-brand-300/40 {{ $i === 0 ? 'border-brand-300/40 bg-brand-300/10' : 'hairline bg-white/[.03]' }}">
                                    <span class="display grid h-8 w-8 shrink-0 place-items-center rounded-lg text-xl {{ $i === 0 ? 'bg-brand-300 text-gray-950' : 'border border-brand-300/30 text-brand-200' }}">{{ workout_number($u['type']) }}</span>
                                    <span class="min-w-0"><span class="block truncate text-sm font-semibold">{{ \Illuminate\Support\Str::ucfirst($u['label']) }}</span><span class="num block truncate text-xs text-gray-500">{{ $u['date']->format('j') }} {{ $u['date']->translatedFormat('M') }}<span class="hidden sm:inline"> · {{ workout_name($u['type']) }}</span></span></span>
                                </button>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
            <div class="relative mt-4">
                <button type="button" class="inline-flex items-center gap-1.5 text-sm text-brand-200 hover:text-brand-100" @click="how = !how" :aria-expanded="how">
                    <svg class="h-4 w-4 transition" :class="how && 'rotate-90'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7"/></svg>
                    {{ __('program.plan.how') }}
                </button>
                <p x-show="how" x-transition x-cloak class="mt-2 max-w-2xl text-sm leading-relaxed text-gray-300">{{ __('program.plan.how_body') }}</p>
            </div>
        </section>

        <div x-ref="list" class="scroll-mt-28"></div>
        {{-- Tab hanya di layar kecil; di lg sesi A dan B berdampingan --}}
        <div class="grid grid-cols-2 gap-1 rounded-2xl border hairline bg-white/[.03] p-1 lg:hidden" role="tablist">
            @foreach (['A', 'B'] as $t)
                <button type="button" role="tab" @click="tab = '{{ $t }}'" :aria-selected="tab === '{{ $t }}'" class="relative min-h-[44px] rounded-xl text-sm font-semibold transition" :class="tab === '{{ $t }}' ? 'bg-gradient-to-b from-brand-200 to-brand-400 text-gray-950' : 'text-gray-300'">
                    {{ workout_name($t) }}
                    @if ($t === $nextType)<span class="absolute right-2 top-1.5 h-1.5 w-1.5 rounded-full" :class="tab === '{{ $t }}' ? 'bg-gray-950' : 'bg-brand-300'" aria-hidden="true"></span>@endif
                </button>
            @endforeach
        </div>

        <div class="mt-5 grid grid-cols-1 gap-8 lg:mt-0 lg:grid-cols-2">
            @foreach (['A', 'B'] as $t)
                <section :class="tab !== '{{ $t }}' && 'hidden lg:block'">
                    {{-- HP: nama sudah di tab, cukup fokus & durasi --}}
                    <p class="mb-3 flex items-center justify-between gap-3 text-sm text-gray-400 lg:hidden"><span>{{ workout_focus($t) }} · {{ __('program.plan.meta', ['n' => $minutes[$t], 'count' => count($sessions[$t])]) }}</span>@if ($t === $nextType)<span class="badge shrink-0">{{ __('program.plan.badge') }}</span>@endif</p>
                    <div class="mb-4 hidden items-center gap-3 lg:flex">
                        <span class="display grid h-11 w-11 shrink-0 place-items-center rounded-full border border-brand-300/40 text-3xl text-brand-200">{{ workout_number($t) }}</span>
                        <div class="min-w-0 flex-1">
                            <h2 class="flex items-center gap-2 text-xl font-semibold">{{ workout_name($t) }}@if ($t === $nextType)<span class="badge">{{ __('program.plan.badge') }}</span>@endif</h2>
                            <p class="text-sm text-gray-400">{{ workout_focus($t) }} · {{ __('program.plan.meta', ['n' => $minutes[$t], 'count' => count($sessions[$t])]) }}</p>
                        </div>
                    </div>
                    <ul class="stagger space-y-3">
                        @foreach ($sessions[$t] as $row)
                            @php $e = $row['model']; $img = $e->exercise->images->first()?->url(); @endphp
                            <li class="card card-hover flex items-center gap-4 p-3 lg:p-4">
                                <a href="{{ route('library.show', $e->exercise) }}" class="h-[4.5rem] w-[4.5rem] shrink-0 overflow-hidden rounded-xl bg-gray-800 lg:h-20 lg:w-20"><x-exercise-thumb :src="$img" /></a>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold">{{ $e->exercise->displayName() }}</p>
                                    <p class="num text-sm text-gray-400">{{ __($e->measure_type === 'time' ? 'program.sets_time' : 'program.sets_range', ['sets' => $e->sets, 'min' => $e->rep_min, 'max' => $e->rep_max]) }}</p>
                                    <p class="mt-0.5 text-xs">
                                        @if ($e->measure_type === 'weight_reps')
                                            <span class="text-brand-200">{{ $e->working_weight_kg !== null ? rtrim(rtrim(number_format($e->working_weight_kg, 2, ',', ''), '0'), ',').($e->load_type === 'dumbbell' ? ' kg / tangan' : ' kg') : __('program.calibrate_later') }}</span>
                                        @endif
                                        <span class="text-gray-500">{{ $e->measure_type === 'weight_reps' ? '· ' : '' }}{{ __('program.rest', ['s' => $e->rest_seconds]) }}</span>
                                    </p>
                                    @if (! empty($notes[$e->exercise_id]))<p class="mt-1 truncate text-xs text-brand-100/80">✎ {{ $notes[$e->exercise_id] }}</p>@endif
                                </div>
                                <button type="button" class="chip h-11 w-11 justify-center px-0" aria-label="{{ __('program.menu') }}" @click="item = @js(['id' => $e->id, 'name' => $e->exercise->displayName(), 'weighted' => $e->measure_type === 'weight_reps', 'step' => $e->step_kg, 'note' => $notes[$e->exercise_id] ?? '', 'progress' => route('progress.exercise', $e->exercise)]); alt = @js($row['alternatives']); sheet = 'menu'">⋯</button>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        <p class="mt-4 text-xs text-gray-500">{{ __('program.plan.tap_hint') }}</p>
        @if ($cardio)
            <p class="mt-3 text-sm text-gray-400">+ Cardio: {{ $cardio->exercise->displayName() }} · {{ __('program.cardio_minutes', ['n' => $cardio->target_reps[0]]) }}</p>
        @endif

        {{-- Peta fase --}}
        <section class="mt-12">
            <h2 class="eyebrow mb-4">{{ __('program.phase_map') }}</h2>
            @php $b = $program->phase_boundaries; @endphp
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2 xl:grid-cols-4">
                @foreach (__('program.phases') as $n => [$name, $goal])
                    @php $from = $n === 1 ? 1 : $b[$n - 2] + 1; $to = $b[$n - 1] ?? null; $current = $n === $program->current_phase; $past = $n < $program->current_phase; @endphp
                    <div class="card card-pad relative {{ $current ? '!border-brand-300/60 !from-brand-300/[.12] !to-brand-300/[.03]' : '' }} {{ $past ? 'opacity-70' : '' }}">
                        <div class="flex items-center justify-between"><span class="display text-4xl leading-none text-brand-300/80 lg:text-6xl">{{ $n }}</span>@if ($current)<span class="badge">{{ __('program.phase_current') }}</span>@endif</div>
                        <p class="mt-2 font-semibold lg:mt-4">{{ $name }}</p>
                        <p class="num text-xs text-gray-500">{{ $to ? __('program.phase_sessions', ['from' => $from, 'to' => $to]) : __('program.phase_sessions_open', ['from' => $from]) }}</p>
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
