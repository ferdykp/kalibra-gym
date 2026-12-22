<ul class="space-y-2">
    @forelse ($sessions as $s)
        <li>
            <a href="{{ route('progress.session', $s) }}" class="card card-hover flex items-center justify-between gap-3 p-4">
                <span class="flex items-center gap-4"><span class="display grid h-11 w-11 shrink-0 place-items-center rounded-full border border-brand-300/35 text-xl text-brand-200">{{ $s->session_type }}</span><span><span class="block font-semibold">{{ __('progress.session_title', ['type' => $s->session_type]) }}</span><span class="text-xs text-gray-400">{{ $s->started_at->setTimezone(auth()->user()->profile->timezone ?? 'Asia/Jakarta')->translatedFormat('d M Y · H:i') }}</span></span></span>
                <span class="text-right"><span class="num block text-sm">{{ __('progress.sets_n', ['a' => $s->completed_working_sets, 'b' => $s->planned_working_sets]) }}</span><span class="{{ $s->counted ? 'badge' : 'badge-muted' }}">{{ $s->counted ? __('progress.counted_badge') : __('progress.not_counted_badge') }}</span></span>
            </a>
        </li>
    @empty
        <li class="card card-pad text-center text-gray-400">{{ __('progress.history_empty') }}</li>
    @endforelse
</ul>
