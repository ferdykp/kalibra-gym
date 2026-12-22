<x-guest-layout :title="__('authui.confirm_title')">
    <h1 class="display text-5xl">{{ __('authui.confirm_title') }}</h1>
    <p class="mt-3 text-gray-400">{{ __('This is a secure area of the application. Please confirm your password before continuing.') }}</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <x-primary-button class="w-full min-h-[52px] text-base">{{ __('Confirm') }}</x-primary-button>
    </form>
</x-guest-layout>
