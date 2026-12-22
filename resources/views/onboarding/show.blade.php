<x-app-layout>
    <x-slot name="hideNav">1</x-slot>

    @php
        $steps = 6;
        $startStep = session('equipment_error') ? 4 : ($errors->any() ? 1 : 1);
        $old = fn ($k, $d = null) => old($k, $d);
    @endphp

    <form method="POST" action="{{ route('onboarding.store') }}"
          x-data="{
              step: {{ $startStep }}, total: {{ $steps }},
              goal: @js($old('goal')), days: @js((int) $old('days', 0)), minutes: @js((int) $old('minutes', 0)),
              equipment: @js(array_map('intval', $old('equipment', []))), avoid: @js(array_map('intval', $old('avoid', []))),
              common: @js($commonIds),
              toggle(list, id) { const i = this[list].indexOf(id); i === -1 ? this[list].push(id) : this[list].splice(i, 1) },
              can() { return [null, !!this.goal, this.days > 0, this.minutes > 0, this.equipment.length > 0, true, true][this.step] },
          }"
          @submit="if (step < total) { $event.preventDefault(); if (can()) step++ }"
          class="mx-auto max-w-md pb-10">
        @csrf

        <div class="mb-8 flex items-center gap-3">
            <button type="button" x-show="step > 1" @click="step--" class="chip" aria-label="{{ __('onboarding.back') }}">←</button>
            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-white/10" role="progressbar" :aria-valuenow="step" aria-valuemin="1" :aria-valuemax="total">
                <div class="h-full rounded-full bg-brand-400 transition-all duration-200" :style="`width:${step / total * 100}%`"></div>
            </div>
            <span class="text-xs text-gray-400 num" x-text="step + '/' + total"></span>
        </div>

        @if (session('equipment_error'))
            <div class="card card-pad mb-6 border-amber-400/30" role="alert">
                <p class="font-bold text-amber-200">{{ __('onboarding.insufficient_title') }}</p>
                <p class="mt-1 text-sm text-gray-300">{{ session('equipment_error') }}</p>
            </div>
        @endif
        @if ($errors->any())
            <div class="card card-pad mb-6 border-amber-400/30 text-sm text-amber-200" role="alert">{{ $errors->first() }}</div>
        @endif

        {{-- 1. Tujuan --}}
        <section x-show="step === 1" class="space-y-3">
            <h1 class="text-2xl font-extrabold">{{ __('onboarding.goal_title') }}</h1>
            @foreach (__('onboarding.goals') as $key => [$title, $sub])
                <label class="card flex min-h-[64px] cursor-pointer items-center gap-4 p-4 transition has-[:checked]:border-brand-400/60 has-[:checked]:bg-brand-400/10">
                    <input type="radio" name="goal" value="{{ $key }}" x-model="goal" class="sr-only">
                    <span class="flex-1"><span class="block font-semibold">{{ $title }}</span><span class="text-sm text-gray-400">{{ $sub }}</span></span>
                    <span class="grid h-6 w-6 place-items-center rounded-full border border-white/20" :class="goal === '{{ $key }}' && 'border-brand-400 bg-brand-400 text-gray-950'"><svg x-show="goal === '{{ $key }}'" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M7.7 13.3 4.4 10l-1.1 1.1 4.4 4.4 9-9-1.1-1.1z"/></svg></span>
                </label>
            @endforeach
        </section>

        {{-- 2. Hari per minggu --}}
        <section x-show="step === 2" x-cloak class="space-y-3">
            <h1 class="text-2xl font-extrabold">{{ __('onboarding.days_title') }}</h1>
            <input type="hidden" name="days" :value="days">
            <div class="grid grid-cols-3 gap-3">
                @foreach ([2 => __('onboarding.days_option', ['n' => 2]), 3 => __('onboarding.days_option', ['n' => 3]), 4 => __('onboarding.days_more')] as $n => $label)
                    <button type="button" @click="days = {{ $n }}" class="card min-h-[72px] px-2 text-center font-semibold transition" :class="days === {{ $n }} && 'border-brand-400/60 bg-brand-400/10 text-brand-200'">{{ $label }}</button>
                @endforeach
            </div>
            <p x-show="days >= 4" x-cloak class="card card-pad text-sm leading-relaxed text-gray-300">{{ __('onboarding.days_capped') }}</p>
        </section>

        {{-- 3. Durasi --}}
        <section x-show="step === 3" x-cloak class="space-y-3">
            <h1 class="text-2xl font-extrabold">{{ __('onboarding.minutes_title') }}</h1>
            <input type="hidden" name="minutes" :value="minutes">
            <div class="grid grid-cols-2 gap-3">
                @foreach ([30, 45, 60, 75, 90] as $m)
                    <button type="button" @click="minutes = {{ $m }}" class="card min-h-[64px] font-semibold transition" :class="minutes === {{ $m }} && 'border-brand-400/60 bg-brand-400/10 text-brand-200'"><span class="num text-xl">{{ $m }}</span> <span class="text-sm text-gray-400">menit</span></button>
                @endforeach
            </div>
        </section>

        {{-- 4. Equipment --}}
        <section x-show="step === 4" x-cloak class="space-y-4">
            <h1 class="text-2xl font-extrabold">{{ __('onboarding.equipment_title') }}</h1>
            <button type="button" class="btn-ghost w-full" @click="equipment = [...common]">{{ __('onboarding.equipment_common') }}</button>
            @foreach ($equipment as $group => $items)
                <div>
                    <h2 class="eyebrow mb-2">{{ __('onboarding.equipment_groups')[$group] ?? $group }}</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($items as $item)
                            <button type="button" @click="toggle('equipment', {{ $item->id }})" class="chip min-h-[44px]" :class="equipment.includes({{ $item->id }}) && 'chip-active'" :aria-pressed="equipment.includes({{ $item->id }})">{{ $item->name_id }}</button>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <template x-for="id in equipment" :key="id"><input type="hidden" name="equipment[]" :value="id"></template>
        </section>

        {{-- 5. Hindari --}}
        <section x-show="step === 5" x-cloak class="space-y-4">
            <h1 class="text-2xl font-extrabold">{{ __('onboarding.avoid_title') }}</h1>
            <p class="text-sm text-gray-400">{{ __('onboarding.avoid_hint') }}</p>
            @foreach ($avoidGroups as $slotName => $items)
                <div>
                    <h2 class="eyebrow mb-2">{{ $slotName }}</h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($items as $it)
                            <button type="button" @click="toggle('avoid', {{ $it['id'] }})" class="chip min-h-[44px]" :class="avoid.includes({{ $it['id'] }}) && 'chip-active'" :aria-pressed="avoid.includes({{ $it['id'] }})">{{ $it['name'] }}</button>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <template x-for="id in avoid" :key="id"><input type="hidden" name="avoid[]" :value="id"></template>
        </section>

        {{-- 6. Data diri --}}
        <section x-show="step === 6" x-cloak class="space-y-4">
            <h1 class="text-2xl font-extrabold">{{ __('onboarding.body_title') }}</h1>
            <label class="block text-sm text-gray-400">{{ __('onboarding.birth_year') }}<input type="number" inputmode="numeric" name="birth_year" value="{{ old('birth_year') }}" class="field mt-1"></label>
            <label class="block text-sm text-gray-400">{{ __('onboarding.height') }}<input type="number" inputmode="numeric" name="height_cm" value="{{ old('height_cm') }}" class="field mt-1"></label>
            <label class="block text-sm text-gray-400">{{ __('onboarding.weight') }}<input type="number" step="0.1" inputmode="decimal" name="weight_kg" value="{{ old('weight_kg') }}" class="field mt-1"></label>
        </section>

        <div class="mt-8 space-y-3">
            <button type="submit" class="btn-primary w-full min-h-[56px]" :disabled="!can()" x-text="step < total ? '{{ __('onboarding.next') }}' : '{{ __('onboarding.create') }}'"></button>
            <button type="submit" x-show="step === total" @click="$el.form.querySelectorAll('[name=birth_year],[name=height_cm],[name=weight_kg]').forEach(i => i.value = '')" class="w-full min-h-[48px] text-sm text-gray-400">{{ __('onboarding.skip') }}</button>
        </div>
    </form>
</x-app-layout>
