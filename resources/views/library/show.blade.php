<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('library') }}" class="chip" aria-label="{{ __('library.back') }}">←</a>
            <h1 class="truncate text-lg font-extrabold">{{ $exercise->displayName() }}</h1>
        </div>
    </x-slot>

    @php
        $guide = $exercise->guide;
        $primary = $exercise->muscles->where('pivot.role', 'primary');
        $secondary = $exercise->muscles->where('pivot.role', 'secondary');
    @endphp

    <div x-data="{ term: null }" @term.window="term = $event.detail" @keydown.escape.window="term = null" class="space-y-6">
        <div class="grid grid-cols-2 gap-3">
            @foreach ([0 => 'start', 1 => 'end'] as $pos => $key)
                @php $img = $exercise->images->firstWhere('position', $pos)?->url(); @endphp
                <figure class="overflow-hidden rounded-2xl bg-gray-800">
                    @if ($img)<img src="{{ $img }}" alt="{{ $exercise->displayName() }} — {{ __('library.'.$key) }}" class="aspect-[4/3] w-full object-cover">
                    @else<div class="flex aspect-[4/3] items-center justify-center text-xs text-gray-500">{{ __('library.no_image') }}</div>@endif
                    <figcaption class="px-3 py-2 text-xs text-gray-400">{{ __('library.'.$key) }}</figcaption>
                </figure>
            @endforeach
        </div>

        <div>
            @if ($exercise->name_id)<p class="text-sm text-gray-400">{{ $exercise->name_en }}</p>@endif
            <div class="mt-2 flex flex-wrap gap-2">
                <span class="badge-muted">{{ __('library.levels')[$exercise->level] ?? '' }}</span>
                <span class="badge-muted">{{ $exercise->equipment_category }}</span>
                @if ($guide)<span class="badge">{{ __('library.guide_badge') }}</span>@endif
            </div>
            <dl class="mt-4 space-y-2 text-sm">
                <div><dt class="inline text-gray-400">{{ __('library.primary') }}:</dt> <dd class="inline font-medium">{{ $primary->pluck('name_id')->implode(', ') ?: '—' }}</dd></div>
                @if ($secondary->isNotEmpty())<div><dt class="inline text-gray-400">{{ __('library.secondary') }}:</dt> <dd class="inline">{{ $secondary->pluck('name_id')->implode(', ') }}</dd></div>@endif
            </dl>
        </div>

        @if ($exercise->needs_supervision)
            <p class="card card-pad border-amber-400/30 text-sm text-amber-200">{{ __('library.supervision') }}</p>
        @endif

        @if ($guide)
            <p class="text-xs text-gray-500">{{ __('library.term_tap') }}</p>
            <section class="card card-pad space-y-5">
                <div>
                    <h2 class="eyebrow">{{ __('library.guide.purpose') }}</h2>
                    <p class="mt-2 leading-relaxed">{{ $marker->mark($guide->purpose) }}</p>
                </div>
                @foreach (['setup' => 'ol', 'steps' => 'ol'] as $field => $tag)
                    <div>
                        <h2 class="eyebrow">{{ __('library.guide.'.$field) }}</h2>
                        <ol class="mt-2 list-decimal space-y-2 pl-5 leading-relaxed prose-id">
                            @foreach ($guide->$field as $line)<li>{{ $marker->mark($line) }}</li>@endforeach
                        </ol>
                    </div>
                @endforeach
                <div>
                    <h2 class="eyebrow">{{ __('library.guide.feel') }}</h2>
                    <p class="mt-2 leading-relaxed">{{ $marker->mark($guide->feel) }}</p>
                </div>
                @foreach (['mistakes', 'stop'] as $field)
                    <div>
                        <h2 class="eyebrow">{{ __('library.guide.'.$field) }}</h2>
                        <ul class="mt-2 list-disc space-y-2 pl-5 leading-relaxed prose-id">
                            @foreach ($guide->$field as $line)<li>{{ $marker->mark($line) }}</li>@endforeach
                        </ul>
                    </div>
                @endforeach
                <div>
                    <h2 class="eyebrow">{{ __('library.guide.breathing') }}</h2>
                    <p class="mt-2 leading-relaxed">{{ $marker->mark($guide->breathing) }}</p>
                </div>
            </section>
        @else
            <section class="card card-pad">
                <p class="mb-3 rounded-xl bg-white/5 p-3 text-sm text-gray-300">{{ __('library.no_guide') }}</p>
                <h2 class="eyebrow">{{ __('library.original_instructions') }}</h2>
                <ol class="mt-2 list-decimal space-y-2 pl-5 leading-relaxed text-gray-300">
                    @foreach ($exercise->instructions_en as $line)<li>{{ $line }}</li>@endforeach
                </ol>
            </section>
        @endif

        <p class="text-xs text-gray-500">{{ __('library.attribution') }}</p>

        {{-- Bottom sheet arti istilah --}}
        <div x-show="term" x-cloak class="fixed inset-0 z-50 flex items-end bg-black/60 backdrop-blur-sm" @click.self="term = null" x-transition.opacity>
            <div class="card card-pad w-full rounded-b-none pb-[calc(1.25rem+env(safe-area-inset-bottom))]" role="dialog" aria-modal="true">
                <p class="eyebrow" x-text="term?.term"></p>
                <p class="mt-2 text-lg leading-relaxed" x-text="term?.definition"></p>
                <button type="button" class="btn-primary mt-5 w-full" @click="term = null">{{ __('library.close') }}</button>
            </div>
        </div>
    </div>
</x-app-layout>
