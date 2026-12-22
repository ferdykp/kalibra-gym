<x-app-layout>
    <x-slot name="header"><div class="flex items-center gap-3"><a href="{{ route('progress') }}" class="chip" aria-label="{{ __('progress.back') }}">←</a><h1 class="text-xl font-extrabold">{{ __('progress.history') }}</h1></div></x-slot>
    @include('progress.partials.session-list', ['sessions' => $sessions])
</x-app-layout>
