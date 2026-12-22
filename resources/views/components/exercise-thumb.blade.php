@props(['src' => null, 'src2' => null, 'alt' => '', 'delay' => 0])
{{-- Foto exercise (hitam-putih). Dengan src2: posisi awal ↔ akhir bergantian supaya terlihat bergerak. --}}
@if ($src)
    <span {{ $attributes->merge(['class' => 'relative block h-full w-full']) }}>
        <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" decoding="async" class="skeleton photo h-full w-full object-cover">
        @if ($src2)<img src="{{ $src2 }}" alt="" aria-hidden="true" loading="lazy" decoding="async" class="kb-frame2 photo absolute inset-0 h-full w-full object-cover" @if ($delay) style="animation-delay: {{ $delay }}s" @endif>@endif
    </span>
@else
    <div {{ $attributes->merge(['class' => 'grid h-full w-full place-items-center bg-gray-800 text-gray-500']) }} aria-hidden="true">
        <svg class="h-1/3 w-1/3 max-h-12 max-w-12" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" viewBox="0 0 24 24"><path d="M5 9v6M8 7v10M16 7v10M19 9v6M8 12h8"/></svg>
    </div>
@endif
