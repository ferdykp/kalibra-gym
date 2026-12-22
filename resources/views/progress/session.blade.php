<x-app-layout>
    <x-slot name="header"><div class="flex items-center gap-3"><a href="{{ route('progress.history') }}" class="chip" aria-label="{{ __('progress.back') }}">←</a><h1 class="text-xl font-extrabold">{{ __('progress.session_title', ['type' => $session->session_type]) }}</h1></div></x-slot>
    <p class="mb-4 text-sm text-gray-400 num">{{ __('progress.sets_n', ['a' => $session->completed_working_sets, 'b' => $session->planned_working_sets]) }}</p>
    <div class="space-y-3">
        @foreach ($session->exercises->whereIn('status', ['done', 'skipped']) as $e)
            <section class="card card-pad">
                <p class="font-semibold">{{ $e->exercise->displayName() }} @if ($e->is_pr)<span class="badge ml-1">{{ __('progress.pr') }}</span>@endif</p>
                @if ($e->measure_type === 'cardio')
                    <p class="mt-1 text-sm text-gray-400">{{ __('program.cardio_minutes', ['n' => $e->cardio_minutes]) }}</p>
                @else
                    <table class="mt-2 w-full text-sm"><tbody>
                        @foreach ($e->sets->where('kind', 'working') as $s)
                            <tr class="border-t border-white/5"><td class="py-1.5 text-gray-400">{{ __('progress.set') }} {{ $s->set_no }}</td><td class="num py-1.5 text-right">{{ $s->weight_kg !== null ? rtrim(rtrim(number_format($s->weight_kg, 2, ',', ''), '0'), ',').' kg × ' : '' }}{{ $s->reps }}</td></tr>
                        @endforeach
                    </tbody></table>
                @endif
            </section>
        @endforeach
    </div>
</x-app-layout>
