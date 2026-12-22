<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn border border-warn-400/50 bg-warn-500/15 text-warn-200 hover:bg-warn-500/25']) }}>
    {{ $slot }}
</button>
