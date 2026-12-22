@props(['title', 'eyebrow' => null, 'back' => null])
<div class="flex items-end justify-between gap-4">
    <div class="flex min-w-0 items-center gap-3">
        @if ($back)
            <a href="{{ $back }}" class="page-back chip h-10 w-10 shrink-0 justify-center px-0" aria-label="{{ __('library.back') }}">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </a>
        @endif
        <div class="min-w-0">
            @if ($eyebrow)<p class="eyebrow !font-medium">{{ $eyebrow }}</p>@endif
            <h1 class="display line-clamp-2 break-words text-[1.75rem] sm:text-3xl lg:text-4xl">{{ $title }}</h1>
        </div>
    </div>
    @isset($actions)<div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>@endisset
</div>
