<x-app-layout>
    <x-slot name="header"><div class="flex items-center gap-3"><a href="{{ route('progress') }}" class="chip" aria-label="{{ __('progress.back') }}">←</a><h1 class="truncate text-lg font-extrabold">{{ $detail['name'] }}</h1></div></x-slot>

    @php $fmt = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ','); @endphp
    <p class="text-lg leading-relaxed">{{ __('progress.summary.'.$detail['summary_key'], array_map(fn ($v) => is_numeric($v) ? $fmt($v) : $v, $detail['summary'])) }}</p>

    <section class="card card-pad mt-5">
        <div class="h-52" x-data="lineChart(@js($detail['labels']), @js($detail['values']), @js($detail['weighted'] ? __('progress.chart_weight') : __('progress.chart_reps')))"><canvas x-ref="canvas" role="img" aria-label="{{ $detail['weighted'] ? __('progress.chart_weight') : __('progress.chart_reps') }}"></canvas></div>
    </section>

    @if ($detail['pr'])
        <div class="card card-pad mt-4 flex items-center justify-between"><span class="eyebrow">{{ __('progress.pr') }}</span><span class="num text-2xl text-brand-300">{{ $fmt($detail['pr']) }} kg</span></div>
    @endif

    <section class="card card-pad mt-4">
        <p class="eyebrow">{{ __('progress.last_sets') }} <span class="ml-1 normal-case tracking-normal text-gray-500">{{ $detail['last_date'] }}</span></p>
        <table class="mt-3 w-full text-sm"><tbody>
            @foreach ($detail['last_sets'] as $s)
                <tr class="border-t border-white/5"><td class="py-2 text-gray-400">{{ __('progress.set') }} {{ $s['set_no'] }}</td><td class="num py-2 text-right">{{ $s['weight'] !== null ? $fmt($s['weight']).' kg × ' : '' }}{{ $s['reps'] }}</td></tr>
            @endforeach
        </tbody></table>
    </section>
</x-app-layout>
