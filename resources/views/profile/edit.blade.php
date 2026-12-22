<x-app-layout :title="__('profile.title')">
    <x-slot name="header"><x-page-header :eyebrow="$user->email" :title="__('profile.title')" /></x-slot>

    @if (session('equipment_affected'))
        <div class="card card-pad mb-6 border-warn-400/40" role="alert">
            <p class="text-warn-200">{{ __('profile.equipment_affected', ['list' => collect(session('equipment_affected'))->pluck('name')->implode(', ')]) }}</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <form method="POST" action="{{ route('profile.equipment.apply') }}">@csrf<button class="btn-primary">{{ __('profile.equipment_apply') }}</button></form>
                <a href="{{ route('profile.edit') }}" class="btn-ghost">{{ __('profile.equipment_keep') }}</a>
            </div>
        </div>
    @endif

    <div class="space-y-10">
        {{-- ===== Latihan ===== --}}
        <section>
            <h2 class="eyebrow mb-4">{{ __('profile.group_training') }}</h2>
            <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2 [&>*]:min-w-0">
                {{-- Tujuan --}}
                <form method="POST" action="{{ route('profile.goal') }}" class="card card-pad space-y-3">
                    @csrf @method('PATCH')
                    <h3 class="font-semibold">{{ __('profile.goal') }}</h3>
                    <select name="goal" class="field">
                        @foreach (__('onboarding.goals') as $key => [$title])
                            <option value="{{ $key }}" @selected($profile?->goal === $key)>{{ $title }}</option>
                        @endforeach
                    </select>
                    <button class="btn-ghost w-full">{{ __('profile.save') }}</button>
                </form>

                {{-- Area fokus (FOC-03) --}}
                <form method="POST" action="{{ route('profile.focus') }}" class="card card-pad space-y-3" x-data="{ focus: @js((array) ($profile?->focus_areas ?? [])), max: {{ (int) config('training.focus.max_regions') }} }">
                    @csrf @method('PATCH')
                    <h3 class="font-semibold">{{ __('profile.focus') }}</h3>
                    <p class="text-sm text-gray-400">{{ __('profile.focus_hint') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach (__('onboarding.focus_areas') as $key => $label)
                            <button type="button" class="chip" :class="focus.includes('{{ $key }}') && 'chip-active'" :aria-pressed="focus.includes('{{ $key }}')"
                                    @click="focus.includes('{{ $key }}') ? focus.splice(focus.indexOf('{{ $key }}'), 1) : (focus.length < max && focus.push('{{ $key }}'))">{{ $label }}</button>
                        @endforeach
                    </div>
                    <template x-for="f in focus" :key="f"><input type="hidden" name="focus[]" :value="f"></template>
                    <button class="btn-ghost w-full">{{ __('profile.save') }}</button>
                </form>

                {{-- Jadwal --}}
                <form method="POST" action="{{ route('profile.schedule') }}" class="card card-pad space-y-3 lg:row-span-2">
                    @csrf @method('PATCH')
                    <h3 class="font-semibold">{{ __('profile.schedule') }}</h3>
                    @php $picked = array_map('intval', $profile?->training_days ?? \App\Domain\Program\Queries\WeekSchedule::defaultDays($program?->days_per_week ?? 3)); @endphp
                    <div x-data="{ days: @js($picked), toggle(d) { const i = this.days.indexOf(d); if (i !== -1) { if (this.days.length > 2) this.days.splice(i, 1) } else if (this.days.length < {{ max(app(\App\Domain\Training\Rules\ExperiencePlan::class)->allowedDays($profile?->experience ?? 'none')) }}) { this.days.push(d); this.days.sort() } } }">
                        <p class="mb-1.5 text-sm text-gray-400">{{ __('profile.days') }}</p>
                        <div class="grid grid-cols-7 gap-1.5">
                            @foreach (__('program.weekdays_short') as $iso => $short)
                                <button type="button" @click="toggle({{ $iso }})" :aria-pressed="days.includes({{ $iso }})" class="chip !min-h-[44px] justify-center !px-0" :class="days.includes({{ $iso }}) && 'chip-active'">{{ $short }}</button>
                            @endforeach
                        </div>
                        <template x-for="d in days" :key="d"><input type="hidden" name="training_days[]" :value="d"></template>
                    </div>
                    <label class="block text-sm text-gray-400">{{ __('profile.minutes') }}
                        <select name="minutes" class="field mt-1">@foreach ([30, 45, 60, 75, 90] as $m)<option value="{{ $m }}" @selected(($program?->session_minutes ?? $profile?->session_minutes) == $m)>{{ __('profile.minutes_option', ['n' => $m]) }}</option>@endforeach</select>
                    </label>
                    <p class="text-xs leading-relaxed text-gray-500">{{ __('profile.days_hint') }}</p>
                    <button class="btn-ghost w-full">{{ __('profile.save') }}</button>
                </form>

                {{-- Equipment: ringkas, buka untuk mengubah --}}
                <form method="POST" action="{{ route('profile.equipment') }}" class="card card-pad" x-data="{ open: false, sel: @js(array_map('intval', $ownedIds)), toggle(id) { const i = this.sel.indexOf(id); i < 0 ? this.sel.push(id) : this.sel.splice(i, 1) } }">
                    @csrf @method('PATCH')
                    <button type="button" class="flex w-full items-center justify-between gap-3 text-left" @click="open = !open" :aria-expanded="open">
                        <span><span class="block font-semibold">{{ __('profile.equipment') }}</span><span class="text-sm text-gray-400" x-text="@js(__('profile.selected', ['n' => '§'])).replace('§', sel.length)"></span></span>
                        <span class="chip shrink-0" x-text="open ? @js(__('profile.close')) : @js(__('profile.edit'))"></span>
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity class="mt-5 space-y-4">
                        @foreach ($equipment as $group => $items)
                            <div><p class="mb-2 text-xs text-gray-500">{{ __('onboarding.equipment_groups')[$group] ?? $group }}</p>
                                <div class="flex flex-wrap gap-2">@foreach ($items as $item)<button type="button" class="chip min-h-[40px]" :class="sel.includes({{ $item->id }}) && 'chip-active'" @click="toggle({{ $item->id }})">{{ $item->name_id }}</button>@endforeach</div></div>
                        @endforeach
                        <template x-for="id in sel" :key="id"><input type="hidden" name="equipment[]" :value="id"></template>
                        <button class="btn-primary w-full">{{ __('profile.save') }}</button>
                    </div>
                </form>

                {{-- Gerakan yang dihindari --}}
                <form method="POST" action="{{ route('profile.avoid') }}" class="card card-pad lg:col-span-2" x-data="{ open: false, sel: @js(array_map('intval', $avoidIds)), toggle(id) { const i = this.sel.indexOf(id); i < 0 ? this.sel.push(id) : this.sel.splice(i, 1) } }">
                    @csrf @method('PATCH')
                    <button type="button" class="flex w-full items-center justify-between gap-3 text-left" @click="open = !open" :aria-expanded="open">
                        <span><span class="block font-semibold">{{ __('profile.avoid') }}</span><span class="text-sm text-gray-400" x-text="sel.length ? @js(__('profile.selected', ['n' => '§'])).replace('§', sel.length) : @js(__('profile.avoid_none_short'))"></span></span>
                        <span class="chip shrink-0" x-text="open ? @js(__('profile.close')) : @js(__('profile.edit'))"></span>
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity class="mt-5">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="chip min-h-[40px]" :class="sel.length === 0 && 'chip-active'" @click="sel = []">{{ __('onboarding.avoid_none') }}</button>@foreach ($avoidOptions as $o)<button type="button" class="chip min-h-[40px]" :class="sel.includes({{ $o['id'] }}) && 'chip-active'" @click="toggle({{ $o['id'] }})">{{ $o['name'] }}</button>@endforeach</div>
                        <template x-for="id in sel" :key="id"><input type="hidden" name="avoid[]" :value="id"></template>
                        <button class="btn-primary mt-5 w-full">{{ __('profile.save') }}</button>
                    </div>
                </form>
            </div>
        </section>

        {{-- ===== Tubuh & akun ===== --}}
        <section>
            <h2 class="eyebrow mb-4">{{ __('profile.group_body') }}</h2>
            <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2 [&>*]:min-w-0">
                <form method="POST" action="{{ route('profile.body') }}" class="card card-pad space-y-3">
                    @csrf @method('PATCH')
                    <h3 class="font-semibold">{{ __('profile.body') }}</h3>
                    <div class="grid grid-cols-3 gap-3">
                        <label class="block text-sm text-gray-400">{{ __('profile.birth_year') }}<input type="number" inputmode="numeric" name="birth_year" value="{{ old('birth_year', $profile?->birth_year) }}" class="field mt-1 px-3"></label>
                        <label class="block text-sm text-gray-400">{{ __('profile.height') }}<input type="number" inputmode="numeric" name="height_cm" value="{{ old('height_cm', $profile?->height_cm) }}" class="field mt-1 px-3"></label>
                        <label class="block text-sm text-gray-400">{{ __('profile.weight') }}<input type="number" inputmode="decimal" step="0.1" name="weight_kg" value="{{ old('weight_kg', $profile?->weight_kg) }}" class="field mt-1 px-3"></label>
                    </div>
                    <label class="block text-sm text-gray-400">{{ __('profile.sex') }}
                        <select name="sex" class="field mt-1"><option value="">{{ __('profile.sex_none') }}</option><option value="male" @selected($profile?->sex === 'male')>{{ __('profile.sex_male') }}</option><option value="female" @selected($profile?->sex === 'female')>{{ __('profile.sex_female') }}</option></select>
                        <span class="mt-1 block text-xs text-gray-500">{{ __('profile.sex_hint') }}</span>
                    </label>
                    <label class="block text-sm text-gray-400">{{ __('profile.timezone') }}
                        <select name="timezone" class="field mt-1">@foreach (__('profile.tz') as $tz => $label)<option value="{{ $tz }}" @selected(($profile?->timezone ?? 'Asia/Jakarta') === $tz)>{{ $label }}</option>@endforeach</select>
                    </label>
                    <button class="btn-ghost w-full">{{ __('profile.save') }}</button>
                </form>
                <div class="card card-pad">@include('profile.partials.update-profile-information-form')</div>
                <div class="card card-pad lg:col-start-2">@include('profile.partials.update-password-form')</div>
            </div>
        </section>

        {{-- ===== Aplikasi & data ===== --}}
        <section>
            <h2 class="eyebrow mb-4">{{ __('profile.group_app') }}</h2>
            <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2 [&>*]:min-w-0">
                <div class="card card-pad space-y-3" x-data="{ theme: window.kalibraTheme?.get() ?? 'dark' }">
                    <h3 class="font-semibold">{{ __('profile.theme') }}</h3>
                    <div class="grid grid-cols-3 gap-2">
                        @foreach (['dark' => __('profile.theme_dark'), 'light' => __('profile.theme_light'), 'system' => __('profile.theme_system')] as $key => $label)
                            <button type="button" class="chip justify-center !px-2" :class="theme === '{{ $key }}' && 'chip-active'" :aria-pressed="theme === '{{ $key }}'" @click="theme = '{{ $key }}'; window.kalibraTheme.set('{{ $key }}')">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="card card-pad space-y-5" x-data="{ restart: {{ $errors->restart->isNotEmpty() ? 'true' : 'false' }} }">
                    <h3 class="font-semibold">{{ __('profile.data') }}</h3>
                    <div class="space-y-3">
                        <p class="text-sm leading-relaxed text-gray-400">{{ __('profile.export_hint') }}</p>
                        <a href="{{ route('profile.export') }}" download class="btn-ghost w-full">{{ __('profile.export') }}</a>
                    </div>
                    <div class="rule-gold"></div>
                    <div class="space-y-3">
                        <p class="text-sm leading-relaxed text-gray-400">{{ __('profile.restart_hint') }}</p>
                        <button type="button" class="btn-ghost w-full" @click="restart = !restart" :aria-expanded="restart">{{ __('profile.restart') }}</button>
                        <form x-show="restart" x-cloak x-transition.opacity method="POST" action="{{ route('profile.restart') }}" class="space-y-3">
                            @csrf
                            <label class="block text-sm text-gray-400">{{ __('profile.restart_experience') }}
                                <select name="experience" class="field mt-1.5">@foreach (__('onboarding.experience') as $key => [$title])<option value="{{ $key }}" @selected(($profile?->experience ?? 'none') === $key)>{{ $title }}</option>@endforeach</select>
                            </label>
                            <label class="block text-sm text-gray-400">{{ __('profile.restart_split') }}
                                <select name="split" class="field mt-1.5"><option value="">{{ __('profile.split_auto') }}</option>@foreach (__('profile.splits') as $key => $label)<option value="{{ $key }}" @selected($profile?->split_preference === $key)>{{ $label }}</option>@endforeach</select>
                                <span class="mt-1 block text-xs text-gray-500">{{ __('profile.split_hint') }}</span>
                            </label>
                            <label class="block text-sm text-gray-400">{{ __('profile.restart_confirm') }}<x-password-input id="restart_password" class="mt-1.5" /></label>
                            <x-input-error :messages="$errors->restart->get('password')" />
                            <button class="btn w-full border border-warn-400/50 bg-warn-500/15 text-warn-200 hover:bg-warn-500/25">{{ __('profile.restart') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-ghost w-full">{{ __('profile.logout') }}</button></form>
            <div class="card card-pad border-warn-400/20">@include('profile.partials.delete-user-form')</div>
        </div>
    </div>
</x-app-layout>
