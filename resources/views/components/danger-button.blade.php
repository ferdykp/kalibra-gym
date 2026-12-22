<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn bg-red-500/90 text-white hover:bg-red-500']) }}>
    {{ $slot }}
</button>
