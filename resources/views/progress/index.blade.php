<x-app-layout>
    <x-slot name="header"><h1 class="text-xl font-extrabold">{{ __('progress.title') }}</h1></x-slot>

    @if (count($exercises) === 0 && count($weeks) === 0)
        <p class="card card-pad text-center text-gray-300">{{ __('progress.empty') }}</p>
    @else
        <section class="card card-pad">
            <p class="eyebrow">{{ __('progress.consistency') }}</p>
            <p class="mt-1 text-sm text-gray-400">{{ __('progress.consistency_hint') }}</p>
            <div class="mt-4 h-52" x-data="consistencyChart(@js($weeks), @js(['planned' => __('progress.planned'), 'counted' => __('progress.counted')]))"><canvas x-ref="canvas" aria-label="{{ __('progress.consistency') }}" role="img"></canvas></div>
        </section>

        @if (count($records))
            <section class="mt-6">
                <h2 class="eyebrow mb-3">{{ __('progress.records') }}</h2>
                <div class="flex gap-3 overflow-x-auto pb-1">
                    @foreach (array_slice($records, 0, 6) as $r)
                        <div class="card min-w-[9rem] p-4"><p class="num text-3xl text-brand-300">{{ rtrim(rtrim(number_format($r['weight'], 2, ',', ''), '0'), ',') }}<span class="ml-1 text-sm text-gray-400">kg</span></p><p class="mt-1 text-sm">{{ $r['name'] }}</p><p class="text-xs text-gray-500">{{ $r['date'] }}</p></div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="mt-6">
            <h2 class="eyebrow mb-3">{{ __('progress.exercises') }}</h2>
            <ul class="space-y-2">
                @foreach ($exercises as $e)
                    <li>
                        <a href="{{ route('progress.exercise', $e['slug']) }}" class="card flex items-center justify-between gap-3 p-4 transition hover:border-brand-400/30">
                            <span class="min-w-0"><span class="block truncate font-semibold">{{ $e['name'] }}</span><span class="text-xs text-gray-400">{{ __('progress.sessions_n', ['n' => $e['sessions']]) }}</span></span>
                            <span class="text-right">
                                @if ($e['weighted'] && $e['current'] !== null)
                                    <span class="num block text-xl">{{ rtrim(rtrim(number_format($e['current'], 2, ',', ''), '0'), ',') }} kg</span>
                                    <span class="text-xs {{ ($e['gain'] ?? 0) > 0 ? 'text-brand-300' : 'text-gray-500' }}">{{ ($e['gain'] ?? 0) > 0 ? __('progress.since_calibration', ['kg' => rtrim(rtrim(number_format($e['gain'], 2, ',', ''), '0'), ',')]) : __('progress.steady') }}</span>
                                @else
                                    <span class="num block text-xl">{{ $e['last_reps'] ? max($e['last_reps']) : '—' }}</span>
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="mt-6">
            <div class="mb-3 flex items-center justify-between"><h2 class="eyebrow">{{ __('progress.history') }}</h2><a class="text-sm text-brand-300" href="{{ route('progress.history') }}">{{ __('progress.tab_history') }} →</a></div>
            @include('progress.partials.session-list', ['sessions' => $history])
        </section>
    @endif
</x-app-layout>
