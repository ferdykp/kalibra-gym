@props(['id', 'name' => 'password', 'autocomplete' => 'current-password', 'rules' => false, 'match' => null, 'min' => 8])
{{--
    Kolom password: tombol tampilkan/sembunyikan, peringatan Caps Lock,
    rules = syarat minimal + indikator kekuatan (password baru), match = id kolom yang harus sama (konfirmasi).
--}}
<div x-data="{
        show: false, caps: false, value: '', other: '',
        get strength() {
            const v = this.value; if (!v) return 0;
            let s = v.length >= {{ $min }} ? 1 : 0;
            if (v.length >= 12) s++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
            if (/\d/.test(v) && /[^A-Za-z0-9]/.test(v)) s++;
            return Math.min(4, Math.max(v.length >= {{ $min }} ? 1 : 0, s));
        },
        sync() { @if ($match) this.other = document.getElementById(@js($match))?.value ?? ''; @endif },
     }"
     x-init="sync()"
     @if ($match) @pw-input.window="if ($event.detail === @js($match)) sync()" @endif>
    <div class="relative">
        <input id="{{ $id }}" name="{{ $name }}" :type="show ? 'text' : 'password'" autocomplete="{{ $autocomplete }}"
               x-model="value" @input="$dispatch('pw-input', @js($id))"
               @keyup="caps = $event.getModifierState && $event.getModifierState('CapsLock')" @blur="caps = false"
               @if ($rules) aria-describedby="{{ $id }}-hint" minlength="{{ $min }}" @endif
               {{ $attributes->merge(['class' => 'field pr-12']) }}>
        <button type="button" class="absolute inset-y-0 right-0 grid w-12 place-items-center rounded-r-[14px] text-gray-400 transition hover:text-gray-100 focus-visible:text-gray-100"
                @click="show = !show" :aria-pressed="show" :aria-label="show ? @js(__('authui.hide_password')) : @js(__('authui.show_password'))" aria-controls="{{ $id }}">
            <svg x-show="!show" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg x-show="show" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 10.6a3 3 0 0 0 4.2 4.2M9.9 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6A17.3 17.3 0 0 0 2 12s3.6 7 10 7a9.9 9.9 0 0 0 5.4-1.6"/></svg>
        </button>
    </div>
    <p x-show="caps" x-cloak class="mt-1.5 text-xs font-medium text-warn-300" role="status">{{ __('authui.caps_lock') }}</p>

    @if ($rules)
        <div id="{{ $id }}-hint" class="mt-2 space-y-1.5">
            <div class="flex items-center justify-between gap-3">
                <p class="flex items-center gap-1.5 text-xs" :class="value.length >= {{ $min }} ? 'text-ok-400' : 'text-gray-400'">
                    <svg x-show="value.length >= {{ $min }}" x-cloak class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M7.7 13.3 4.4 10l-1.1 1.1 4.4 4.4 9-9-1.1-1.1z"/></svg>
                    <span x-show="value.length < {{ $min }}" class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>
                    {{ __('authui.password_min', ['n' => $min]) }}
                    <span x-show="value.length > 0 && value.length < {{ $min }}" x-cloak class="num !font-normal text-gray-500" x-text="'(' + value.length + '/{{ $min }})'"></span>
                </p>
                <div x-show="value.length" x-cloak class="flex shrink-0 items-center gap-2" aria-live="polite">
                    <div class="grid w-16 grid-cols-4 gap-0.5" aria-hidden="true">
                        <template x-for="i in 4" :key="i"><span class="h-1 rounded-full transition-colors" :class="i <= strength ? ['bg-warn-400', 'bg-warn-400', 'bg-brand-400', 'bg-ok-400', 'bg-ok-400'][strength] : 'bg-gray-700'"></span></template>
                    </div>
                    <span class="text-[11px] font-semibold" :class="['text-gray-500', 'text-warn-300', 'text-brand-300', 'text-ok-400', 'text-ok-400'][strength]" x-text="@js(__('authui.strength'))[strength]"></span>
                </div>
            </div>
            <p class="text-[11px] leading-snug text-gray-500 [@media(max-height:760px)]:hidden">{{ __('authui.password_tip') }}</p>
        </div>
    @endif

    @if ($match)
        <p x-show="value.length && other.length" x-cloak class="mt-1.5 flex items-center gap-1.5 text-xs" :class="value === other ? 'text-ok-400' : 'text-warn-300'" aria-live="polite">
            <span x-text="value === other ? @js(__('authui.password_match')) : @js(__('authui.password_mismatch'))"></span>
        </p>
    @endif
</div>
