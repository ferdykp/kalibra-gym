<x-app-layout :title="__('profile.title')">
    <x-slot name="header"><x-page-header :eyebrow="$user->email" :title="__('profile.title')" /></x-slot>

    @if (session('status') && ! in_array(session('status'), ['profile-updated', 'password-updated']))
        <p class="card card-pad mb-6 text-sm text-brand-100" role="status">{{ session('status') }}</p>
    @endif

    @if (session('equipment_affected'))
        <div class="card card-pad mb-6 border-warn-400/40" role="alert">
            <p class="text-warn-200">{{ __('profile.equipment_affected', ['list' => collect(session('equipment_affected'))->pluck('name')->implode(', ')]) }}</p>
            <div class="mt-4 flex flex-wrap gap-3">
                <form method="POST" action="{{ route('profile.equipment.apply') }}">@csrf<button class="btn-primary">{{ __('profile.equipment_apply') }}</button></form>
                <a href="{{ route('profile.edit') }}" class="btn-ghost">{{ __('profile.equipment_keep') }}</a>
            </div>
        </div>
    @endif

    <div class="grid items-start gap-5 lg:grid-cols-2 [&>*]:min-w-0">
        {{-- Tampilan --}}
        <section class="card card-pad space-y-3 lg:col-span-2" x-data="{ theme: window.kalibraTheme?.get() ?? 'dark' }">
            <h2 class="eyebrow">{{ __('profile.theme') }}</h2>
            <div class="grid grid-cols-3 gap-2 sm:max-w-md">
                @foreach (['dark' => __('profile.theme_dark'), 'light' => __('profile.theme_light'), 'system' => __('profile.theme_system')] as $key => $label)
                    <button type="button" class="chip justify-center" :class="theme === '{{ $key }}' && 'chip-active'" :aria-pressed="theme === '{{ $key }}'" @click="theme = '{{ $key }}'; window.kalibraTheme.set('{{ $key }}')">{{ $label }}</button>
                @endforeach
            </div>
        </section>

        {{-- Tujuan --}}
        <form method="POST" action="{{ route('profile.goal') }}" class="card card-pad space-y-3">
            @csrf @method('PATCH')
            <h2 class="eyebrow">{{ __('profile.goal') }}</h2>
            <select name="goal" class="field">
                @foreach (__('onboarding.goals') as $key => [$title])
                    <option value="{{ $key }}" @selected($profile?->goal === $key)>{{ $title }}</option>
                @endforeach
            </select>
            <button class="btn-ghost w-full">{{ __('profile.save') }}</button>
        </form>

        {{-- Jadwal --}}
        <form method="POST" action="{{ route('profile.schedule') }}" class="card card-pad space-y-3">
            @csrf @method('PATCH')
            <h2 class="eyebrow">{{ __('profile.schedule') }}</h2>
            @php $picked = array_map('intval', $profile?->training_days ?? \App\Domain\Program\Queries\WeekSchedule::defaultDays($program?->days_per_week ?? 3)); @endphp
            <div x-data="{ days: @js($picked), toggle(d) { const i = this.days.indexOf(d); if (i !== -1) { if (this.days.length > 2) this.days.splice(i, 1) } else if (this.days.length < 3) { this.days.push(d); this.days.sort() } } }">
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
            <p class="text-xs text-gray-500">{{ __('profile.days_hint') }}</p>
            <button class="btn-ghost w-full">{{ __('profile.save') }}</button>
        </form>

        {{-- Equipment --}}
        <form method="POST" action="{{ route('profile.equipment') }}" class="card card-pad space-y-4 lg:col-span-2" x-data="{ sel: @js(array_map('intval', $ownedIds)), toggle(id) { const i = this.sel.indexOf(id); i < 0 ? this.sel.push(id) : this.sel.splice(i, 1) } }">
            @csrf @method('PATCH')
            <h2 class="eyebrow">{{ __('profile.equipment') }}</h2>
            @foreach ($equipment as $group => $items)
                <div><p class="mb-2 text-xs text-gray-500">{{ __('onboarding.equipment_groups')[$group] ?? $group }}</p>
                    <div class="flex flex-wrap gap-2">@foreach ($items as $item)<button type="button" class="chip min-h-[44px]" :class="sel.includes({{ $item->id }}) && 'chip-active'" @click="toggle({{ $item->id }})">{{ $item->name_id }}</button>@endforeach</div></div>
            @endforeach
            <template x-for="id in sel" :key="id"><input type="hidden" name="equipment[]" :value="id"></template>
            <button class="btn-ghost w-full">{{ __('profile.save') }}</button>
        </form>

        {{-- Hindari --}}
        <form method="POST" action="{{ route('profile.avoid') }}" class="card card-pad space-y-3 lg:col-span-2" x-data="{ sel: @js(array_map('intval', $avoidIds)), toggle(id) { const i = this.sel.indexOf(id); i < 0 ? this.sel.push(id) : this.sel.splice(i, 1) } }">
            @csrf @method('PATCH')
            <h2 class="eyebrow">{{ __('profile.avoid') }}</h2>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="chip min-h-[44px]" :class="sel.length === 0 && 'chip-active'" @click="sel = []">{{ __('onboarding.avoid_none') }}</button>@foreach ($avoidOptions as $o)<button type="button" class="chip min-h-[44px]" :class="sel.includes({{ $o['id'] }}) && 'chip-active'" @click="toggle({{ $o['id'] }})">{{ $o['name'] }}</button>@endforeach</div>
            <template x-for="id in sel" :key="id"><input type="hidden" name="avoid[]" :value="id"></template>
            <button class="btn-ghost w-full">{{ __('profile.save') }}</button>
        </form>

        {{-- Data diri + zona waktu --}}
        <form method="POST" action="{{ route('profile.body') }}" class="card card-pad space-y-3">
            @csrf @method('PATCH')
            <h2 class="eyebrow">{{ __('profile.body') }}</h2>
            <label class="block text-sm text-gray-400">{{ __('profile.birth_year') }}<input type="number" name="birth_year" value="{{ old('birth_year', $profile?->birth_year) }}" class="field mt-1"></label>
            <label class="block text-sm text-gray-400">{{ __('profile.height') }}<input type="number" name="height_cm" value="{{ old('height_cm', $profile?->height_cm) }}" class="field mt-1"></label>
            <label class="block text-sm text-gray-400">{{ __('profile.weight') }}<input type="number" step="0.1" name="weight_kg" value="{{ old('weight_kg', $profile?->weight_kg) }}" class="field mt-1"></label>
            <label class="block text-sm text-gray-400">{{ __('profile.timezone') }}
                <select name="timezone" class="field mt-1">@foreach (__('profile.tz') as $tz => $label)<option value="{{ $tz }}" @selected(($profile?->timezone ?? 'Asia/Jakarta') === $tz)>{{ $label }}</option>@endforeach</select>
            </label>
            <button class="btn-ghost w-full">{{ __('profile.save') }}</button>
        </form>

        <div class="card card-pad">@include('profile.partials.update-profile-information-form')</div>
        <div class="card card-pad">@include('profile.partials.update-password-form')</div>

        <section class="card card-pad space-y-5 lg:col-span-2" x-data="{ restart: {{ $errors->restart->isNotEmpty() ? 'true' : 'false' }} }">
            <h2 class="eyebrow">{{ __('profile.data') }}</h2>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-gray-400">{{ __('profile.export_hint') }}</p>
                <a href="{{ route('profile.export') }}" class="btn-ghost shrink-0">{{ __('profile.export') }}</a>
            </div>
            <div class="rule-gold"></div>
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-gray-400">{{ __('profile.restart_hint') }}</p>
                <button type="button" class="btn-ghost shrink-0" @click="restart = !restart">{{ __('profile.restart') }}</button>
            </div>
            <form x-show="restart" x-cloak method="POST" action="{{ route('profile.restart') }}" class="space-y-3">
                @csrf
                <label class="block text-sm text-gray-400">{{ __('profile.restart_confirm') }}<input type="password" name="password" autocomplete="current-password" class="field mt-1.5"></label>
                <x-input-error :messages="$errors->restart->get('password')" />
                <button class="btn border border-warn-400/50 bg-warn-500/15 text-warn-200 hover:bg-warn-500/25">{{ __('profile.restart') }}</button>
            </form>
        </section>

        <form method="POST" action="{{ route('logout') }}" class="lg:col-span-2">@csrf<button class="btn-ghost w-full">{{ __('profile.logout') }}</button></form>

        <div class="card card-pad">@include('profile.partials.delete-user-form')</div>
    </div>
</x-app-layout>
