<ul class="space-y-2">
    @forelse ($sessions as $s)
        <li>
            <a href="{{ route('progress.session', $s) }}" class="card flex items-center justify-between gap-3 p-4">
                <span><span class="block font-semibold">{{ __('progress.session_title', ['type' => $s->session_type]) }}</span><span class="text-xs text-gray-400">{{ $s->started_at->setTimezone(auth()->user()->profile->timezone ?? 'Asia/Jakarta')->translatedFormat('d M Y · H:i') }}</span></span>
                <span class="text-right"><span class="num block">{{ __('progress.sets_n', ['a' => $s->completed_working_sets, 'b' => $s->planned_working_sets]) }}</span><span class="{{ $s->counted ? 'badge' : 'badge-muted' }}">{{ $s->counted ? __('progress.counted_badge') : __('progress.not_counted_badge') }}</span></span>
            </a>
        </li>
    @empty
        <li class="card card-pad text-center text-gray-400">{{ __('progress.history_empty') }}</li>
    @endforelse
</ul>
