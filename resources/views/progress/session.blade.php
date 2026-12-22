<x-app-layout :title="__('progress.session_title', ['type' => $session->session_type])">
    <x-slot name="header"><x-page-header :title="__('progress.session_title', ['type' => $session->session_type])" :eyebrow="__('progress.sets_n', ['a' => $session->completed_working_sets, 'b' => $session->planned_working_sets])" :back="route('progress.history')" /></x-slot>
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($session->exercises->whereIn('status', ['done', 'skipped']) as $e)
            <section class="card card-pad">
                <p class="font-semibold">{{ $e->exercise->displayName() }} @if ($e->is_pr)<span class="badge ml-1">{{ __('progress.pr') }}</span>@endif</p>
                @if ($e->measure_type === 'cardio')
                    <p class="mt-2 text-sm text-gray-400">{{ __('program.cardio_minutes', ['n' => $e->cardio_minutes]) }}</p>
                @else
                    <table class="mt-3 w-full text-sm"><tbody>
                        @foreach ($e->sets->where('kind', 'working') as $s)
                            <tr class="border-t hairline"><td class="py-2 text-gray-400">{{ __('progress.set') }} {{ $s->set_no }}</td><td class="num py-2 text-right">{{ $s->weight_kg !== null ? rtrim(rtrim(number_format($s->weight_kg, 2, ',', ''), '0'), ',').' kg × ' : '' }}{{ $s->reps }}</td></tr>
                        @endforeach
                    </tbody></table>
                @endif
            </section>
        @endforeach
    </div>
</x-app-layout>
