<x-app-layout :title="__('progress.title')">
    <x-slot name="header"><x-page-header :title="__('progress.title')">
        <x-slot name="actions"><a href="{{ route('progress.history') }}" class="chip">{{ __('progress.tab_history') }}</a></x-slot>
    </x-page-header></x-slot>

    @if (count($exercises) === 0 && count($weeks) === 0)
        <p class="card card-pad mx-auto max-w-lg text-center text-gray-300">{{ __('progress.empty') }}</p>
    @else
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <section class="card card-pad flex flex-col xl:col-span-2">
                <div class="flex items-end justify-between gap-4"><div><p class="eyebrow">{{ __('progress.consistency') }}</p><p class="mt-1 text-sm text-gray-400">{{ __('progress.consistency_hint') }}</p></div></div>
                <div class="relative mt-5 h-56 flex-1 lg:min-h-[18rem]" x-data="consistencyChart(@js($weeks), @js(['planned' => __('progress.planned'), 'counted' => __('progress.counted')]))"><canvas x-ref="canvas" aria-label="{{ __('progress.consistency') }}" role="img"></canvas></div>
            </section>

            <section>
                <h2 class="eyebrow mb-3">{{ __('progress.records') }}</h2>
                @if (count($records))
                    <div class="grid grid-cols-2 gap-3 xl:grid-cols-1">
                        @foreach (array_slice($records, 0, 4) as $r)
                            <div class="card p-4"><p class="num display text-4xl">{{ rtrim(rtrim(number_format($r['weight'], 2, ',', ''), '0'), ',') }}<span class="ml-1 font-sans text-sm text-gray-400">kg</span></p><p class="mt-1 text-sm">{{ $r['name'] }}</p><p class="text-xs text-gray-500">{{ $r['date'] }}</p></div>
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
