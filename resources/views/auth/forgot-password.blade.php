<x-guest-layout :title="__('authui.forgot_title')">
    <h1 class="display text-5xl lg:text-6xl">{{ __('authui.forgot_title') }}</h1>
    <p class="mt-3 leading-relaxed text-gray-400">{{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autofocus inputmode="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <x-primary-button class="w-full min-h-[52px] text-base">{{ __('Email Password Reset Link') }}</x-primary-button>
    </form>
    <p class="mt-8 text-center text-sm"><a href="{{ route('login') }}" class="text-gray-400 hover:text-gray-100">← {{ __('Log in') }}</a></p>
</x-guest-layout>
