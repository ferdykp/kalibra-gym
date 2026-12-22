<x-app-layout :title="__('program.title')">
    <x-slot name="header"><x-page-header :eyebrow="__('program.phases')[$program->current_phase][0]" :title="__('program.title')" /></x-slot>

    @if (session('status'))<p class="card card-pad mb-6 text-sm text-brand-100" role="status">{{ session('status') }}</p>@endif

    <div x-data="{ tab: 'A', sheet: null, item: null, alt: [], histories: @js($histories ?? []) }" @keydown.escape.window="sheet = null">
        {{-- Tab hanya di layar kecil; di lg sesi A dan B berdampingan --}}
        <div class="grid grid-cols-2 gap-1 rounded-2xl border hairline bg-white/[.03] p-1 lg:hidden" role="tablist">
            @foreach (['A', 'B'] as $t)
                <button type="button" role="tab" @click="tab = '{{ $t }}'" :aria-selected="tab === '{{ $t }}'" class="min-h-[44px] rounded-xl text-sm font-semibold transition" :class="tab === '{{ $t }}' ? 'bg-gradient-to-b from-brand-200 to-brand-400 text-gray-950' : 'text-gray-300'">{{ workout_name($t) }}</button>
            @endforeach
        </div>

        <div class="mt-5 grid gap-8 lg:mt-0 lg:grid-cols-2">
            @foreach (['A', 'B'] as $t)
                <section :class="tab !== '{{ $t }}' && 'hidden lg:block'">
                    <div class="mb-4 hidden items-center gap-3 lg:flex"><span class="display grid h-11 w-11 place-items-center rounded-full border border-brand-300/40 text-3xl text-brand-200">{{ workout_number($t) }}</span><div><h2 class="text-xl font-semibold">{{ workout_name($t) }}</h2><p class="text-sm text-gray-400">{{ workout_focus($t) }}</p></div></div>
                    <ul class="space-y-3">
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

        @if ($cardio)
            <p class="mt-5 text-sm text-gray-400">+ Cardio: {{ $cardio->exercise->displayName() }} · {{ __('program.cardio_minutes', ['n' => $cardio->target_reps[0]]) }}</p>
        @endif

        {{-- Peta fase --}}
        <section class="mt-12">
            <h2 class="eyebrow mb-4">{{ __('program.phase_map') }}</h2>
            @php $b = $program->phase_boundaries; @endphp
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                @foreach (__('program.phases') as $n => [$name, $goal])
                    @php $from = $n === 1 ? 1 : $b[$n - 2] + 1; $to = $b[$n - 1] ?? null; $current = $n === $program->current_phase; $past = $n < $program->current_phase; @endphp
                    <div class="card card-pad relative {{ $current ? '!border-brand-300/60 !from-brand-300/[.12] !to-brand-300/[.03]' : '' }} {{ $past ? 'opacity-70' : '' }}">
                        <div class="flex items-center justify-between"><span class="display text-6xl leading-none text-brand-300/80">{{ $n }}</span>@if ($current)<span class="badge">{{ __('program.phase_current') }}</span>@endif</div>
                        <p class="mt-4 font-semibold">{{ $name }}</p>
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
