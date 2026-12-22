<x-app-layout :title="__('progress.title')">
    <x-slot name="header"><x-page-header :title="__('progress.title')">
        <x-slot name="actions"><a href="{{ route('progress.history') }}" class="chip">{{ __('progress.tab_history') }}</a></x-slot>
    </x-page-header></x-slot>

    @if (count($exercises) === 0 && count($weeks) === 0)
        <p class="card card-pad mx-auto max-w-lg text-center text-gray-300">{{ __('progress.empty') }}</p>
    @else
        <div class="grid gap-6 xl:grid-cols-3">
            <section class="card card-pad flex flex-col xl:col-span-2">
                <div class="flex items-end justify-between gap-4"><div><p class="eyebrow">{{ __('progress.consistency') }}</p><p class="mt-1 text-sm text-gray-400">{{ __('progress.consistency_hint') }}</p></div></div>
                <div class="relative mt-5 h-56 flex-1 lg:min-h-[18rem]" x-data="consistencyChart(@js($weeks), @js(['planned' => __('progress.planned'), 'counted' => __('progress.counted')]))"><canvas x-ref="canvas" aria-label="{{ __('progress.consistency') }}" role="img"></canvas></div>
            </section>

            <section>
                <h2 class="eyebrow mb-3">{{ __('progress.records') }}</h2>
                @if (count($records))
                    <div class="grid grid-cols-2 gap-3 xl:grid-cols-1">
                        @foreach (array_slice($records, 0, 4) as $r)
                            <div class="card p-4"><p class="num display text-4xl text-brand-200">{{ rtrim(rtrim(number_format($r['weight'], 2, ',', ''), '0'), ',') }}<span class="ml-1 font-sans text-sm text-gray-400">kg</span></p><p class="mt-1 text-sm">{{ $r['name'] }}</p><p class="text-xs text-gray-500">{{ $r['date'] }}</p></div>
                        @endforeach
                    </div>
                @else
                    <p class="card card-pad text-sm text-gray-400">{{ __('progress.empty') }}</p>
                @endif
            </section>
        </div>

        <div class="mt-10 grid gap-8 lg:grid-cols-2">
            <section>
                <h2 class="eyebrow mb-3">{{ __('progress.exercises') }}</h2>
                <ul class="space-y-2">
                    @foreach ($exercises as $e)
                        <li>
                            <a href="{{ route('progress.exercise', $e['slug']) }}" class="card card-hover flex items-center justify-between gap-3 p-4">
                                <span class="min-w-0"><span class="block truncate font-semibold">{{ $e['name'] }}</span><span class="text-xs text-gray-400">{{ __('progress.sessions_n', ['n' => $e['sessions']]) }}</span></span>
                                <span class="text-right">
                                    @if ($e['weighted'] && $e['current'] !== null)
                                        <span class="num block text-xl">{{ rtrim(rtrim(number_format($e['current'], 2, ',', ''), '0'), ',') }} kg</span>
                                        <span class="text-xs {{ ($e['gain'] ?? 0) > 0 ? 'text-brand-200' : 'text-gray-500' }}">{{ ($e['gain'] ?? 0) > 0 ? __('progress.since_calibration', ['kg' => rtrim(rtrim(number_format($e['gain'], 2, ',', ''), '0'), ',')]) : __('progress.steady') }}</span>
                                    @else
                                        <span class="num block text-xl">{{ $e['last_reps'] ? max($e['last_reps']) : '—' }}</span>
                                    @endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section>
                <div class="mb-3 flex items-center justify-between"><h2 class="eyebrow">{{ __('progress.history') }}</h2><a class="text-sm text-brand-200 hover:text-brand-100" href="{{ route('progress.history') }}">{{ __('progress.tab_history') }} →</a></div>
                @include('progress.partials.session-list', ['sessions' => $history])
            </section>
        </div>
    @endif
</x-app-layout>
