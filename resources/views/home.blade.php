<x-app-layout>
    <x-slot name="header">
        <p class="text-sm text-gray-400">{{ __('program.home.greeting', ['name' => \Illuminate\Support\Str::of($user->name)->before(' ')]) }}</p>
        <h1 class="text-2xl font-extrabold">{{ __('nav.home') }}</h1>
    </x-slot>

    @if (! $program)
        <div class="card card-pad text-center">
            <p class="text-gray-300">{{ __('program.home.no_program') }}</p>
            <a href="{{ route('onboarding.show') }}" class="btn-primary mt-4">{{ __('program.home.create') }}</a>
        </div>
    @else
        @if (session('status'))<p class="card card-pad mb-4 text-sm text-brand-200" role="status">{{ session('status') }}</p>@endif

        {{-- Kartu sesi berikutnya --}}
        <section class="relative overflow-hidden rounded-3xl border border-brand-400/20 bg-gradient-to-br from-gray-800 via-gray-900 to-gray-950 p-6 shadow-card">
            <div class="pointer-events-none absolute -right-10 -top-10 h-44 w-44 rounded-full bg-brand-400/20 blur-3xl"></div>
            <p class="eyebrow">{{ __('program.home.next') }}</p>
            <h2 class="mt-2 text-4xl font-extrabold">{{ __('program.session', ['type' => $type]) }}</h2>
            <p class="mt-2 flex gap-4 text-gray-300">
                <span>{{ __('program.home.minutes', ['n' => $minutes]) }}</span>
                <span>{{ __('program.home.exercises', ['n' => $count]) }}</span>
            </p>
            @if (! empty($openSession))
                <a href="{{ route('session.show', $openSession) }}" class="btn-primary mt-6 min-h-[56px] w-full text-base">{{ __('program.home.resume') }}</a>
            @else
                <form method="POST" action="{{ route('session.start') }}" class="mt-6" x-data="{ busy: false }" @submit="busy = true">
                    @csrf
                    <button class="btn-primary min-h-[56px] w-full text-base" :disabled="busy">{{ __('program.home.start') }}</button>
                </form>
            @endif
        </section>

        
        @foreach ($offers ?? [] as $offer)
            <section class="card card-pad mt-4 border-brand-400/30" x-data="{ pick: @js($offer['alternatives'][0]['id'] ?? null) }">
                <p class="leading-relaxed">{{ $offer['text'] }}</p>
                <form method="POST" action="{{ route('offers.respond', $offer['id']) }}" class="mt-4 space-y-3">
                    @csrf
                    @if (in_array($offer['type'], ['swap_after_reset', 'bodyweight_upgrade']) && count($offer['alternatives']) > 1)
                        <div class="flex flex-wrap gap-2">
                            @foreach ($offer['alternatives'] as $alt)
                                <button type="button" class="chip" :class="pick === {{ $alt['id'] }} && 'chip-active'" @click="pick = {{ $alt['id'] }}">{{ $alt['name'] }}</button>
                            @endforeach
                        </div>
                    @elseif (in_array($offer['type'], ['swap_after_reset', 'bodyweight_upgrade']))
                        <p class="text-sm text-brand-300">{{ $offer['alternatives'][0]['name'] ?? '' }}</p>
                    @endif
                    <input type="hidden" name="exercise_id" :value="pick">
                    <div class="grid grid-cols-2 gap-3">
                        <button name="accept" value="0" class="btn-ghost">{{ __('program.offers.decline') }}</button>
                        <button name="accept" value="1" class="btn-primary">{{ __('program.offers.accept') }}</button>
                    </div>
                </form>
            </section>
        @endforeach

        {{-- Posisi perjalanan --}}
        @php $phase = __('program.phases')[$journey['phase']]; @endphp
        <section class="card card-pad mt-4">
            <p class="eyebrow">{{ __('program.home.journey') }}</p>
            <div class="mt-2 flex items-baseline justify-between">
                <h2 class="text-xl font-bold">{{ __('program.phase_map') === '' ? '' : 'Fase '.$journey['phase'] }} · {{ $phase[0] }}</h2>
            </div>
            <p class="mt-1 text-sm text-gray-400">{{ $phase[1] }}</p>
            <div class="mt-4 h-2 overflow-hidden rounded-full bg-white/10"><div class="h-full rounded-full bg-brand-400" style="width: {{ $journey['phase_total'] ? round($journey['in_phase'] / $journey['phase_total'] * 100) : 100 }}%"></div></div>
            <p class="mt-2 text-xs text-gray-400 num">{{ __('program.home.phase_progress', ['a' => $journey['in_phase'], 'b' => $journey['phase_total']]) }} · {{ __('program.home.overall_progress', ['a' => $journey['overall'], 'b' => $journey['overall_total']]) }}</p>
        </section>

        {{-- Titik minggu ini --}}
        <section class="card card-pad mt-4">
            <p class="eyebrow">{{ __('program.home.week') }}</p>
            <div class="mt-3 flex gap-3" aria-label="{{ $week['done'] }}/{{ $week['planned'] }}">
                @for ($i = 0; $i < $week['planned']; $i++)
                    <span class="h-4 w-4 rounded-full {{ $i < $week['done'] ? 'bg-brand-400 shadow-glow' : 'border border-white/20' }}"></span>
                @endfor
            </div>
        </section>
    @endif
</x-app-layout>
