<x-app-layout :title="__('onboarding.create')">
    <x-slot name="hideNav">1</x-slot>

    @php
        // Satu pertanyaan per layar (T12). Langkah 3–6 dan 8 opsional (bisa dilewati).
        $steps = 11;
        $startStep = session('equipment_error') ? 11 : 1;
        $h1 = 'display text-[2rem] leading-tight sm:text-5xl [@media(max-height:700px)]:!text-[1.75rem]';
        $check = '<svg class="absolute right-4 top-4 h-5 w-5 text-brand-400" viewBox="0 0 20 20" fill="currentColor"><path d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.3-4.4 4.4a.8.8 0 0 1-1.1 0L6.3 11.2l1.1-1.1 1.4 1.4 3.8-3.9 1.1 1.1Z"/></svg>';
        $card = 'card card-hover relative flex cursor-pointer flex-col justify-center gap-0.5 px-4 py-3.5 sm:p-5 [@media(max-height:700px)]:!py-2.5 has-[:checked]:ring-2 has-[:checked]:ring-brand-400 has-[:checked]:bg-brand-400/[.06]';
    @endphp

    <form method="POST" action="{{ route('onboarding.store') }}"
          x-data="{
              step: {{ $startStep }}, total: {{ $steps }},
              experience: @js(old('experience')), name: @js(old('name', auth()->user()->name)), sex: @js(old('sex', '')), age: @js(old('age')),
              height: @js(old('height_cm')), weight: @js(old('weight_kg')), goal: @js(old('goal')),
              focus: @js(old('focus', [])), regions: @js(config('training.focus.regions')), maxFocus: {{ (int) config('training.focus.max_regions') }},
              trainingDays: @js(array_map('intval', old('training_days', []))), requestedDays: @js((int) old('days', 0)), capped: false,
              minutes: @js((int) old('minutes', 0)), split: @js(old('split', '')),
              equipment: @js(array_map('intval', old('equipment', []))), common: @js($commonIds), place: @js(old('equipment') ? 'custom' : null), eqTab: 'mesin',
              adv: @js(__('onboarding.advice')),
              optional: [3, 4, 5, 6, 8],
              advice() { return this.$bmi(this.height, this.weight) },
              maxDays() { return ({ intermediate: 4, advanced: 6 })[this.experience] ?? 3 },
              can() { return { 1: !!this.experience, 2: (this.name || '').trim().length > 0, 7: !!this.goal, 9: this.trainingDays.length >= 2, 10: this.minutes > 0, 11: this.equipment.length > 0 }[this.step] ?? true },
              skip() { ({ 3: () => this.sex = '', 4: () => this.age = null, 5: () => this.height = null, 6: () => this.weight = null, 8: () => this.focus = [] })[this.step]?.(); this.step++ },
              toggle(list, id) { const i = this[list].indexOf(id); i === -1 ? this[list].push(id) : this[list].splice(i, 1) },
              toggleFocus(a) { const i = this.focus.indexOf(a); if (i !== -1) return this.focus.splice(i, 1); if (this.focus.length < this.maxFocus) this.focus.push(a) },
              focusMap() { return { primary: this.focus.flatMap((a) => this.regions[a] || []), secondary: [] } },
              toggleDay(d) { const i = this.trainingDays.indexOf(d); if (i !== -1) { this.trainingDays.splice(i, 1); this.capped = false; return } if (this.trainingDays.length >= this.maxDays()) { this.capped = true; this.requestedDays = Math.max(this.requestedDays, this.trainingDays.length + 1); return } this.trainingDays.push(d); this.trainingDays.sort() },
              splitOptions() { const n = this.trainingDays.length; if (!['intermediate', 'advanced'].includes(this.experience)) return []; return [...(n >= 4 ? ['upper_lower'] : []), ...(n >= 3 ? ['ppl'] : []), 'full_body'] },
              count(list, ids) { return ids.filter((i) => this[list].includes(i)).length },
              first() { return (this.name || '').trim().split(/\s+/)[0] },
          }"
          @submit="if (step < total) { $event.preventDefault(); if (can()) step++ }"
          class="flex h-[100dvh] flex-col overflow-hidden">
        @csrf
        {{-- nilai yang dikirim (dikelola Alpine) --}}
        <input type="hidden" name="name" :value="name">
        <input type="hidden" name="sex" :value="sex">
        <input type="hidden" name="age" :value="age ?? ''">
        <input type="hidden" name="height_cm" :value="height ?? ''">
        <input type="hidden" name="weight_kg" :value="weight ?? ''">
        <template x-for="f in focus" :key="f"><input type="hidden" name="focus[]" :value="f"></template>
        <input type="hidden" name="days" :value="Math.max(trainingDays.length, requestedDays)">
        <template x-for="d in trainingDays" :key="d"><input type="hidden" name="training_days[]" :value="d"></template>
        <input type="hidden" name="minutes" :value="minutes">
        <input type="hidden" name="split" :value="splitOptions().includes(split) ? split : ''">
        <template x-for="id in equipment" :key="id"><input type="hidden" name="equipment[]" :value="id"></template>

        {{-- Bilah atas: kembali + progres --}}
        <div class="mx-auto flex w-full max-w-xl shrink-0 items-center gap-3 px-5 pt-[calc(1rem+env(safe-area-inset-top))]">
            <button type="button" x-show="step > 1" @click="step--" class="chip h-10 w-10 shrink-0 justify-center px-0" aria-label="{{ __('onboarding.back') }}">←</button>
            <x-application-logo x-show="step === 1" class="h-10 w-10 shrink-0 rounded-xl" />
            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-white/10" role="progressbar" :aria-valuenow="step" aria-valuemin="1" :aria-valuemax="total"><div class="h-full rounded-full bg-brand-400 transition-all duration-300" :style="`width:${step / total * 100}%`"></div></div>
            <span class="num w-10 shrink-0 text-right text-xs text-gray-400" x-text="step + '/' + total"></span>
        </div>

        <div class="mx-auto flex min-h-0 w-full max-w-xl flex-1 flex-col overflow-y-auto px-5 py-5 [&>section]:my-auto">
            @if (session('equipment_error'))
                <div class="card card-pad mb-4 border-warn-400/40" role="alert"><p class="font-semibold text-warn-200">{{ __('onboarding.insufficient_title') }}</p><p class="mt-1 text-sm text-gray-300">{{ session('equipment_error') }}</p></div>
            @endif
            @if ($errors->any())
                <div class="card card-pad mb-4 border-warn-400/40 text-sm text-warn-200" role="alert">{{ $errors->first() }}</div>
            @endif

            {{-- 1. Pengalaman (EXP-01) --}}
            <section x-show="step === 1" class="space-y-5">
                <div><h1 class="{{ $h1 }}">{{ __('onboarding.experience_title') }}</h1><p class="mt-2 text-sm text-gray-400">{{ __('onboarding.experience_hint') }}</p></div>
                <div class="grid gap-2.5">
                    @foreach (__('onboarding.experience') as $key => [$title, $sub, $result])
                        <label class="{{ $card }}">
                            <input type="radio" name="experience" value="{{ $key }}" x-model="experience" class="sr-only">
                            <span class="pr-7 font-semibold leading-tight">{{ $title }}</span>
                            <span class="pr-7 text-sm leading-snug text-gray-400">{{ $sub }}</span>
                            <span class="mt-1 text-xs font-medium text-brand-300 [@media(max-height:700px)]:hidden">{{ $result }}</span>
                            <span x-show="experience === '{{ $key }}'">{!! $check !!}</span>
                        </label>
                    @endforeach
                </div>
            </section>

            {{-- 2. Nama --}}
            <section x-show="step === 2" x-cloak class="space-y-8 text-center">
                <h1 class="{{ $h1 }}">{{ __('onboarding.name_title') }}</h1>
                <input type="text" x-model="name" maxlength="60" autocomplete="given-name" class="w-full border-0 border-b-2 border-white/15 bg-transparent pb-2 text-center font-display text-4xl font-bold focus:border-brand-400 focus:ring-0" aria-label="{{ __('onboarding.name_title') }}">
            </section>

            {{-- 3. Jenis kelamin (opsional; dipakai estimasi kalori NUT-02) --}}
            <section x-show="step === 3" x-cloak class="space-y-6">
                <div class="text-center"><h1 class="{{ $h1 }}" x-text="@js(__('onboarding.sex_title')).replace(':name', first())"></h1><p class="mt-2 text-sm text-gray-400">{{ __('onboarding.sex_hint') }}</p></div>
                <div class="grid grid-cols-2 gap-3">
                    @foreach (['male' => '♂', 'female' => '♀'] as $key => $icon)
                        <button type="button" @click="sex = '{{ $key }}'" :aria-pressed="sex === '{{ $key }}'" class="card card-hover flex aspect-square flex-col items-center justify-center gap-3 [@media(max-height:700px)]:aspect-[4/3]" :class="sex === '{{ $key }}' && '!ring-2 !ring-brand-400 !bg-brand-400/[.08]'">
                            <span class="text-5xl text-brand-300" aria-hidden="true">{{ $icon }}</span>
                            <span class="text-lg font-semibold">{{ __('profile.sex_'.$key) }}</span>
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- 4. Umur --}}
            <section x-show="step === 4" x-cloak class="space-y-8 text-center">
                <h1 class="{{ $h1 }}" x-text="@js(__('onboarding.age_title')).replace(':name', first())"></h1>
                <div class="flex items-end justify-center gap-2">
                    <input type="number" inputmode="numeric" min="13" max="95" x-model.number="age" class="w-32 border-0 border-b-2 border-white/15 bg-transparent pb-1 text-center font-display text-6xl font-bold focus:border-brand-400 focus:ring-0" aria-label="{{ __('onboarding.age_label') }}">
                    <span class="pb-3 text-gray-400">{{ __('onboarding.years') }}</span>
                </div>
            </section>

            {{-- 5. Tinggi --}}
            <section x-show="step === 5" x-cloak class="space-y-8 text-center">
                <h1 class="{{ $h1 }}">{{ __('onboarding.height_title') }}</h1>
                <div class="flex items-end justify-center gap-2">
                    <input type="number" inputmode="numeric" min="100" max="250" x-model.number="height" class="w-40 border-0 border-b-2 border-white/15 bg-transparent pb-1 text-center font-display text-6xl font-bold focus:border-brand-400 focus:ring-0" aria-label="{{ __('onboarding.height') }}">
                    <span class="pb-3 text-gray-400">cm</span>
                </div>
            </section>

            {{-- 6. Berat + BMI --}}
            <section x-show="step === 6" x-cloak class="space-y-8 text-center">
                <h1 class="{{ $h1 }}">{{ __('onboarding.weight_title') }}</h1>
                <div class="flex items-end justify-center gap-2">
                    <input type="number" inputmode="decimal" step="0.1" min="25" max="300" x-model.number="weight" class="w-40 border-0 border-b-2 border-white/15 bg-transparent pb-1 text-center font-display text-6xl font-bold focus:border-brand-400 focus:ring-0" aria-label="{{ __('onboarding.weight') }}">
                    <span class="pb-3 text-gray-400">kg</span>
                </div>
                <template x-if="advice()">
                    <div class="card flex items-center gap-4 p-4 text-left" role="note">
                        <div class="shrink-0 text-center"><p class="eyebrow !text-[11px]" x-text="adv.bmi"></p><p class="display num text-4xl leading-none text-brand-200" x-text="String(advice().bmi).replace('.', ',')"></p></div>
                        <div class="text-sm leading-snug"><p class="text-gray-200" x-text="adv[advice().category]"></p><p class="mt-1 text-xs text-gray-500" x-text="adv.note"></p></div>
                    </div>
                </template>
            </section>

            {{-- 7. Tujuan --}}
            <section x-show="step === 7" x-cloak class="space-y-5">
                <div><h1 class="{{ $h1 }}">{{ __('onboarding.goal_title') }}</h1><p class="mt-2 text-sm text-gray-400">{{ __('onboarding.goal_hint') }}</p></div>
                <div class="grid grid-cols-2 gap-2.5">
                    @foreach (__('onboarding.goals') as $key => [$title, $sub])
                        <label class="{{ $card }} min-h-[72px]">
                            <input type="radio" name="goal" value="{{ $key }}" x-model="goal" class="sr-only">
                            <span class="pr-6 font-semibold leading-tight">{{ $title }}</span>
                            <span x-show="advice()?.goals.includes('{{ $key }}')" class="badge w-fit !py-0 !text-[11px]" x-text="adv.suggested"></span>
                            <span class="text-sm leading-snug text-gray-400 [@media(max-height:860px)]:hidden">{{ $sub }}</span>
                            <span x-show="goal === '{{ $key }}'">{!! $check !!}</span>
                        </label>
                    @endforeach
                </div>
            </section>

            {{-- 8. Area fokus + peta otot (FOC-01) --}}
            <section x-show="step === 8" x-cloak class="space-y-5">
                <div><h1 class="{{ $h1 }}">{{ __('onboarding.focus_title') }}</h1><p class="mt-2 text-sm text-gray-400">{{ __('onboarding.focus_hint') }}</p></div>
                <div class="flex flex-wrap justify-center gap-2">
                    <button type="button" @click="focus = []" class="chip" :class="focus.length === 0 && 'chip-active'" :aria-pressed="focus.length === 0">{{ __('onboarding.focus_balanced') }}</button>
                    @foreach (__('onboarding.focus_areas') as $key => $label)
                        <button type="button" @click="toggleFocus('{{ $key }}')" class="chip" :class="focus.includes('{{ $key }}') && 'chip-active'" :aria-pressed="focus.includes('{{ $key }}')" :disabled="!focus.includes('{{ $key }}') && focus.length >= maxFocus">{{ $label }}</button>
                    @endforeach
                </div>
                <x-muscle-map bind="focusMap()" class="mx-auto w-full max-w-xs [@media(max-height:760px)]:max-w-[13rem]" />
                <p class="text-center text-xs text-gray-500" x-text="@js(__('onboarding.focus_count')).replace(':n', focus.length).replace(':max', maxFocus)"></p>
            </section>

            {{-- 9. Hari latihan (+ split untuk menengah/mahir, SPL-01) --}}
            <section x-show="step === 9" x-cloak class="space-y-5">
                <div><h1 class="{{ $h1 }}">{{ __('onboarding.schedule_title') }}</h1><p class="mt-2 text-sm text-gray-400">{{ __('onboarding.days_pick_hint') }}</p></div>
                <div class="grid grid-cols-7 gap-1.5 sm:gap-2">
                    @foreach (__('program.weekdays_short') as $iso => $short)
                        <button type="button" @click="toggleDay({{ $iso }})" :aria-pressed="trainingDays.includes({{ $iso }})" class="card card-hover flex min-h-[72px] flex-col items-center justify-center gap-1 !rounded-xl px-0 sm:min-h-[88px]" :class="trainingDays.includes({{ $iso }}) && '!ring-2 !ring-brand-400 !bg-brand-400/[.08] text-brand-100'">
                            <span class="display text-xl sm:text-2xl">{{ $short }}</span>
                            <span class="h-1.5 w-1.5 rounded-full" :class="trainingDays.includes({{ $iso }}) ? 'bg-brand-300' : 'bg-white/10'"></span>
                        </button>
                    @endforeach
                </div>
                <p class="num text-sm text-gray-300" x-show="trainingDays.length" x-text="@js(__('onboarding.days_count')).replace(':n', trainingDays.length)"></p>
                <p x-show="capped" x-cloak class="card card-pad text-sm leading-relaxed text-gray-300">{{ __('onboarding.days_capped') }}</p>
                <div x-show="splitOptions().length > 1" x-cloak>
                    <p class="mb-2 text-sm text-gray-400">{{ __('onboarding.split_title') }}</p>
                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="split = ''" class="chip" :class="!splitOptions().includes(split) && 'chip-active'">{{ __('profile.split_auto') }}</button>
                        @foreach (__('profile.splits') as $key => $label)
                            <button type="button" x-show="splitOptions().includes('{{ $key }}')" @click="split = '{{ $key }}'" class="chip" :class="split === '{{ $key }}' && 'chip-active'">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- 10. Durasi --}}
            <section x-show="step === 10" x-cloak class="space-y-5">
                <h1 class="{{ $h1 }}">{{ __('onboarding.minutes_title') }}</h1>
                <div class="grid gap-2.5">
                    @foreach ([30, 45, 60, 75, 90] as $m)
                        <button type="button" @click="minutes = {{ $m }}" :aria-pressed="minutes === {{ $m }}" class="card card-hover flex min-h-[60px] items-center gap-4 px-5 text-left [@media(max-height:700px)]:!min-h-[48px]" :class="minutes === {{ $m }} && '!ring-2 !ring-brand-400 !bg-brand-400/[.08]'">
                            <span class="display num w-12 text-3xl">{{ $m }}</span><span class="text-sm text-gray-400">{{ __('onboarding.minutes_unit') }} · {{ __('onboarding.minutes_hint.'.$m) }}</span>
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- 11. Tempat latihan: preset "Gym biasa" atau pilih sendiri --}}
            <section x-show="step === 11" x-cloak class="space-y-3">
                <h1 class="{{ $h1 }}">{{ __('onboarding.equipment_title') }}</h1>
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" @click="place = 'gym'; equipment = [...common]" :aria-pressed="place === 'gym'" class="card card-hover flex min-h-[72px] flex-col justify-center gap-0.5 p-4 text-left" :class="place === 'gym' && '!ring-2 !ring-brand-400 !bg-brand-400/[.08]'"><span class="font-semibold">{{ __('onboarding.place_gym') }}</span><span class="text-xs text-gray-400">{{ __('onboarding.place_gym_hint') }}</span></button>
                    <button type="button" @click="place = 'custom'" :aria-pressed="place === 'custom'" class="card card-hover flex min-h-[72px] flex-col justify-center gap-0.5 p-4 text-left" :class="place === 'custom' && '!ring-2 !ring-brand-400 !bg-brand-400/[.08]'"><span class="font-semibold">{{ __('onboarding.place_custom') }}</span><span class="text-xs text-gray-400">{{ __('onboarding.place_custom_hint') }}</span></button>
                </div>
                <p x-show="place === 'gym'" x-cloak class="text-sm text-gray-400" x-text="@js(__('onboarding.place_gym_selected')).replace(':n', equipment.length)"></p>
                <div x-show="place === 'custom'" x-cloak class="flex flex-wrap gap-1.5" role="tablist">
                    @foreach ($equipment as $group => $items)
                        <button type="button" role="tab" @click="eqTab = '{{ $group }}'" :aria-selected="eqTab === '{{ $group }}'" class="chip !min-h-[38px] !px-3.5 text-[13px]" :class="eqTab === '{{ $group }}' && 'chip-active'">
                            {{ __('onboarding.equipment_groups')[$group] ?? $group }}
                            <span class="num rounded-full bg-white/10 px-1.5 text-[11px]" x-show="count('equipment', @js($items->pluck('id')->all())) > 0" x-text="count('equipment', @js($items->pluck('id')->all()))"></span>
                        </button>
                    @endforeach
                </div>
                @foreach ($equipment as $group => $items)
                    <div x-show="place === 'custom' && eqTab === '{{ $group }}'" x-cloak class="flex flex-wrap gap-1.5">
                        @foreach ($items as $item)
                            <button type="button" @click="toggle('equipment', {{ $item->id }})" class="chip !min-h-[40px] !px-3.5 text-[13px]" :class="equipment.includes({{ $item->id }}) && 'chip-active'" :aria-pressed="equipment.includes({{ $item->id }})">{{ $item->name_id }}</button>
                        @endforeach
                    </div>
                @endforeach
            </section>
        </div>

        {{-- Aksi --}}
        <div class="glass shrink-0 border-t px-5 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))]">
            <div class="mx-auto flex w-full max-w-xl items-center gap-3">
                <button type="button" x-show="optional.includes(step)" @click="skip()" class="btn-quiet" x-text="@js(__('onboarding.skip'))"></button>
                <button type="submit" class="btn-primary min-h-[54px] flex-1 text-base" :disabled="!can()" x-text="step < total ? @js(__('onboarding.next')) : @js(__('onboarding.create'))"></button>
            </div>
        </div>
    </form>
</x-app-layout>
