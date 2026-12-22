<x-guest-layout :title="__('onboarding.disclaimer_title')">
    <p class="eyebrow">Kalibra</p>
    <h1 class="display mt-3 text-4xl lg:text-5xl">{{ __('onboarding.disclaimer_title') }}</h1>
    <div class="card card-pad mt-6">
        <p class="leading-relaxed text-gray-300">{{ __('onboarding.disclaimer') }}</p>
    </div>
    <form method="POST" action="{{ route('disclaimer.accept') }}" class="mt-8">
        @csrf
        <button class="btn-primary w-full min-h-[56px] text-base">{{ __('onboarding.disclaimer_ok') }}</button>
    </form>
</x-guest-layout>
