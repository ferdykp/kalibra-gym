<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-extrabold">{{ __('program.title') }}</h1></x-slot>

    @if (session('status'))<p class="card card-pad mb-4 text-sm text-brand-200" role="status">{{ session('status') }}</p>@endif

    <div x-data="{ tab: 'A', sheet: null, item: null, alt: [], histories: @js($histories ?? []) }" @keydown.escape.window="sheet = null">
        <div class="grid grid-cols-2 gap-1 rounded-2xl bg-white/5 p-1" role="tablist">
            @foreach (['A', 'B'] as $t)
                <button type="button" role="tab" @click="tab = '{{ $t }}'" :aria-selected="tab === '{{ $t }}'" class="min-h-[44px] rounded-xl text-sm font-semibold transition" :class="tab === '{{ $t }}' ? 'bg-brand-400 text-gray-950' : 'text-gray-300'">{{ __('program.session', ['type' => $t]) }}</button>
            @endforeach
        </div>

        @foreach (['A', 'B'] as $t)
            <ul x-show="tab === '{{ $t }}'" @if ($t === 'B') x-cloak @endif class="mt-4 space-y-3">
                @foreach ($sessions[$t] as $row)
                    @php $e = $row['model']; $img = $e->exercise->images->first()?->url(); @endphp
                    <li class="card flex items-center gap-3 p-3">
                        <a href="{{ route('library.show', $e->exercise) }}" class="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-gray-800">@if ($img)<img src="{{ $img }}" alt="" loading="lazy" class="h-full w-full object-cover">@endif</a>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $e->exercise->displayName() }}</p>
                            <p class="text-sm text-gray-400 num">{{ __($e->measure_type === 'time' ? 'program.sets_time' : 'program.sets_range', ['sets' => $e->sets, 'min' => $e->rep_min, 'max' => $e->rep_max]) }}</p>
                            <p class="text-xs text-brand-300">
                                @if ($e->measure_type === 'weight_reps')
                                    {{ $e->working_weight_kg !== null ? rtrim(rtrim(number_format($e->working_weight_kg, 2, ',', ''), '0'), ',').' kg' : __('program.calibrate_later') }}
                                @endif
                                <span class="text-gray-500">{{ $e->measure_type === 'weight_reps' ? '· ' : '' }}{{ __('program.rest', ['s' => $e->rest_seconds]) }}</span>
                            </p>
                        </div>
                        <button type="button" class="chip h-11 w-11 justify-center px-0" aria-label="{{ __('program.menu') }}" @click="item = @js(['id' => $e->id, 'name' => $e->exercise->displayName(), 'weighted' => $e->measure_type === 'weight_reps', 'step' => $e->step_kg]); alt = @js($row['alternatives']); sheet = 'menu'">⋯</button>
                    </li>
                @endforeach
            </ul>
        @endforeach

        @if ($cardio)
            <p class="mt-3 text-sm text-gray-400">+ Cardio: {{ $cardio->exercise->displayName() }} · {{ __('program.cardio_minutes', ['n' => $cardio->target_reps[0]]) }}</p>
        @endif

        {{-- Peta fase --}}
        <section class="mt-8">
            <h2 class="eyebrow mb-3">{{ __('program.phase_map') }}</h2>
            @php $b = $program->phase_boundaries; @endphp
            <div class="space-y-2">
                @foreach (__('program.phases') as $n => [$name, $goal])
                    @php
                        $from = $n === 1 ? 1 : $b[$n - 2] + 1;
                        $to = $b[$n - 1] ?? null;
                        $current = $n === $program->current_phase;
                    @endphp
                    <div class="card card-pad {{ $current ? 'border-brand-400/50 bg-brand-400/10' : '' }}" style="margin-left: {{ ($n - 1) * 6 }}px">
                        <div class="flex items-center justify-between"><p class="font-bold">{{ $n }}. {{ $name }}</p>@if ($current)<span class="badge">{{ __('program.phase_current') }}</span>@endif</div>
                        <p class="text-xs text-gray-400 num">{{ $to ? __('program.phase_sessions', ['from' => $from, 'to' => $to]) : __('program.phase_sessions_open', ['from' => $from]) }}</p>
                        <p class="mt-1 text-sm text-gray-300">{{ $goal }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Bottom sheet --}}
        <div x-show="sheet" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end bg-black/60 backdrop-blur-sm" @click.self="sheet = null">
            <div class="card w-full rounded-b-none p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))]" role="dialog" aria-modal="true">
                <p class="font-bold" x-text="item?.name"></p>

                <div x-show="sheet === 'menu'" class="mt-4 grid gap-2">
                    <button type="button" class="btn-ghost justify-start" @click="sheet = 'swap'">{{ __('program.swap') }}</button>
                    <button type="button" class="btn-ghost justify-start" x-show="item?.weighted" @click="sheet = 'step'">{{ __('program.step') }}</button>
                    <button type="button" class="btn-ghost justify-start" @click="sheet = 'history'">{{ __('program.history') }}</button>
                    <button type="button" class="btn-ghost" @click="sheet = null">{{ __('program.close') }}</button>
                </div>

                <div x-show="sheet === 'swap'" x-cloak class="mt-4">
                    <p class="text-sm text-gray-400">{{ __('program.swap_title') }}</p>
                    <p x-show="alt.length === 0" class="mt-3 text-gray-300">{{ __('program.swap_none') }} <a class="text-brand-300 underline" href="{{ route('profile.edit') }}">{{ __('program.swap_none_link') }}</a></p>
                    <div class="mt-3 space-y-2">
                        <template x-for="a in alt" :key="a.id">
                            <form method="POST" :action="`{{ url('program/exercises') }}/${item.id}/swap`" @submit="if (!confirm(@js(__('program.swap_confirm', ['name' => ':n'])).replace(':n', a.name))) $event.preventDefault()">
                                @csrf
                                <input type="hidden" name="exercise_id" :value="a.id">
                                <button class="card flex w-full items-center gap-3 p-3 text-left">
                                    <span class="h-12 w-12 overflow-hidden rounded-lg bg-gray-800"><img x-show="a.image" :src="a.image" alt="" class="h-full w-full object-cover"></span>
                                    <span class="flex-1"><span class="block font-semibold" x-text="a.name"></span><span class="text-xs text-gray-400" x-text="a.equipment + ' · ' + a.level"></span></span>
                                </button>
                            </form>
                        </template>
                    </div>
                    <button type="button" class="btn-ghost mt-3 w-full" @click="sheet = null">{{ __('program.close') }}</button>
                </div>

                <form x-show="sheet === 'step'" x-cloak method="POST" :action="`{{ url('program/exercises') }}/${item?.id}/step`" class="mt-4">
                    @csrf
                    <p class="text-sm text-gray-400">{{ __('program.step_hint') }}</p>
                    <input type="number" name="step_kg" step="0.5" min="0.5" max="25" :value="item?.step" class="field mt-2" inputmode="decimal">
                    <button class="btn-primary mt-3 w-full">{{ __('program.save') }}</button>
                </form>

                <div x-show="sheet === 'history'" x-cloak class="mt-4">
                    <template x-if="!(histories[item?.id] || []).length"><p class="text-gray-300">{{ __('program.history_empty') }}</p></template>
                    <ul class="space-y-3">
                        <template x-for="h in (histories[item?.id] || [])" :key="h.at + h.text"><li class="text-sm"><span class="text-gray-500 num" x-text="h.at"></span><br><span x-text="h.text"></span></li></template>
                    </ul>
                    <button type="button" class="btn-ghost mt-3 w-full" @click="sheet = null">{{ __('program.close') }}</button>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
