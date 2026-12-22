<x-guest-layout>
    <h1 class="text-2xl font-extrabold">{{ __('onboarding.disclaimer_title') }}</h1>
    <p class="mt-4 leading-relaxed text-gray-300">{{ __('onboarding.disclaimer') }}</p>
    <form method="POST" action="{{ route('disclaimer.accept') }}" class="mt-8">
        @csrf
        <button class="btn-primary w-full min-h-[56px]">{{ __('onboarding.disclaimer_ok') }}</button>
    </form>
</x-guest-layout>
