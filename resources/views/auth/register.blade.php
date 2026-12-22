<x-guest-layout :title="__('Register')">
    <h1 class="display text-5xl lg:text-6xl">{{ __('authui.register_title') }}</h1>
    <p class="mt-3 text-gray-400">{{ __('authui.register_sub') }}</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" inputmode="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <x-input-label for="password" :value="__('Password')" />
                <x-text-input id="password" class="block w-full" type="password" name="password" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
                <x-text-input id="password_confirmation" class="block w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>
        <p class="-mt-2 text-xs text-gray-500">{{ __('authui.password_hint') }}</p>
        <x-primary-button class="w-full min-h-[52px] text-base">{{ __('Register') }}</x-primary-button>
    </form>

    <p class="mt-8 text-center text-sm text-gray-400">{{ __('authui.have_account') }} <a href="{{ route('login') }}" class="font-semibold text-brand-200 hover:text-brand-100">{{ __('Log in') }}</a></p>
</x-guest-layout>
