<x-app-layout :title="__('library.glossary')">
    <x-slot name="header"><x-page-header :title="__('library.glossary')" :back="route('library')" /></x-slot>
    <p class="mb-6 max-w-2xl text-gray-400 lg:mb-8 lg:text-lg">{{ __('library.glossary_intro') }}</p>
    <dl class="grid grid-cols-1 gap-3 md:grid-cols-2 md:gap-4 xl:grid-cols-3">
        @foreach ($terms as $t)
            <div id="{{ $t->slug }}" class="card scroll-mt-28 p-4 lg:p-6">
                <dt class="display text-2xl text-brand-200 lg:text-3xl">{{ $t->term }}</dt>
                <dd class="mt-1.5 text-[15px] leading-relaxed text-gray-300">{{ $t->definition }}</dd>
            </div>
        @endforeach
    </dl>
</x-app-layout>
