<x-app-layout :title="$detail['name']">
    <x-slot name="header"><x-page-header :title="$detail['name']" :back="route('progress')" /></x-slot>

    @php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ','); @endphp
    <p class="display-case max-w-3xl text-3xl leading-snug lg:text-4xl">{{ __('progress.summary.'.$detail['summary_key'], array_map(fn ($v) => is_numeric($v) ? $fmt($v) : $v, $detail['summary'])) }}</p>

    <div class="mt-8 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="card card-pad lg:col-span-2">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs text-gray-500">{{ __('progress.chart_tap') }}</p>
                <div class="flex gap-1.5">
                    @foreach (['4' => __('progress.range_4'), '12' => __('progress.range_12'), 'all' => __('progress.range_all')] as $key => $label)
                        <a href="{{ request()->fullUrlWithQuery(['range' => $key === 'all' ? null : $key]) }}" class="chip !min-h-[32px] !px-3 text-xs {{ (string) ($range ?? 'all') === $key ? 'chip-active' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            <div class="h-60 lg:h-80" x-data="lineChart(@js($detail['labels']), @js($detail['values']), @js($detail['weighted'] ? __('progress.chart_weight') : __('progress.chart_reps')), @js(array_map(fn ($u) => route('progress.session', $u), $detail['uuids'])))"><canvas x-ref="canvas" role="img" aria-label="{{ $detail['weighted'] ? __('progress.chart_weight') : __('progress.chart_reps') }}"></canvas></div>
        </section>
        <div class="space-y-6">
            @if ($detail['pr'])
                <div class="card card-pad"><span class="eyebrow">{{ __('progress.pr') }}</span><p class="num display mt-2 text-7xl text-brand-200">{{ $fmt($detail['pr']) }}<span class="ml-1 font-sans text-base text-gray-400">kg</span></p></div>
            @endif
            <section class="card card-pad">
                <p class="eyebrow">{{ __('progress.last_sets') }} <span class="ml-1 normal-case tracking-normal text-gray-500">{{ $detail['last_date'] }}</span></p>
                <table class="mt-3 w-full text-sm"><tbody>
                    @foreach ($detail['last_sets'] as $s)
                        <tr class="border-t hairline"><td class="py-2.5 text-gray-400">{{ __('progress.set') }} {{ $s['set_no'] }}</td><td class="num py-2.5 text-right">{{ $s['weight'] !== null ? $fmt($s['weight']).' kg × ' : '' }}{{ $s['reps'] }}</td></tr>
                    @endforeach
                </tbody></table>
            </section>
        </div>
    </div>
</x-app-layout>
