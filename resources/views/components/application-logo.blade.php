@php $gid = 'kg'.\Illuminate\Support\Str::random(6); @endphp
<svg viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" fill="none" {{ $attributes }}>
    <defs><linearGradient id="{{ $gid }}" x1="0" y1="0" x2="0" y2="64" gradientUnits="userSpaceOnUse"><stop stop-color="#EBD6A2"/><stop offset="1" stop-color="#B98C3E"/></linearGradient></defs>
    <rect width="64" height="64" rx="16" fill="url(#{{ $gid }})"/>
    <path d="M23 15v34M43 15 25 33l19 16" stroke="#17120A" stroke-width="6.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
</svg>
