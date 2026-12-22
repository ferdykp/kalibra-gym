<x-guest-layout :title="__('Register')">
    <h1 class="display text-4xl sm:text-5xl lg:text-6xl [@media(max-height:760px)]:!text-4xl">{{ __('authui.register_title') }}</h1>
    <p class="mt-2 text-gray-400 [@media(max-height:760px)]:hidden">{{ __('authui.register_sub') }}</p>

    <form method="POST" action="{{ route('register') }}" class="mt-5 space-y-4 [@media(max-height:760px)]:space-y-3">
        @csrf
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autocomplete="username" inputmode="email" />
            <p class="mt-1.5 text-[11px] text-gray-500 [@media(max-height:760px)]:hidden">{{ __('authui.email_hint') }}</p>
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div class="grid grid-cols-1 items-start gap-4 [@media(max-height:760px)]:gap-3">
            <div>
                <x-input-label for="password" :value="__('Password')" />
                <x-password-input id="password" class="block w-full" required autocomplete="new-password" :rules="true" />
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
                <x-password-input id="password_confirmation" name="password_confirmation" class="block w-full" required autocomplete="new-password" match="password" />
                <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
            </div>
        </div>
        
        <x-primary-button class="w-full min-h-[52px] text-base">{{ __('Register') }}</x-primary-button>
    </form>

    <p class="mt-5 text-center text-sm text-gray-400 [@media(max-height:760px)]:mt-3">{{ __('authui.have_account') }} <a href="{{ route('login') }}" class="font-semibold text-brand-200 hover:text-brand-100">{{ __('Log in') }}</a></p>
</x-guest-layout>
