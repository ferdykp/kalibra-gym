@props(['src' => null, 'alt' => ''])
@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" decoding="async" {{ $attributes->merge(['class' => 'skeleton h-full w-full object-cover']) }}>
@else
    <div {{ $attributes->merge(['class' => 'grid h-full w-full place-items-center bg-gradient-to-br from-white/[.06] to-transparent text-gray-600']) }} aria-hidden="true">
        <svg class="h-1/3 w-1/3 max-h-12 max-w-12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" viewBox="0 0 24 24"><path d="M5 9v6M8 7v10M16 7v10M19 9v6M8 12h8"/></svg>
    </div>
@endif
