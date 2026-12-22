<x-app-layout :title="$routine->exists ? __('routines.edit_title') : __('routines.new')">
    <x-slot name="header"><x-page-header :eyebrow="__('routines.title')" :title="$routine->exists ? __('routines.edit_title') : __('routines.new')" /></x-slot>

    <form method="POST" action="{{ $routine->exists ? route('routines.update', $routine) : route('routines.store') }}" class="mx-auto max-w-2xl space-y-6"
          x-data="routineForm(@js($rows), @js($catalog), {{ (int) config('training.routines.max_exercises') }}, @js(['sets' => (int) config('training.routines.default_sets'), 'reps' => (int) config('training.routines.default_reps'), 'rest_seconds' => (int) config('training.routines.default_rest')]))">
        @csrf
        @if ($routine->exists) @method('PUT') @endif

        <label class="block text-sm font-medium">{{ __('routines.name') }}
            <input name="name" value="{{ old('name', $routine->name) }}" maxlength="60" required class="field mt-1.5" placeholder="{{ __('routines.name_placeholder') }}">
        </label>
        <x-input-error :messages="$errors->get('name')" />

        <section>
            <p class="eyebrow mb-2">{{ __('routines.exercises') }}</p>
            <x-input-error :messages="$errors->get('exercises')" class="mb-2" />
            <ol class="space-y-3">
                <template x-for="(row, i) in rows" :key="row.key">
                    <li class="card p-4">
                        <div class="flex items-start justify-between gap-3">
                            <p class="min-w-0 font-semibold"><span class="num mr-2 text-gray-500" x-text="i + 1"></span><span x-text="nameOf(row.exercise_id)"></span></p>
                            <div class="flex shrink-0 gap-1">
                                <button type="button" class="chip h-9 w-9 justify-center px-0" @click="move(i, -1)" :disabled="i === 0" aria-label="{{ __('routines.up') }}">↑</button>
                                <button type="button" class="chip h-9 w-9 justify-center px-0" @click="move(i, 1)" :disabled="i === rows.length - 1" aria-label="{{ __('routines.down') }}">↓</button>
                                <button type="button" class="chip h-9 w-9 justify-center px-0 text-red-300" @click="rows.splice(i, 1)" aria-label="{{ __('routines.remove') }}">✕</button>
                            </div>
                        </div>
                        <input type="hidden" :name="`exercises[${i}][exercise_id]`" :value="row.exercise_id">
                        <div class="mt-3 grid grid-cols-3 gap-2 text-xs text-gray-400">
                            <label>{{ __('routines.sets') }}<input type="number" min="1" max="10" required class="field mt-1" :name="`exercises[${i}][sets]`" x-model.number="row.sets"></label>
                            <label>{{ __('routines.reps') }}<input type="number" min="1" max="100" required class="field mt-1" :name="`exercises[${i}][reps]`" x-model.number="row.reps"></label>
                            <label>{{ __('routines.rest') }}<input type="number" min="0" max="600" step="15" required class="field mt-1" :name="`exercises[${i}][rest_seconds]`" x-model.number="row.rest_seconds"></label>
                        </div>
                    </li>
                </template>
            </ol>
            <p x-show="rows.length === 0" class="card card-pad text-center text-sm text-gray-400">{{ __('routines.no_exercises') }}</p>
        </section>

        <section class="card card-pad" x-show="rows.length < max">
            <label class="block text-sm font-medium">{{ __('routines.add') }}
                <input type="search" x-model="q" class="field mt-1.5" placeholder="{{ __('routines.search') }}" autocomplete="off">
            </label>
            <ul class="mt-2 max-h-72 overflow-y-auto" x-show="q.trim().length >= 2">
                <template x-for="ex in results()" :key="ex.id">
                    <li><button type="button" @click="add(ex.id)" class="flex w-full items-center justify-between gap-3 border-b hairline py-2.5 text-left text-sm hover:bg-white/[.03]">
                        <span class="min-w-0"><span class="block truncate font-medium" x-text="ex.name"></span><span class="block truncate text-xs text-gray-500" x-text="ex.alt"></span></span>
                        <span class="shrink-0 text-xs text-gray-400" x-text="ex.eq"></span>
                    </button></li>
                </template>
                <li x-show="results().length === 0" class="py-3 text-sm text-gray-400">{{ __('library.empty') }}</li>
            </ul>
        </section>

        <div class="flex flex-wrap items-center gap-3">
            <button class="btn-primary" :disabled="rows.length === 0">{{ __('routines.save') }}</button>
            <a href="{{ route('routines') }}" class="btn-ghost">{{ __('routines.cancel') }}</a>
        </div>
    </form>

    @if ($routine->exists)
        <form method="POST" action="{{ route('routines.destroy', $routine) }}" class="mx-auto mt-10 max-w-2xl" onsubmit="return confirm(@js(__('routines.delete_confirm')))">
            @csrf @method('DELETE')
            <button class="text-sm text-red-300 hover:text-red-200">{{ __('routines.delete') }}</button>
        </form>
    @endif
</x-app-layout>
