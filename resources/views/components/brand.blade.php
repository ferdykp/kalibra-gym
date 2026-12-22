@props(['size' => 'md'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <x-application-logo class="{{ $size === 'lg' ? 'h-12 w-12' : 'h-9 w-9' }} rounded-xl" />
    <span class="display {{ $size === 'lg' ? 'text-4xl' : 'text-2xl' }} leading-none">Kalibra</span>
</span>
