<x-app-layout :title="__('onboarding.create')">
    <x-slot name="hideNav">1</x-slot>

    @php
        $steps = 5;
        $startStep = session('equipment_error') ? 5 : 1;
        $stepNames = __('onboarding.steps');
    @endphp

    <form method="POST" action="{{ route('onboarding.store') }}"
          x-data="{
              step: {{ $startStep }}, total: {{ $steps }},
              goal: @js(old('goal')), days: @js((int) old('days', 0)), minutes: @js((int) old('minutes', 0)),
              equipment: @js(array_map('intval', old('equipment', []))), avoid: @js(array_map('intval', old('avoid', []))),
              common: @js($commonIds),
              toggle(list, id) { const i = this[list].indexOf(id); i === -1 ? this[list].push(id) : this[list].splice(i, 1) },
              experience: @js(old('experience')), split: @js(old('split', '')),
              splitOptions() { const n = this.trainingDays.length; if (!['intermediate', 'advanced'].includes(this.experience)) return []; return [...(n >= 4 ? ['upper_lower'] : []), ...(n >= 3 ? ['ppl'] : []), 'full_body'] },
              maxDays() { return ({ intermediate: 4, advanced: 6 })[this.experience] ?? 3 },
              can() { return [null, !!this.experience, true, !!this.goal, this.trainingDays.length >= 2 && this.minutes > 0, this.equipment.length > 0][this.step] },
              place: @js(old('equipment') ? 'custom' : null),
              trainingDays: @js(array_map('intval', old('training_days', []))), requestedDays: @js((int) old('days', 0)), capped: false,
              toggleDay(d) { const i = this.trainingDays.indexOf(d); if (i !== -1) { this.trainingDays.splice(i, 1); this.capped = false; return } if (this.trainingDays.length >= this.maxDays()) { this.capped = true; this.requestedDays = Math.max(this.requestedDays, this.trainingDays.length + 1); return } this.trainingDays.push(d); this.trainingDays.sort() },
              height: @js(old('height_cm')), weight: @js(old('weight_kg')),
              adv: @js(__('onboarding.advice')),
              advice() { return this.$bmi(this.height, this.weight) },
              skipBody() { this.height = null; this.weight = null; this.$root.querySelectorAll('[name=birth_year],[name=height_cm],[name=weight_kg]').forEach((i) => (i.value = '')); this.step = 3 },
              go(n) { if (n < this.step) this.step = n },
              eqTab: 'mesin', avTab: 'legs',
              count(list, ids) { return ids.filter((i) => this[list].includes(i)).length },
          }"
          @submit="if (step < total) { $event.preventDefault(); if (can()) step++ }"
          class="h-[100dvh] overflow-hidden lg:grid lg:grid-cols-[23rem_minmax(0,1fr)]">
        @csrf

        {{-- Panel langkah (desktop) --}}
        <aside class="relative hidden h-[100dvh] overflow-hidden border-r hairline p-10 lg:flex lg:flex-col xl:p-12">
            <div class="pointer-events-none absolute -left-24 bottom-0 h-96 w-96 rounded-full bg-brand-400/[.10] blur-[100px]"></div>
            <x-brand class="relative" />
            <p class="relative mt-10 text-sm leading-relaxed text-gray-400">{{ __('onboarding.step_intro') }}</p>
            <ol class="relative mt-10 space-y-1">
                @foreach ($stepNames as $i => $name)
                    @php $n = $i + 1; @endphp
                    <li>
                        <button type="button" @click="go({{ $n }})" class="flex w-full items-center gap-4 rounded-xl px-3 py-3 text-left transition" :class="step === {{ $n }} ? 'bg-white/[.06]' : (step > {{ $n }} ? 'hover:bg-white/[.04]' : 'cursor-default')">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full border text-sm font-semibold transition"
                                  :class="step > {{ $n }} ? 'border-brand-300 bg-brand-300 text-gray-950' : (step === {{ $n }} ? 'border-brand-300 text-brand-200' : 'border-white/15 text-gray-500')">
                                <template x-if="step > {{ $n }}"><svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M7.7 13.3 4.4 10l-1.1 1.1 4.4 4.4 9-9-1.1-1.1z"/></svg></template>
                                <span x-show="step <= {{ $n }}">{{ $n }}</span>
                            </span>
                            <span class="text-sm font-medium" :class="step === {{ $n }} ? 'text-gray-50' : 'text-gray-400'">{{ $name }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>
        </aside>

        <div class="flex h-[100dvh] min-h-0 flex-col">
            {{-- Bar atas (HP/tablet) --}}
            <div class="flex items-center gap-3 px-5 pb-1 pt-[calc(.75rem+env(safe-area-inset-top))] lg:hidden">
                <button type="button" x-show="step > 1" @click="step--" class="chip h-10 w-10 justify-center px-0" aria-label="{{ __('onboarding.back') }}">←</button>
                <x-application-logo x-show="step === 1" class="h-9 w-9 rounded-xl" />
                <div class="h-1 flex-1 overflow-hidden rounded-full bg-white/10" role="progressbar" :aria-valuenow="step" aria-valuemin="1" :aria-valuemax="total"><div class="h-full rounded-full bg-brand-400 transition-all duration-300" :style="`width:${step / total * 100}%`"></div></div>
                <span class="num text-xs text-gray-400" x-text="step + '/' + total"></span>
            </div>

            <div class="mx-auto flex min-h-0 w-full max-w-2xl flex-1 flex-col justify-center overflow-y-auto px-5 py-3 lg:px-12 lg:py-8 [&>section]:my-auto [@media(max-height:700px)]:!py-1">
                <p class="eyebrow hidden lg:block" x-text="'{{ __('onboarding.step', ['n' => ':n', 'total' => $steps]) }}'.replace(':n', step)"></p>

                @if (session('equipment_error'))
                    <div class="card card-pad mb-6 border-warn-400/40" role="alert"><p class="font-semibold text-warn-200">{{ __('onboarding.insufficient_title') }}</p><p class="mt-1 text-sm text-gray-300">{{ session('equipment_error') }}</p></div>
                @endif
                @if ($errors->any())
                    <div class="card card-pad mb-6 border-warn-400/40 text-sm text-warn-200" role="alert">{{ $errors->first() }}</div>
                @endif

                {{-- 1. Pengalaman (EXP-01): menentukan fase awal dan jenis program --}}
                <section x-show="step === 1" class="space-y-4">
                    <div><h1 class="display text-4xl leading-tight sm:text-5xl lg:text-6xl [@media(max-height:760px)]:!text-3xl [@media(max-height:700px)]:!text-2xl">{{ __('onboarding.experience_title') }}</h1><p class="mt-2 text-sm text-gray-400">{{ __('onboarding.experience_hint') }}</p></div>
                    <div class="grid grid-cols-1 gap-2.5 sm:gap-3">
                        @foreach (__('onboarding.experience') as $key => [$title, $sub, $result])
                            <label class="card card-hover relative flex cursor-pointer flex-col gap-0.5 px-4 py-3.5 sm:p-5 [@media(max-height:700px)]:!py-2.5 has-[:checked]:ring-2 has-[:checked]:ring-brand-400">
                                <input type="radio" name="experience" value="{{ $key }}" x-model="experience" class="sr-only">
                                <span class="pr-7 font-semibold leading-tight">{{ $title }}</span>
                                <span class="pr-7 text-sm leading-snug text-gray-400">{{ $sub }}</span>
                                <span class="mt-1 text-xs font-medium text-brand-300 [@media(max-height:700px)]:hidden">{{ $result }}</span>
                                <svg x-show="experience === '{{ $key }}'" class="absolute right-4 top-4 h-5 w-5 text-brand-400" viewBox="0 0 20 20" fill="currentColor"><path d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.3-4.4 4.4a.8.8 0 0 1-1.1 0L6.3 11.2l1.1-1.1 1.4 1.4 3.8-3.9 1.1 1.1Z"/></svg>
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- 2. Data diri (opsional; dasar saran tujuan) --}}
                <section x-show="step === 2" x-cloak class="space-y-4">
                    <div><h1 class="display text-4xl leading-tight sm:text-5xl lg:text-6xl [@media(max-height:760px)]:!text-3xl [@media(max-height:700px)]:!text-2xl">{{ __('onboarding.body_title') }}</h1><p class="mt-2 text-sm text-gray-400">{{ __('onboarding.body_hint') }}</p></div>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <label class="block text-sm text-gray-400">{{ __('onboarding.birth_year') }}<input type="number" inputmode="numeric" name="birth_year" value="{{ old('birth_year') }}" class="field mt-1.5"></label>
                        <label class="block text-sm text-gray-400">{{ __('onboarding.height') }}<input type="number" inputmode="numeric" name="height_cm" x-model.number="height" class="field mt-1.5"></label>
                        <label class="block text-sm text-gray-400">{{ __('onboarding.weight') }}<input type="number" step="0.1" inputmode="decimal" name="weight_kg" x-model.number="weight" class="field mt-1.5"></label>
                    </div>
                </section>

                {{-- 2. Tujuan --}}
                <section x-show="step === 3" x-cloak class="space-y-4">
                    <h1 class="display text-4xl leading-tight sm:text-5xl lg:text-6xl [@media(max-height:760px)]:!text-3xl [@media(max-height:700px)]:!text-2xl">{{ __('onboarding.goal_title') }}</h1>
                    <template x-if="advice()">
                        <div class="card flex items-center gap-4 border-brand-300/25 p-3.5 lg:p-4 [@media(max-height:700px)]:!p-2.5" role="note">
                            <div class="shrink-0 text-center"><p class="eyebrow !text-[11px]" x-text="adv.bmi"></p><p class="display num text-4xl leading-none text-brand-200" x-text="String(advice().bmi).replace('.', ',')"></p></div>
                            <div class="min-w-0 text-sm leading-snug"><p class="text-gray-200 [@media(max-height:700px)]:line-clamp-3" x-text="adv[advice().category]"></p><p class="mt-1 hidden text-xs text-gray-500 lg:block [@media(max-height:860px)]:!hidden" x-text="adv.note"></p></div>
                        </div>
                    </template>
                    <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                        @foreach (__('onboarding.goals') as $key => [$title, $sub])
                            <label class="card card-hover relative flex min-h-[64px] cursor-pointer flex-col justify-center gap-0.5 px-3.5 py-3 sm:min-h-[84px] sm:gap-1 sm:p-5 [@media(max-height:700px)]:!min-h-[52px] has-[:checked]:ring-2 has-[:checked]:ring-brand-400">
                                <input type="radio" name="goal" value="{{ $key }}" x-model="goal" class="sr-only">
                                <span class="pr-5 font-semibold leading-tight">{{ $title }}</span><span x-show="advice()?.goals.includes('{{ $key }}')" class="badge w-fit !py-0 !text-[11px]" x-text="adv.suggested"></span><span class="text-sm leading-snug text-gray-400 [@media(max-height:860px)]:hidden">{{ $sub }}</span>
                                <svg x-show="goal === '{{ $key }}'" class="absolute right-4 top-4 h-5 w-5 text-brand-300" viewBox="0 0 20 20" fill="currentColor"><path d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.3-4.4 4.4a.8.8 0 0 1-1.1 0L6.3 11.2l1.1-1.1 1.4 1.4 3.8-3.9 1.1 1.1Z"/></svg>
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- 3. Jadwal: hari latihan + durasi dalam satu layar --}}
                <section x-show="step === 4" x-cloak class="space-y-4 [@media(max-height:760px)]:space-y-3">
                    <h1 class="display text-4xl leading-tight sm:text-5xl lg:text-6xl [@media(max-height:760px)]:!text-3xl [@media(max-height:700px)]:!text-2xl">{{ __('onboarding.schedule_title') }}</h1>
                    <p class="text-sm text-gray-400 [@media(max-height:700px)]:hidden">{{ __('onboarding.days_pick_hint') }}</p>
                    <input type="hidden" name="days" :value="Math.max(trainingDays.length, requestedDays)">
                    <template x-for="d in trainingDays" :key="d"><input type="hidden" name="training_days[]" :value="d"></template>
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
                    {{-- SPL-01: menengah/mahir boleh memilih split bila jumlah hari mengizinkan --}}
                    <input type="hidden" name="split" :value="splitOptions().includes(split) ? split : ''">
                    <div x-show="splitOptions().length > 1" x-cloak>
                        <p class="mb-2 text-sm text-gray-400">{{ __('onboarding.split_title') }}</p>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="split = ''" class="chip" :class="!splitOptions().includes(split) && 'chip-active'">{{ __('profile.split_auto') }}</button>
                            @foreach (__('profile.splits') as $key => $label)
                                <button type="button" x-show="splitOptions().includes('{{ $key }}')" @click="split = '{{ $key }}'" class="chip" :class="split === '{{ $key }}' && 'chip-active'">{{ $label }}</button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <p class="mb-2 text-sm text-gray-400">{{ __('onboarding.minutes_title') }}</p>
                        <input type="hidden" name="minutes" :value="minutes">
                        <div class="grid grid-cols-5 gap-1.5 sm:gap-2">
                            @foreach ([30, 45, 60, 75, 90] as $m)
                                <button type="button" @click="minutes = {{ $m }}" :aria-pressed="minutes === {{ $m }}" class="card card-hover flex min-h-[64px] flex-col items-center justify-center !rounded-xl px-0 [@media(max-height:700px)]:!min-h-[52px]" :class="minutes === {{ $m }} && '!ring-2 !ring-brand-400 !bg-brand-400/[.08] text-brand-100'"><span class="display num text-2xl">{{ $m }}</span><span class="text-[11px] text-gray-400">{{ __('onboarding.minutes_unit') }}</span></button>
                            @endforeach
                        </div>
                    </div>
                </section>

                {{-- 4. Tempat latihan: preset "Gym biasa" atau pilih sendiri (tab per kelompok) --}}
                <section x-show="step === 5" x-cloak class="space-y-3 [@media(max-height:700px)]:space-y-2">
                    <h1 class="display text-4xl leading-tight sm:text-5xl lg:text-6xl [@media(max-height:760px)]:!text-3xl [@media(max-height:700px)]:!text-2xl">{{ __('onboarding.equipment_title') }}</h1>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="place = 'gym'; equipment = [...common]" :aria-pressed="place === 'gym'" class="card card-hover flex min-h-[72px] flex-col justify-center gap-0.5 p-4 text-left [@media(max-height:700px)]:!min-h-[56px] [@media(max-height:700px)]:!py-2" :class="place === 'gym' && '!ring-2 !ring-brand-400 !bg-brand-400/[.08]'"><span class="font-semibold">{{ __('onboarding.place_gym') }}</span><span class="text-xs text-gray-400">{{ __('onboarding.place_gym_hint') }}</span></button>
                        <button type="button" @click="place = 'custom'" :aria-pressed="place === 'custom'" class="card card-hover flex min-h-[72px] flex-col justify-center gap-0.5 p-4 text-left [@media(max-height:700px)]:!min-h-[56px] [@media(max-height:700px)]:!py-2" :class="place === 'custom' && '!ring-2 !ring-brand-400 !bg-brand-400/[.08]'"><span class="font-semibold">{{ __('onboarding.place_custom') }}</span><span class="text-xs text-gray-400">{{ __('onboarding.place_custom_hint') }}</span></button>
                    </div>
                    <p x-show="place === 'gym'" x-cloak class="text-sm text-gray-400" x-text="@js(__('onboarding.place_gym_selected')).replace(':n', equipment.length)"></p>
                    <div x-show="place === 'custom'" x-cloak class="flex flex-wrap gap-1.5" role="tablist">
                        @foreach ($equipment as $group => $items)
                            <button type="button" role="tab" @click="eqTab = '{{ $group }}'" :aria-selected="eqTab === '{{ $group }}'" class="chip !min-h-[38px] !px-3.5 text-[13px] sm:text-sm [@media(max-height:700px)]:!min-h-[32px] [@media(max-height:700px)]:!px-3" :class="eqTab === '{{ $group }}' && 'chip-active'">
                                {{ __('onboarding.equipment_groups')[$group] ?? $group }}
                                <span class="num rounded-full bg-white/10 px-1.5 text-[11px]" x-show="count('equipment', @js($items->pluck('id')->all())) > 0" x-text="count('equipment', @js($items->pluck('id')->all()))"></span>
                            </button>
                        @endforeach
                    </div>
                    @foreach ($equipment as $group => $items)
                        <div x-show="place === 'custom' && eqTab === '{{ $group }}'" x-cloak class="flex flex-wrap gap-1.5 sm:gap-2">
                            @foreach ($items as $item)
                                <button type="button" @click="toggle('equipment', {{ $item->id }})" class="chip !min-h-[40px] !px-3.5 text-[13px] sm:text-sm [@media(max-height:700px)]:!min-h-[32px]" :class="equipment.includes({{ $item->id }}) && 'chip-active'" :aria-pressed="equipment.includes({{ $item->id }})">{{ $item->name_id }}</button>
                            @endforeach
                        </div>
                    @endforeach
                    <template x-for="id in equipment" :key="id"><input type="hidden" name="equipment[]" :value="id"></template>
                </section>

            </div>

            {{-- Aksi --}}
            <div class="glass z-20 shrink-0 border-t px-5 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] lg:border-0 lg:bg-transparent lg:px-12 lg:pb-10 lg:pt-2 lg:backdrop-blur-none">
                <div class="mx-auto flex w-full max-w-2xl items-center gap-3 lg:max-w-xl">
                    <button type="button" x-show="step > 1" @click="step--" class="btn-ghost hidden lg:inline-flex" x-text="'← {{ __('onboarding.back') }}'"></button>
                    <button type="button" x-show="step === 2" @click="skipBody()" class="btn-quiet" x-text="'{{ __('onboarding.skip') }}'"></button>
                    <button type="submit" class="btn-primary min-h-[52px] flex-1 text-base lg:flex-none lg:px-12" :disabled="!can()" x-text="step < total ? '{{ __('onboarding.next') }}' : '{{ __('onboarding.create') }}'"></button>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
