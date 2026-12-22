<x-guest-layout>
    <div class="text-center">
        <p class="eyebrow">{{ __('pwa.offline_eyebrow') }}</p>
        <h1 class="mt-2 text-2xl font-extrabold">{{ __('pwa.offline_title') }}</h1>
        <p class="mt-3 leading-relaxed text-gray-300">{{ __('pwa.offline_body') }}</p>
        <button onclick="location.reload()" class="btn-primary mt-6 w-full">{{ __('pwa.retry') }}</button>
    </div>
</x-guest-layout>
