<ul>
    @forelse ($sessions as $s)
        <li>
            <a href="{{ route('progress.session', $s) }}" class="flex items-center gap-3.5 border-b hairline py-3 transition hover:bg-white/[.02]">
                <span class="display grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-gray-800 text-lg">{{ workout_number($s->session_type) }}</span>
                <span class="min-w-0 flex-1"><span class="block font-semibold">{{ workout_name($s->session_type) }}</span><span class="text-xs text-gray-400">{{ $s->started_at->setTimezone(auth()->user()->profile->timezone ?? 'Asia/Jakarta')->translatedFormat('d M Y · H:i') }}</span></span>
                <span class="text-right"><span class="num block text-sm">{{ __('progress.sets_n', ['a' => $s->completed_working_sets, 'b' => $s->planned_working_sets]) }}</span><span class="text-xs {{ $s->counted ? 'text-ok-400' : 'text-gray-500' }}">{{ $s->counted ? '✓ '.__('progress.counted_badge') : __('progress.not_counted_badge') }}</span></span>
            </a>
        </li>
    @empty
        <li class="card card-pad text-center text-gray-400">{{ __('progress.history_empty') }}</li>
    @endforelse
</ul>
