<x-app-layout :title="__('onboarding.create')">
    <x-slot name="hideNav">1</x-slot>

    @php
        $steps = 6;
        $startStep = session('equipment_error') ? 4 : 1;
        $stepNames = __('onboarding.steps');
    @endphp

    <form method="POST" action="{{ route('onboarding.store') }}"
          x-data="{
              step: {{ $startStep }}, total: {{ $steps }},
              goal: @js(old('goal')), days: @js((int) old('days', 0)), minutes: @js((int) old('minutes', 0)),
              equipment: @js(array_map('intval', old('equipment', []))), avoid: @js(array_map('intval', old('avoid', []))),
              common: @js($commonIds),
              toggle(list, id) { const i = this[list].indexOf(id); i === -1 ? this[list].push(id) : this[list].splice(i, 1) },
              can() { return [null, !!this.goal, this.days > 0, this.minutes > 0, this.equipment.length > 0, true, true][this.step] },
              go(n) { if (n < this.step) this.step = n },
          }"
          @submit="if (step < total) { $event.preventDefault(); if (can()) step++ }"
          class="min-h-screen lg:grid lg:grid-cols-[23rem_minmax(0,1fr)]">
        @csrf

        {{-- Panel langkah (desktop) --}}
        <aside class="relative hidden overflow-hidden border-r hairline p-10 lg:flex lg:flex-col xl:p-12">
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

        <div class="flex min-h-screen flex-col">
            {{-- Bar atas (HP/tablet) --}}
            <div class="flex items-center gap-3 px-5 pb-2 pt-[calc(1rem+env(safe-area-inset-top))] lg:hidden">
                <button type="button" x-show="step > 1" @click="step--" class="chip h-10 w-10 justify-center px-0" aria-label="{{ __('onboarding.back') }}">←</button>
                <x-application-logo x-show="step === 1" class="h-9 w-9 rounded-xl" />
                <div class="h-1 flex-1 overflow-hidden rounded-full bg-white/10" role="progressbar" :aria-valuenow="step" aria-valuemin="1" :aria-valuemax="total"><div class="h-full rounded-full bg-gradient-to-r from-brand-200 to-brand-400 transition-all duration-300" :style="`width:${step / total * 100}%`"></div></div>
                <span class="num text-xs text-gray-400" x-text="step + '/' + total"></span>
            </div>

            <div class="mx-auto w-full max-w-2xl flex-1 px-5 py-6 lg:px-12 lg:py-20">
                <p class="eyebrow hidden lg:block" x-text="'{{ __('onboarding.step', ['n' => ':n', 'total' => $steps]) }}'.replace(':n', step)"></p>

                @if (session('equipment_error'))
                    <div class="card card-pad mb-6 border-warn-400/40" role="alert"><p class="font-semibold text-warn-200">{{ __('onboarding.insufficient_title') }}</p><p class="mt-1 text-sm text-gray-300">{{ session('equipment_error') }}</p></div>
                @endif
                @if ($errors->any())
                    <div class="card card-pad mb-6 border-warn-400/40 text-sm text-warn-200" role="alert">{{ $errors->first() }}</div>
                @endif

                {{-- 1. Tujuan --}}
                <section x-show="step === 1" class="mt-3 space-y-5">
                    <h1 class="display text-4xl leading-tight lg:text-5xl">{{ __('onboarding.goal_title') }}</h1>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (__('onboarding.goals') as $key => [$title, $sub])
                            <label class="card card-hover relative flex min-h-[84px] cursor-pointer flex-col justify-center gap-1 p-5 has-[:checked]:border-brand-300/70 has-[:checked]:from-brand-300/[.14] has-[:checked]:to-brand-300/[.04]">
                                <input type="radio" name="goal" value="{{ $key }}" x-model="goal" class="sr-only">
                                <span class="font-semibold">{{ $title }}</span><span class="text-sm text-gray-400">{{ $sub }}</span>
                                <svg x-show="goal === '{{ $key }}'" class="absolute right-4 top-4 h-5 w-5 text-brand-300" viewBox="0 0 20 20" fill="currentColor"><path d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.7-9.3-4.4 4.4a.8.8 0 0 1-1.1 0L6.3 11.2l1.1-1.1 1.4 1.4 3.8-3.9 1.1 1.1Z"/></svg>
                            </label>
                        @endforeach
                    </div>
                </section>

                {{-- 2. Hari per minggu --}}
                <section x-show="step === 2" x-cloak class="mt-3 space-y-5">
                    <h1 class="display text-4xl leading-tight lg:text-5xl">{{ __('onboarding.days_title') }}</h1>
                    <input type="hidden" name="days" :value="days">
                    <div class="grid grid-cols-3 gap-3">
                        @foreach ([2 => __('onboarding.days_option', ['n' => 2]), 3 => __('onboarding.days_option', ['n' => 3]), 4 => __('onboarding.days_more')] as $n => $label)
                            <button type="button" @click="days = {{ $n }}" class="card card-hover min-h-[96px] px-2 text-center font-semibold" :class="days === {{ $n }} && '!border-brand-300/70 !from-brand-300/[.14] text-brand-100'"><span class="display block text-4xl">{{ $n === 4 ? '4+' : $n }}</span><span class="text-xs text-gray-400">{{ $n === 4 ? '' : 'kali / minggu' }}</span></button>
                        @endforeach
                    </div>
                    <p x-show="days >= 4" x-cloak class="card card-pad text-sm leading-relaxed text-gray-300">{{ __('onboarding.days_capped') }}</p>
                </section>

                {{-- 3. Durasi --}}
                <section x-show="step === 3" x-cloak class="mt-3 space-y-5">
                    <h1 class="display text-4xl leading-tight lg:text-5xl">{{ __('onboarding.minutes_title') }}</h1>
                    <input type="hidden" name="minutes" :value="minutes">
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ([30, 45, 60, 75, 90] as $m)
                            <button type="button" @click="minutes = {{ $m }}" class="card card-hover min-h-[88px] font-semibold" :class="minutes === {{ $m }} && '!border-brand-300/70 !from-brand-300/[.14] text-brand-100'"><span class="display text-4xl">{{ $m }}</span> <span class="block text-xs text-gray-400">menit</span></button>
                        @endforeach
                    </div>
                </section>

                {{-- 4. Equipment --}}
                <section x-show="step === 4" x-cloak class="mt-3 space-y-6">
                    <h1 class="display text-4xl leading-tight lg:text-5xl">{{ __('onboarding.equipment_title') }}</h1>
                    <button type="button" class="btn-ghost w-full sm:w-auto" @click="equipment = [...common]">{{ __('onboarding.equipment_common') }}</button>
                    @foreach ($equipment as $group => $items)
                        <div>
                            <h2 class="eyebrow mb-3">{{ __('onboarding.equipment_groups')[$group] ?? $group }}</h2>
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
                <section x-show="step === 5" x-cloak class="mt-3 space-y-6">
                    <div><h1 class="display text-4xl leading-tight lg:text-5xl">{{ __('onboarding.avoid_title') }}</h1><p class="mt-3 text-gray-400">{{ __('onboarding.avoid_hint') }}</p></div>
                    @foreach ($avoidGroups as $slotName => $items)
                        <div>
                            <h2 class="eyebrow mb-3">{{ $slotName }}</h2>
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
                <section x-show="step === 6" x-cloak class="mt-3 space-y-5">
                    <h1 class="display text-4xl leading-tight lg:text-5xl">{{ __('onboarding.body_title') }}</h1>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <label class="block text-sm text-gray-400">{{ __('onboarding.birth_year') }}<input type="number" inputmode="numeric" name="birth_year" value="{{ old('birth_year') }}" class="field mt-1.5"></label>
                        <label class="block text-sm text-gray-400">{{ __('onboarding.height') }}<input type="number" inputmode="numeric" name="height_cm" value="{{ old('height_cm') }}" class="field mt-1.5"></label>
                        <label class="block text-sm text-gray-400">{{ __('onboarding.weight') }}<input type="number" step="0.1" inputmode="decimal" name="weight_kg" value="{{ old('weight_kg') }}" class="field mt-1.5"></label>
                    </div>
                </section>
            </div>

            {{-- Aksi --}}
            <div class="glass sticky bottom-0 z-20 border-t px-5 py-4 pb-[calc(1rem+env(safe-area-inset-bottom))] lg:static lg:border-0 lg:bg-transparent lg:px-12 lg:pb-16 lg:pt-0 lg:backdrop-blur-none">
                <div class="mx-auto flex w-full max-w-2xl items-center gap-3 lg:max-w-xl">
                    <button type="button" x-show="step > 1" @click="step--" class="btn-ghost hidden lg:inline-flex" x-text="'← {{ __('onboarding.back') }}'"></button>
                    <button type="button" x-show="step === total" @click="$el.form.querySelectorAll('[name=birth_year],[name=height_cm],[name=weight_kg]').forEach(i => i.value = ''); $el.form.requestSubmit()" class="btn-quiet" x-text="'{{ __('onboarding.skip') }}'"></button>
                    <button type="submit" class="btn-primary min-h-[56px] flex-1 text-base lg:flex-none lg:px-12" :disabled="!can()" x-text="step < total ? '{{ __('onboarding.next') }}' : '{{ __('onboarding.create') }}'"></button>
                </div>
            </div>
        </div>
    </form>
</x-app-layout>
