<x-app-layout :title="__('library.title')">
    <x-slot name="header">
        <x-page-header :eyebrow="number_format($exercises->total(), 0, ',', '.').' exercise'" :title="__('library.title')">
            <x-slot name="actions"><a href="{{ route('library.glossary') }}" class="chip hidden sm:inline-flex">{{ __('library.glossary') }}</a></x-slot>
        </x-page-header>
    </x-slot>

    @php $active = collect($filters)->filter(fn ($v) => $v !== null && $v !== '' && $v !== false)->except('q'); @endphp

    <form method="GET" x-data="{ open: {{ $active->isNotEmpty() ? 'true' : 'false' }} }" class="lg:grid lg:grid-cols-[17rem_minmax(0,1fr)] lg:items-start lg:gap-10">
        {{-- Pencarian + filter --}}
        <aside class="space-y-3 lg:sticky lg:top-32">
            <div class="flex gap-2">
                <div class="relative flex-1">
                    <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                    <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('library.search') }}" class="field pl-11" aria-label="{{ __('library.search') }}">
                </div>
                <button type="button" @click="open = !open" class="btn-ghost shrink-0 px-4 lg:hidden" :aria-expanded="open" aria-label="Filter">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 6h16M7 12h10M10 18h4"/></svg>
                    @if ($active->isNotEmpty())<span class="badge">{{ $active->count() }}</span>@endif
                </button>
            </div>

            <a href="{{ route('library.glossary') }}" class="flex items-center justify-between rounded-xl px-1 text-sm text-brand-200 sm:hidden">{{ __('library.glossary') }} <span aria-hidden="true">→</span></a>
            <div :class="open ? 'block' : 'hidden'" class="card card-pad space-y-4 lg:!block">
                <label class="block text-xs font-medium text-gray-500">{{ __('library.muscle') }}
                    <select name="muscle" class="field mt-1.5 normal-case tracking-normal"><option value="">{{ __('library.all') }}</option>@foreach ($muscles as $m)<option value="{{ $m->code }}" @selected(($filters['muscle'] ?? '') === $m->code)>{{ $m->name_id }}</option>@endforeach</select>
                </label>
                <label class="block text-xs font-medium text-gray-500">{{ __('library.equipment') }}
                    <select name="equipment" class="field mt-1.5 normal-case tracking-normal"><option value="">{{ __('library.all') }}</option>@foreach ($equipmentOptions as $e)<option value="{{ $e }}" @selected(($filters['equipment'] ?? '') === $e)>{{ $e }}</option>@endforeach</select>
                </label>
                <label class="block text-xs font-medium text-gray-500">{{ __('library.level') }}
                    <select name="level" class="field mt-1.5 normal-case tracking-normal"><option value="">{{ __('library.all') }}</option>@foreach (__('library.levels') as $k => $label)<option value="{{ $k }}" @selected((int) ($filters['level'] ?? 0) === $k)>{{ $label }}</option>@endforeach</select>
                </label>
                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-sm">
                    <input type="checkbox" name="mine" value="1" @checked(! empty($filters['mine'])) class="h-5 w-5 rounded-md border-white/20 bg-white/5 text-brand-400 focus:ring-brand-300">
                    {{ __('library.mine') }}
                </label>
                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-sm">
                    <input type="checkbox" name="guide" value="1" @checked(! empty($filters['guide'])) class="h-5 w-5 rounded-md border-white/20 bg-white/5 text-brand-400 focus:ring-brand-300">
                    {{ __('library.guide_only') }}
                </label>
                <div class="flex gap-2"><button class="btn-primary flex-1">OK</button><a href="{{ route('library') }}" class="btn-ghost">{{ __('library.reset') }}</a></div>
            </div>
        </aside>

        {{-- Hasil --}}
        <section class="mt-6 lg:mt-0">
            {{-- Kategori bagian tubuh --}}
            @php $q = collect($filters)->except(['region', 'page'])->filter(fn ($v) => $v !== null && $v !== ''); @endphp
            <nav class="mb-4 flex gap-2 overflow-x-auto pb-1" aria-label="{{ __('library.region') }}">
                <a href="{{ route('library', $q->all()) }}" class="chip shrink-0 {{ empty($filters['region']) ? 'chip-active' : '' }}">{{ __('library.all') }}</a>
                @foreach (__('library.regions') as $key => $label)
                    <a href="{{ route('library', $q->merge(['region' => $key])->all()) }}" class="chip shrink-0 {{ ($filters['region'] ?? null) === $key ? 'chip-active' : '' }}">{{ $label }}</a>
                @endforeach
            </nav>
            @if (! empty($filters['region']))<input type="hidden" name="region" value="{{ $filters['region'] }}">@endif
            <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($exercises as $ex)
                    @php $img = $ex->images->first()?->url(); $primary = $ex->muscles->where('pivot.role', 'primary')->pluck('name_id')->take(2)->implode(', '); @endphp
                    <li>
                        <a href="{{ route('library.show', $ex) }}" class="card card-hover group flex h-full items-center gap-4 p-3 sm:flex-col sm:items-stretch sm:gap-0 sm:p-0">
                            <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-gray-800 sm:h-44 sm:w-full sm:rounded-b-none sm:rounded-t-2xl">
                                <x-exercise-thumb :src="$img" class="transition duration-500 group-hover:scale-105" />
                            </div>
                            <div class="min-w-0 sm:p-4">
                                @if ($ex->guide_exists)<span class="mb-0.5 inline-flex items-center gap-1.5 text-[11px] font-semibold text-brand-300"><span class="h-1.5 w-1.5 rounded-full bg-brand-400"></span>{{ __('library.guide_badge') }}</span>@endif
                                <p class="truncate font-semibold">{{ $ex->displayName() }}</p>
                                @if ($ex->name_id)<p class="truncate text-xs text-gray-500">{{ $ex->name_en }}</p>@endif
                                <p class="mt-1 truncate text-xs text-gray-400">{{ $primary ?: $ex->equipment_category }}</p>
                            </div>
                        </a>
                    </li>
                @empty
                    <li class="card card-pad text-center text-gray-400 sm:col-span-2 xl:col-span-3">{{ __('library.empty') }}</li>
                @endforelse
            </ul>

            <div class="mt-6 flex flex-col items-center gap-3">
                @if ($exercises->hasMorePages())<a href="{{ $exercises->nextPageUrl() }}" class="btn-ghost w-full sm:w-auto sm:px-12">{{ __('library.load_more') }}</a>@endif
                @if ($exercises->currentPage() > 1)<a href="{{ $exercises->previousPageUrl() }}" class="text-sm text-gray-400 hover:text-gray-100">← {{ __('library.back') }}</a>@endif
            </div>
        </section>
    </form>
</x-app-layout>
