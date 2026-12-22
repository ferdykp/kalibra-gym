<x-app-layout :title="$exercise->displayName()">
    <x-slot name="header"><x-page-header :title="$exercise->displayName()" :eyebrow="$exercise->name_id ? $exercise->name_en : null" :back="route('library')" /></x-slot>

    @php
        $guide = $exercise->guide;
        $primary = $exercise->muscles->where('pivot.role', 'primary');
        $secondary = $exercise->muscles->where('pivot.role', 'secondary');
    @endphp

    <div x-data="{ term: null }" @term.window="term = $event.detail" @keydown.escape.window="term = null" class="grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-12">
        {{-- Media + meta --}}
        <div class="space-y-6 lg:sticky lg:top-32 lg:self-start">
            @php $urls = $exercise->images->map(fn ($i) => $i->url())->filter()->values()->all(); @endphp
            @if (count($urls) >= 2)
                <div><p class="eyebrow mb-2">{{ __('library.animate') }}</p><x-exercise-motion :images="$urls" :alt="$exercise->displayName()" class="card" /></div>
            @endif
            <div class="grid grid-cols-2 gap-3">
                @foreach ([0 => 'start', 1 => 'end'] as $pos => $key)
                    @php $img = $exercise->images->firstWhere('position', $pos)?->url(); @endphp
                    <figure class="card overflow-hidden">
                        @if ($img)<img src="{{ $img }}" alt="{{ $exercise->displayName() }} — {{ __('library.'.$key) }}" class="photo aspect-[4/3] w-full object-cover">
                        @else<div class="flex aspect-[4/3] items-center justify-center text-xs text-gray-500">{{ __('library.no_image') }}</div>@endif
                        <figcaption class="px-3 py-2 text-xs text-gray-400">{{ __('library.'.$key) }}</figcaption>
                    </figure>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-2">
                <span class="badge-muted">{{ __('library.levels')[$exercise->level] ?? '' }}</span>
                <span class="badge-muted">{{ $exercise->equipment_category }}</span>
                @if ($guide)<span class="badge">{{ __('library.guide_badge') }}</span>@endif
                <a href="{{ route('routines.create', ['exercise' => $exercise->id]) }}" class="chip ml-auto">+ {{ __('routines.add_to_routine') }}</a>
            </div>
            <div class="card card-pad flex items-center gap-5">
                <x-muscle-map :primary="$primary->pluck('code')->all()" :secondary="$secondary->pluck('code')->all()" class="w-40 shrink-0 sm:w-48" />
                <dl class="min-w-0 space-y-3 text-sm">
                    <div><dt class="flex items-center gap-2 text-[13px] font-semibold text-gray-400"><span class="h-2.5 w-2.5 rounded-full bg-brand-400"></span>{{ __('library.primary') }}</dt><dd class="mt-1 font-medium">{{ $primary->pluck('name_id')->implode(', ') ?: '—' }}</dd></div>
                    @if ($secondary->isNotEmpty())<div><dt class="flex items-center gap-2 text-[13px] font-semibold text-gray-400"><span class="h-2.5 w-2.5 rounded-full bg-brand-400/40"></span>{{ __('library.secondary') }}</dt><dd class="mt-1 text-gray-300">{{ $secondary->pluck('name_id')->implode(', ') }}</dd></div>@endif
                </dl>
            </div>
            @if ($exercise->needs_supervision)
                <p class="card card-pad border-warn-400/40 text-sm text-warn-200">{{ __('library.supervision') }}</p>
            @endif
            <p class="text-xs text-gray-500">{{ __('library.attribution') }}</p>
        </div>

        {{-- Panduan --}}
        <div>
            @if ($guide)
                <p class="mb-4 text-xs text-gray-500">{{ __('library.term_tap') }}</p>
                <section class="card card-pad space-y-7 lg:p-8">
                    <div><h2 class="eyebrow">{{ __('library.guide.purpose') }}</h2><p class="mt-2 text-lg leading-relaxed">{{ $marker->mark($guide->purpose) }}</p></div>
                    @foreach (['setup', 'steps'] as $field)
                        <div>
                            <h2 class="eyebrow">{{ __('library.guide.'.$field) }}</h2>
                            <ol class="mt-3 space-y-3">
                                @foreach ($guide->$field as $i => $line)
                                    <li class="flex gap-4 leading-relaxed"><span class="display mt-0.5 w-6 shrink-0 text-xl text-brand-300">{{ $i + 1 }}</span><span>{{ $marker->mark($line) }}</span></li>
                                @endforeach
                            </ol>
                        </div>
                    @endforeach
                    <div><h2 class="eyebrow">{{ __('library.guide.feel') }}</h2><p class="mt-2 leading-relaxed">{{ $marker->mark($guide->feel) }}</p></div>
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        @foreach (['mistakes', 'stop'] as $field)
                            <div class="rounded-xl border hairline bg-white/[.02] p-4">
                                <h2 class="eyebrow {{ $field === 'stop' ? '!text-warn-300' : '' }}">{{ __('library.guide.'.$field) }}</h2>
                                <ul class="mt-3 list-disc space-y-2 pl-5 text-sm leading-relaxed text-gray-300 prose-id">@foreach ($guide->$field as $line)<li>{{ $marker->mark($line) }}</li>@endforeach</ul>
                            </div>
                        @endforeach
                    </div>
                    <div><h2 class="eyebrow">{{ __('library.guide.breathing') }}</h2><p class="mt-2 leading-relaxed">{{ $marker->mark($guide->breathing) }}</p></div>
                </section>
            @else
                <section class="card card-pad lg:p-8">
                    <p class="mb-5 rounded-xl bg-white/[.05] p-4 text-sm text-gray-300">{{ __('library.no_guide') }}</p>
                    <h2 class="eyebrow">{{ __('library.original_instructions') }}</h2>
                    <ol class="mt-3 list-decimal space-y-3 pl-5 leading-relaxed text-gray-300">@foreach ($exercise->instructions_en as $line)<li>{{ $line }}</li>@endforeach</ol>
                </section>
            @endif
        </div>

        {{-- Arti istilah --}}
        <div x-show="term" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-black/65 backdrop-blur-sm sm:items-center" @click.self="term = null">
            <div class="card w-full max-w-md rounded-b-none p-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] sm:rounded-2xl sm:pb-6" role="dialog" aria-modal="true">
                <p class="eyebrow" x-text="term?.term"></p>
                <p class="display-case mt-3 text-3xl leading-snug" x-text="term?.definition"></p>
                <button type="button" class="btn-primary mt-6 w-full" @click="term = null">{{ __('library.close') }}</button>
            </div>
        </div>
    </div>
</x-app-layout>
