<x-app-layout :title="__('library.glossary')">
    <x-slot name="header"><x-page-header :title="__('library.glossary')" :back="route('library')" /></x-slot>
    <p class="mb-8 max-w-2xl text-lg text-gray-400">{{ __('library.glossary_intro') }}</p>
    <dl class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($terms as $t)
            <div id="{{ $t->slug }}" class="card card-pad">
                <dt class="display text-2xl text-brand-200">{{ $t->term }}</dt>
                <dd class="mt-2 leading-relaxed text-gray-300">{{ $t->definition }}</dd>
            </div>
        @endforeach
    </dl>
</x-app-layout>
