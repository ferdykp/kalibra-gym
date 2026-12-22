@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-xl border border-brand-300/25 bg-brand-300/10 px-4 py-3 text-sm text-brand-100']) }} role="status">
        {{ $status }}
    </div>
@endif
