<x-guest-layout :title="__('authui.verify_title')">
    <h1 class="display text-4xl">{{ __('authui.verify_title') }}</h1>
    <p class="mt-3 leading-relaxed text-gray-400">{{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}</p>

    @if (session('status') == 'verification-link-sent')
        <x-auth-session-status class="mt-6" :status="__('A new verification link has been sent to the email address you provided during registration.')" />
    @endif

    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="POST" action="{{ route('verification.send') }}">@csrf<x-primary-button>{{ __('Resend Verification Email') }}</x-primary-button></form>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-quiet">{{ __('Log Out') }}</button></form>
    </div>
</x-guest-layout>
