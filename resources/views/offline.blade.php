<x-guest-layout :title="__('pwa.offline_title')">
    <p class="eyebrow">{{ __('pwa.offline_eyebrow') }}</p>
    <h1 class="display mt-3 text-5xl">{{ __('pwa.offline_title') }}</h1>
    <p class="mt-4 leading-relaxed text-gray-300">{{ __('pwa.offline_body') }}</p>
    <button onclick="location.reload()" class="btn-primary mt-8 w-full">{{ __('pwa.retry') }}</button>
</x-guest-layout>
