<x-app-layout :title="__('routines.title')">
    <x-slot name="header"><x-page-header :eyebrow="__('routines.eyebrow')" :title="__('routines.title')">
        <x-slot name="actions"><a href="{{ route('routines.create') }}" class="btn-primary">{{ __('routines.new') }}</a></x-slot>
    </x-page-header></x-slot>

    <p class="mb-6 max-w-2xl text-sm text-gray-400">{{ __('routines.intro') }}</p>

    @if ($routines->isEmpty())
        <div class="card card-pad mx-auto max-w-lg text-center">
            <p class="text-gray-300">{{ __('routines.empty') }}</p>
            <a href="{{ route('routines.create') }}" class="btn-primary mt-4 inline-flex">{{ __('routines.new') }}</a>
        </div>
    @else
        <ul class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @foreach ($routines as $r)
                <li class="card card-pad flex flex-col">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="truncate text-xl font-bold">{{ $r->name }}</h2>
                            <p class="text-sm text-gray-400">{{ trans_choice('routines.exercises_n', $r->exercises->count(), ['n' => $r->exercises->count()]) }}</p>
                        </div>
                        <a href="{{ route('routines.edit', $r) }}" class="chip shrink-0">{{ __('routines.edit') }}</a>
                    </div>
                    <ul class="mt-4 flex-1 space-y-1.5 text-sm">
                        @foreach ($r->exercises->take(3) as $e)
                            <li class="flex justify-between gap-3"><span class="truncate">{{ $e->exercise->displayName() }}</span><span class="num shrink-0 font-semibold">{{ $e->sets }} × {{ $e->reps }}</span></li>
                        @endforeach
                        @if ($r->exercises->count() > 3)<li class="text-xs text-gray-500">{{ __('routines.more', ['n' => $r->exercises->count() - 3]) }}</li>@endif
                    </ul>
                    <form method="POST" action="{{ route('routines.start', $r) }}" class="mt-5">
                        @csrf
                        <button class="btn-primary w-full">{{ __('routines.start') }}</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
</x-app-layout>
