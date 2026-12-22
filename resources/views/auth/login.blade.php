<x-guest-layout :title="__('Log in')">
    <h1 class="display text-5xl lg:text-6xl">{{ __('authui.login_title') }}</h1>
    <p class="mt-3 text-gray-400">{{ __('authui.login_sub') }}</p>

    <x-auth-session-status class="mt-6" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
        @csrf
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" inputmode="email" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <div class="mb-1.5 flex items-center justify-between">
                <label for="password" class="block text-sm font-medium text-gray-300">{{ __('Password') }}</label>
                @if (Route::has('password.request'))
                    <a class="text-sm text-brand-200 hover:text-brand-100" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                @endif
            </div>
            <x-text-input id="password" class="block w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <label for="remember_me" class="flex min-h-[44px] cursor-pointer items-center gap-3">
            <input id="remember_me" type="checkbox" name="remember" class="h-5 w-5 rounded-md border-white/20 bg-white/5 text-brand-400 focus:ring-brand-300">
            <span class="text-sm text-gray-300">{{ __('Remember me') }}</span>
        </label>
        <x-primary-button class="w-full min-h-[52px] text-base">{{ __('Log in') }}</x-primary-button>
    </form>

    @if (config('app.registration_open') && Route::has('register'))
        <p class="mt-8 text-center text-sm text-gray-400">{{ __('authui.no_account') }} <a href="{{ route('register') }}" class="font-semibold text-brand-200 hover:text-brand-100">{{ __('Register') }}</a></p>
    @endif
</x-guest-layout>
