<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h1 class="text-xl font-extrabold">{{ __('library.title') }}</h1>
            <a href="{{ route('library.glossary') }}" class="chip">{{ __('library.glossary') }}</a>
        </div>
    </x-slot>

    @php
        $active = collect($filters)->filter(fn ($v) => $v !== null && $v !== '' && $v !== false)->except('q');
    @endphp

    <form method="GET" x-data="{ open: {{ $active->isNotEmpty() ? 'true' : 'false' }} }" class="space-y-3">
        <div class="flex gap-2">
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('library.search') }}" class="field" aria-label="{{ __('library.search') }}">
            <button type="button" @click="open = !open" class="btn-ghost shrink-0 px-4" :aria-expanded="open" aria-label="Filter">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M7 12h10M10 18h4"/></svg>
                @if ($active->isNotEmpty())<span class="badge">{{ $active->count() }}</span>@endif
            </button>
        </div>

        <div x-show="open" x-cloak class="card card-pad grid gap-3 sm:grid-cols-3">
            <label class="text-xs text-gray-400">{{ __('library.muscle') }}
                <select name="muscle" class="field mt-1">
                    <option value="">{{ __('library.all') }}</option>
                    @foreach ($muscles as $m)<option value="{{ $m->code }}" @selected(($filters['muscle'] ?? '') === $m->code)>{{ $m->name_id }}</option>@endforeach
                </select>
            </label>
            <label class="text-xs text-gray-400">{{ __('library.equipment') }}
                <select name="equipment" class="field mt-1">
                    <option value="">{{ __('library.all') }}</option>
                    @foreach ($equipmentOptions as $e)<option value="{{ $e }}" @selected(($filters['equipment'] ?? '') === $e)>{{ $e }}</option>@endforeach
                </select>
            </label>
            <label class="text-xs text-gray-400">{{ __('library.level') }}
                <select name="level" class="field mt-1">
                    <option value="">{{ __('library.all') }}</option>
                    @foreach (__('library.levels') as $k => $label)<option value="{{ $k }}" @selected((int) ($filters['level'] ?? 0) === $k)>{{ $label }}</option>@endforeach
                </select>
            </label>
            <label class="flex min-h-[48px] items-center gap-3 text-sm sm:col-span-3">
                <input type="checkbox" name="guide" value="1" @checked(! empty($filters['guide'])) class="h-5 w-5 rounded border-white/20 bg-gray-800 text-brand-400 focus:ring-brand-400">
                {{ __('library.guide_only') }}
            </label>
            <div class="flex gap-2 sm:col-span-3">
                <button class="btn-primary flex-1">OK</button>
                <a href="{{ route('library') }}" class="btn-ghost">{{ __('library.reset') }}</a>
            </div>
        </div>
    </form>

    <ul class="mt-5 grid gap-3 sm:grid-cols-2">
        @forelse ($exercises as $ex)
            @php $img = $ex->images->first()?->url(); $primary = $ex->muscles->where('pivot.role', 'primary')->pluck('name_id')->take(2)->implode(', '); @endphp
            <li>
                <a href="{{ route('library.show', $ex) }}" class="card flex items-center gap-4 p-3 transition hover:border-brand-400/30">
                    <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-gray-800">
                        @if ($img)<img src="{{ $img }}" alt="" loading="lazy" class="h-full w-full object-cover">@endif
                    </div>
                    <div class="min-w-0">
                        <p class="truncate font-semibold">{{ $ex->displayName() }}</p>
                        @if ($ex->name_id)<p class="truncate text-xs text-gray-500">{{ $ex->name_en }}</p>@endif
                        <p class="mt-1 truncate text-xs text-gray-400">{{ $primary ?: $ex->equipment_category }}</p>
                        @if ($ex->guide_exists)<span class="badge mt-1.5">{{ __('library.guide_badge') }}</span>@endif
                    </div>
                </a>
            </li>
        @empty
            <li class="card card-pad text-center text-gray-400 sm:col-span-2">{{ __('library.empty') }}</li>
        @endforelse
    </ul>

    @if ($exercises->hasMorePages())
        <a href="{{ $exercises->nextPageUrl() }}" class="btn-ghost mt-5 w-full">{{ __('library.load_more') }}</a>
    @endif
    @if ($exercises->currentPage() > 1)
        <a href="{{ $exercises->previousPageUrl() }}" class="mt-3 block text-center text-sm text-gray-400">← {{ __('library.back') }}</a>
    @endif
</x-app-layout>
