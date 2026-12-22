@props(['size' => 'md'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-3']) }}>
    <x-application-logo class="{{ $size === 'lg' ? 'h-12 w-12' : 'h-9 w-9' }} rounded-xl shadow-glow" />
    <span class="display {{ $size === 'lg' ? 'text-4xl' : 'text-[1.7rem]' }} leading-none">Kali<span class="text-brand-300 italic">bra</span></span>
</span>
