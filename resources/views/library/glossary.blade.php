<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('library') }}" class="chip" aria-label="{{ __('library.back') }}">←</a>
            <h1 class="text-xl font-extrabold">{{ __('library.glossary') }}</h1>
        </div>
    </x-slot>
    <p class="mb-4 text-gray-400">{{ __('library.glossary_intro') }}</p>
    <dl class="space-y-3">
        @foreach ($terms as $t)
            <div id="{{ $t->slug }}" class="card card-pad">
                <dt class="font-bold text-brand-300">{{ $t->term }}</dt>
                <dd class="mt-1 text-gray-300">{{ $t->definition }}</dd>
            </div>
        @endforeach
    </dl>
</x-app-layout>
