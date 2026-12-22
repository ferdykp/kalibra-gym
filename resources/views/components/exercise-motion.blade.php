@props(['images' => [], 'alt' => ''])
{{-- Animasi sederhana posisi awal ↔ akhir dari dua gambar sumber (tanpa video). Mati otomatis bila prefers-reduced-motion. --}}
@if (count($images) >= 2)
    <div {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-2xl bg-gray-800']) }}>
        <img src="{{ $images[0] }}" alt="{{ $alt }}" class="skeleton aspect-[4/3] w-full object-cover">
        <img src="{{ $images[1] }}" alt="" aria-hidden="true" class="absolute inset-0 h-full w-full animate-swapfade object-cover opacity-0">
    </div>
@endif
