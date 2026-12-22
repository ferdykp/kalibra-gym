<x-app-layout :title="__('nav.home')">
    <x-slot name="header">
        <x-page-header :eyebrow="__('program.home.greeting', ['name' => \Illuminate\Support\Str::of($user->name)->before(' ')])" :title="__('nav.home')" />
    </x-slot>

    @if (! $program)
        <div class="card card-pad mx-auto max-w-lg text-center">
            <p class="text-gray-300">{{ __('program.home.no_program') }}</p>
            <a href="{{ route('onboarding.show') }}" class="btn-primary mt-5">{{ __('program.home.create') }}</a>
        </div>
    @else
        @if (session('status'))<p class="card card-pad mb-6 text-sm text-brand-100" role="status">{{ session('status') }}</p>@endif

        @if ($program->current_phase > $program->phase_announced)
            @php $pn = __('program.phases')[$program->current_phase]; @endphp
            <section class="relative mb-6 overflow-hidden rounded-3xl border border-brand-300/40 bg-gradient-to-br from-brand-400/[.18] via-gray-900 to-gray-950 p-6 lg:p-8">
                <p class="eyebrow">{{ __('program.phase_up.eyebrow') }}</p>
                <h2 class="display mt-2 text-4xl lg:text-5xl">{{ __('program.phase_up.title', ['n' => $program->current_phase, 'name' => $pn[0]]) }}</h2>
                <ul class="mt-4 space-y-2 text-gray-300">
                    @foreach (__('program.phase_up.changes')[$program->current_phase] ?? [] as $line)
                        <li class="flex gap-3"><span class="text-brand-300">→</span><span>{{ $line }}</span></li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('program.phase.seen') }}" class="mt-6">@csrf<button class="btn-primary">{{ __('program.phase_up.ok') }}</button></form>
            </section>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            {{-- Kolom utama --}}
            <div class="space-y-6 lg:col-span-2">
                <section class="relative overflow-hidden rounded-3xl border border-brand-300/25 bg-gradient-to-br from-gray-800 via-gray-900 to-gray-950 p-6 shadow-card lg:p-10">
                    <div class="pointer-events-none absolute -right-16 -top-16 h-72 w-72 rounded-full bg-brand-400/[.18] blur-[80px]"></div>
                    <svg class="pointer-events-none absolute -bottom-16 -right-10 h-72 w-72 text-brand-300/[.08]" viewBox="0 0 400 400" fill="none" stroke="currentColor"><circle cx="200" cy="200" r="70"/><circle cx="200" cy="200" r="120"/><circle cx="200" cy="200" r="170"/></svg>
                    <div class="relative lg:flex lg:items-end lg:justify-between lg:gap-10">
                        <div>
                            <p class="eyebrow">{{ __('program.home.next') }}</p>
                            <h2 class="display mt-3 whitespace-nowrap text-7xl leading-none lg:text-8xl">{{ __('program.session', ['type' => $type]) }}</h2>
                            <p class="mt-4 flex gap-5 text-gray-300"><span class="num">{{ __('program.home.minutes', ['n' => $minutes]) }}</span><span>{{ __('program.home.exercises', ['n' => $count]) }}</span></p>
                        </div>
                        <div class="mt-7 lg:mt-0 lg:w-72 lg:shrink-0">
                            @if (! empty($openSession))
                                <a href="{{ route('session.show', $openSession) }}" class="btn-primary min-h-[56px] w-full text-base">{{ __('program.home.resume') }}</a>
                            @else
                                <form method="POST" action="{{ route('session.start') }}" x-data="{ busy: false, online: navigator.onLine }" @online.window="online = true" @offline.window="online = false" @submit="if (!online) { $event.preventDefault(); return } busy = true">
                                    @csrf
                                    <button class="btn-primary min-h-[56px] w-full text-base" :disabled="busy || !online">{{ __('program.home.start') }}</button>
                                    <p x-show="!online" x-cloak class="mt-2 text-sm text-warn-200">{{ __('program.start_offline') }}</p>
                                </form>
                            @endif
                        </div>
                    </div>
                    {{-- Pratinjau isi sesi (layar lebar) --}}
                    <ol class="relative mt-6 grid gap-x-8 gap-y-0.5 border-t hairline pt-4 sm:mt-8 sm:grid-cols-2 sm:pt-6">
                        @foreach ($preview as $i => $e)
                            <li class="flex items-center gap-3 py-1.5 text-sm sm:py-2"><span class="num w-5 text-gray-500">{{ $i + 1 }}</span><span class="flex-1 truncate">{{ $e->exercise->displayName() }}</span><span class="num text-gray-400">{{ $e->sets }}×{{ $e->rep_min }}–{{ $e->rep_max }}</span></li>
                        @endforeach
                    </ol>
                </section>

                @foreach ($offers ?? [] as $offer)
                    <section class="card card-pad border-brand-300/30" x-data="{ pick: @js($offer['alternatives'][0]['id'] ?? null) }">
                        <p class="eyebrow">Tawaran</p>
                        <p class="mt-2 text-lg leading-relaxed">{{ $offer['text'] }}</p>
                        <form method="POST" action="{{ route('offers.respond', $offer['id']) }}" class="mt-5 space-y-4">
                            @csrf
                            @if (in_array($offer['type'], ['swap_after_reset', 'bodyweight_upgrade']) && count($offer['alternatives']) > 1)
                                <div class="flex flex-wrap gap-2">@foreach ($offer['alternatives'] as $alt)<button type="button" class="chip" :class="pick === {{ $alt['id'] }} && 'chip-active'" @click="pick = {{ $alt['id'] }}">{{ $alt['name'] }}</button>@endforeach</div>
                            @elseif (in_array($offer['type'], ['swap_after_reset', 'bodyweight_upgrade']))
                                <p class="text-sm text-brand-200">{{ $offer['alternatives'][0]['name'] ?? '' }}</p>
                            @endif
                            <input type="hidden" name="exercise_id" :value="pick">
                            <div class="grid grid-cols-2 gap-3 sm:max-w-sm">
                                <button name="accept" value="0" class="btn-ghost">{{ __('program.offers.decline') }}</button>
                                <button name="accept" value="1" class="btn-primary">{{ __('program.offers.accept') }}</button>
                            </div>
                        </form>
                    </section>
                @endforeach
            </div>

            {{-- Kolom samping --}}
            <div class="space-y-6">
                @php $phase = __('program.phases')[$journey['phase']]; $pct = $journey['phase_total'] ? round($journey['in_phase'] / $journey['phase_total'] * 100) : 100; @endphp
                <section class="card card-pad">
                    <p class="eyebrow">{{ __('program.home.journey') }}</p>
                    <h2 class="display mt-3 text-4xl leading-tight">{{ $phase[0] }}</h2>
                    <p class="num mt-1 text-xs uppercase tracking-widest text-gray-500">Fase {{ $journey['phase'] }} / 4</p>
                    <p class="mt-3 text-sm leading-relaxed text-gray-400">{{ $phase[1] }}</p>
                    <div class="mt-5 h-1.5 overflow-hidden rounded-full bg-white/10"><div class="h-full rounded-full bg-gradient-to-r from-brand-200 to-brand-400" style="width: {{ $pct }}%"></div></div>
                    <p class="num mt-3 text-xs text-gray-400">{{ __('program.home.phase_progress', ['a' => $journey['in_phase'], 'b' => $journey['phase_total']]) }}</p>
                    <p class="num text-xs text-gray-500">{{ __('program.home.overall_progress', ['a' => $journey['overall'], 'b' => $journey['overall_total']]) }}</p>
                </section>

                <section class="card card-pad">
                    <p class="eyebrow">{{ __('program.home.week') }}</p>
                    <div class="mt-4 flex gap-3" aria-label="{{ $week['done'] }}/{{ $week['planned'] }}">
                        @for ($i = 0; $i < $week['planned']; $i++)
                            <span class="h-5 w-5 rounded-full {{ $i < $week['done'] ? 'bg-gradient-to-b from-brand-200 to-brand-400 shadow-glow' : 'border border-white/20' }}"></span>
                        @endfor
                    </div>
                    <p class="num mt-3 text-sm text-gray-400">{{ $week['done'] }} / {{ $week['planned'] }}</p>
                </section>
            </div>
        </div>
    @endif
</x-app-layout>
