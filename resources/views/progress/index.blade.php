<x-app-layout :title="__('progress.title')">
    <x-slot name="header"><x-page-header :title="__('progress.title')">
        <x-slot name="actions"><a href="{{ route('progress.history') }}" class="chip">{{ __('progress.tab_history') }}</a></x-slot>
    </x-page-header></x-slot>


    @php
        $m = $calendar['month'];
        $lead = $m->dayOfWeekIso - 1;
        $dayClass = ['counted' => 'bg-brand-400 text-gray-950 font-bold', 'deload' => 'bg-brand-400/40 text-gray-50', 'free' => 'bg-ok-400/70 text-gray-950 font-bold', 'partial' => 'ring-1 ring-brand-400/60 text-gray-100'];
        $today = \Carbon\CarbonImmutable::now(auth()->user()->profile->timezone ?? 'Asia/Jakarta')->format('Y-m-d');
    @endphp
    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="card card-pad">
            <div class="flex items-center justify-between">
                <p class="eyebrow">{{ __('progress.calendar') }}</p>
                <div class="flex items-center gap-1">
                    <a href="{{ route('progress', ['month' => $m->subMonth()->format('Y-m')]) }}" class="chip h-9 w-9 justify-center px-0" aria-label="{{ __('progress.prev_month') }}">‹</a>
                    <span class="min-w-[7.5rem] text-center text-sm font-semibold">{{ $m->translatedFormat('F Y') }}</span>
                    <a href="{{ route('progress', ['month' => $m->addMonth()->format('Y-m')]) }}" class="chip h-9 w-9 justify-center px-0" aria-label="{{ __('progress.next_month') }}">›</a>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-7 gap-1.5 text-center text-xs">
                @foreach (__('progress.weekdays') as $wd)<span class="pb-1 text-gray-500">{{ $wd }}</span>@endforeach
                @for ($i = 0; $i < $lead; $i++)<span></span>@endfor
                @for ($d = $m; $d->month === $m->month; $d = $d->addDay())
                    @php $type = $calendar['days'][$d->format('Y-m-d')] ?? null; @endphp
                    <span class="grid aspect-square place-items-center rounded-lg {{ $type ? $dayClass[$type] : 'text-gray-400' }} {{ $d->format('Y-m-d') === $today ? 'outline outline-1 outline-gray-400' : '' }}" @if ($type) title="{{ __('progress.day_types.'.$type) }}" @endif>{{ $d->day }}</span>
                @endfor
            </div>
            <ul class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-400">
                @foreach (['counted', 'deload', 'free', 'partial'] as $t)<li class="flex items-center gap-1.5"><span class="h-3 w-3 rounded {{ $dayClass[$t] }}"></span>{{ __('progress.day_types.'.$t) }}</li>@endforeach
            </ul>
        </section>

        <section class="card card-pad flex flex-col">
            <p class="eyebrow">{{ __('progress.body_weight') }}</p>
            <form method="POST" action="{{ route('progress.body-weight') }}" class="mt-3 flex gap-2">
                @csrf
                <label class="sr-only" for="weight_kg">{{ __('progress.body_weight') }}</label>
                <input id="weight_kg" name="weight_kg" type="number" step="0.1" min="25" max="300" inputmode="decimal" required value="{{ old('weight_kg', auth()->user()->profile?->weight_kg) }}" class="field flex-1" placeholder="kg">
                <button class="btn-primary shrink-0">{{ __('progress.weight_save') }}</button>
            </form>
            <x-input-error :messages="$errors->get('weight_kg')" class="mt-2" />
            @if (count($bodyWeights) > 1)
                <div class="relative mt-4 h-44 flex-1" x-data="lineChart(@js(array_column($bodyWeights, 'label')), @js(array_column($bodyWeights, 'weight')), @js(__('progress.body_weight')))"><canvas x-ref="canvas" role="img" aria-label="{{ __('progress.body_weight') }}"></canvas></div>
            @else
                <p class="mt-4 text-sm text-gray-400">{{ __('progress.weight_hint') }}</p>
            @endif
        </section>
    </div>

    @if (count($exercises) === 0 && count($weeks) === 0)
        <p class="card card-pad mx-auto mt-6 max-w-lg text-center text-gray-300">{{ __('progress.empty') }}</p>
    @else
        <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
            <section class="card card-pad flex flex-col xl:col-span-2">
                <div class="flex items-end justify-between gap-4"><div><p class="eyebrow">{{ __('progress.consistency') }}</p><p class="mt-1 text-sm text-gray-400">{{ __('progress.consistency_hint') }}</p></div></div>
                <div class="relative mt-5 h-56 flex-1 lg:min-h-[18rem]" x-data="consistencyChart(@js($weeks), @js(['planned' => __('progress.planned'), 'counted' => __('progress.counted')]))"><canvas x-ref="canvas" aria-label="{{ __('progress.consistency') }}" role="img"></canvas></div>
            </section>

            <section>
                <h2 class="eyebrow mb-3">{{ __('progress.records') }}</h2>
                @if (count($records))
                    <div class="grid grid-cols-2 gap-3 xl:grid-cols-1">
                        @foreach (array_slice($records, 0, 4) as $r)
                            <div class="card p-4"><p class="num display text-4xl">{{ rtrim(rtrim(number_format($r['weight'], 2, ',', ''), '0'), ',') }}<span class="ml-1 font-sans text-sm text-gray-400">kg</span></p><p class="mt-1 text-sm">{{ $r['name'] }}</p><p class="text-xs text-gray-500">{{ $r['date'] }}</p>@if ($r['e1rm'])<p class="mt-1 text-xs text-gray-400">{{ __('progress.e1rm', ['kg' => rtrim(rtrim(number_format($r['e1rm'], 1, ',', ''), '0'), ',')]) }}</p>@endif</div>
                        @endforeach
                    </div>
                @else
                    <p class="card card-pad text-sm text-gray-400">{{ __('progress.empty') }}</p>
                @endif
            </section>
        </div>

        <section class="card card-pad mt-6">
            <p class="eyebrow">{{ __('progress.volume') }}</p>
            <p class="mt-1 text-sm text-gray-400">{{ __('progress.volume_hint') }}</p>
            <div class="relative mt-5 h-52" x-data="volumeChart(@js($volume), @js(__('progress.volume')))"><canvas x-ref="canvas" role="img" aria-label="{{ __('progress.volume') }}"></canvas></div>
        </section>

        <section class="mt-10">
            <h2 class="eyebrow mb-3">{{ __('progress.achievements_title') }}</h2>
            <ul class="grid grid-cols-3 gap-2.5 sm:grid-cols-5 xl:grid-cols-9">
                @foreach (\App\Domain\Progress\Actions\AwardAchievements::CODES as $code)
                    @php $got = isset($achievements[$code]); [$title, $desc] = __("progress.achievements.{$code}"); @endphp
                    <li class="card flex flex-col items-center gap-2 p-3 text-center {{ $got ? '' : 'opacity-45' }}" title="{{ $desc }}">
                        <span class="grid h-11 w-11 place-items-center rounded-full {{ $got ? 'bg-brand-400/15 text-brand-300' : 'bg-gray-800 text-gray-500' }}">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4ZM7 6H4a3 3 0 0 0 3 4M17 6h3a3 3 0 0 1-3 4"/></svg>
                        </span>
                        <span class="text-xs font-semibold leading-tight">{{ $title }}</span>
                        <span class="text-[10px] text-gray-500">{{ $got ? \Carbon\Carbon::parse($achievements[$code])->translatedFormat('j M') : __('progress.locked') }}</span>
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="mt-10 grid grid-cols-1 gap-8 lg:grid-cols-2">
            <section>
                <h2 class="eyebrow mb-3">{{ __('progress.exercises') }}</h2>
                <ul>
                    @foreach ($exercises as $i => $e)
                        <li>
                            <a href="{{ route('progress.exercise', $e['slug']) }}" class="flex items-center gap-3.5 border-b hairline py-3 transition hover:bg-white/[.02]">
                                <span class="h-12 w-12 shrink-0 overflow-hidden rounded-xl bg-gray-800"><x-exercise-thumb :src="$e['images'][0] ?? null" :src2="$e['images'][1] ?? null" :delay="($i % 6) * 0.3" /></span>
                                <span class="min-w-0 flex-1"><span class="block truncate font-semibold">{{ $e['name'] }}</span><span class="text-xs text-gray-400">{{ __('progress.sessions_n', ['n' => $e['sessions']]) }}</span></span>
                                <span class="text-right">
                                    @if ($e['weighted'] && $e['current'] !== null)
                                        <span class="num block text-lg">{{ rtrim(rtrim(number_format($e['current'], 2, ',', ''), '0'), ',') }} kg</span>
                                        <span class="text-xs {{ ($e['gain'] ?? 0) > 0 ? 'text-ok-400' : 'text-gray-500' }}">{{ ($e['gain'] ?? 0) > 0 ? __('progress.since_calibration', ['kg' => rtrim(rtrim(number_format($e['gain'], 2, ',', ''), '0'), ',')]) : __('progress.steady') }}</span>
                                    @else
                                        <span class="num block text-lg">{{ $e['last_reps'] ? max($e['last_reps']) : '—' }}</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section>
                <div class="mb-3 flex items-center justify-between"><h2 class="eyebrow">{{ __('progress.history') }}</h2><a class="text-sm font-medium text-gray-300 hover:text-gray-50" href="{{ route('progress.history') }}">{{ __('progress.tab_history') }} →</a></div>
                @include('progress.partials.session-list', ['sessions' => $history])
            </section>
        </div>
    @endif
</x-app-layout>
