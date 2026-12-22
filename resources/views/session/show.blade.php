<x-app-layout :title="__('session.title')">
    <x-slot name="hideNav">1</x-slot>

    <div x-data="sessionApp({ uuid: @js($session->uuid), homeUrl: @js(route('dashboard')), t: @js(__('session')) })" x-init="init()" x-effect="document.body.classList.toggle('overflow-hidden', !!rest || !!sheet)" class="min-h-screen lg:grid lg:grid-cols-[19rem_minmax(0,1fr)]">
        {{-- Panel sesi (desktop): daftar exercise + status --}}
        <aside class="relative hidden flex-col border-r hairline bg-gray-950/70 p-8 backdrop-blur-xl lg:sticky lg:top-0 lg:flex lg:h-screen">
            <a :href="homeUrl" class="text-sm text-gray-400 transition hover:text-gray-100">← {{ __('session.pause') }}</a>
            <x-brand class="mt-6" />
            <div class="mt-10" x-show="snap">
                <p class="eyebrow" x-text="snap?.session.name || ''"></p>
                <p class="display num mt-2 text-6xl" x-text="elapsed"></p>
            </div>
            <ol class="mt-8 flex-1 space-y-1 overflow-y-auto pr-1" x-show="snap">
                <template x-for="(e, i) in exercises" :key="e.id">
                    <li @click="goTo(i)" class="flex cursor-pointer items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition hover:bg-white/[.04]" :class="i === idx && screen !== 'summary' ? 'bg-white/[.07] text-gray-50' : 'text-gray-400'">
                        <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full border text-[11px] font-semibold"
                              :class="e.status === 'done' ? 'border-brand-300 bg-brand-300 text-gray-950' : (e.status === 'skipped' || e.status === 'swapped' ? 'border-white/10 text-gray-600' : (i === idx ? 'border-brand-300 text-brand-200' : 'border-white/15'))">
                            <template x-if="e.status === 'done'"><svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor"><path d="M7.7 13.3 4.4 10l-1.1 1.1 4.4 4.4 9-9-1.1-1.1z"/></svg></template>
                            <span x-show="e.status !== 'done'" x-text="i + 1"></span>
                        </span>
                        <span class="flex-1 truncate" :class="(e.status === 'skipped' || e.status === 'swapped') && 'line-through'" x-text="e.exercise.name"></span>
                    </li>
                </template>
            </ol>
            <button type="button" class="btn-ghost mb-4 w-full" x-show="snap && !finished" @click="openEnd()">{{ __('session.end_open') }}</button>
            <div class="text-xs leading-relaxed text-gray-500" aria-live="polite">
                <p x-show="!online" class="font-semibold text-warn-300" x-text="t.offline"></p>
                <p x-show="pendingOps > 0" x-text="t.pending.replace(':n', pendingOps)"></p>
                <p x-show="syncing" x-text="t.syncing"></p>
            </div>
        </aside>

        <div class="relative flex min-h-screen flex-col">
            {{-- Header tetap (HP/tablet) --}}
            <header class="glass sticky top-0 z-30 flex items-center gap-3 border-b px-4 py-3 pt-[calc(0.75rem+env(safe-area-inset-top))] lg:hidden">
                <a :href="homeUrl" class="chip">← {{ __('session.pause') }}</a>
                <div class="min-w-0 flex-1 text-center">
                    <button type="button" @click="openList()" class="mx-auto flex max-w-full items-center gap-1 truncate text-sm font-semibold" x-show="screen === 'exercise' || screen === 'calibration' || screen === 'cardio'"><span class="truncate" x-text="t.exercise_of.replace(':a', idx + 1).replace(':b', total)"></span><svg class="h-4 w-4 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg></button>
                    <p class="num text-xs text-gray-400" x-show="snap" x-text="elapsed"></p>
                </div>
                <button type="button" class="chip !min-h-[34px] !px-3 text-xs" x-show="snap && !finished" @click="openEnd()">{{ __('session.end_open') }}</button>
                <div class="text-right text-[11px] leading-tight text-gray-400" aria-live="polite">
                    <p x-show="!online" class="font-semibold text-warn-300" x-text="t.offline"></p>
                    <p x-show="pendingOps > 0" x-text="t.pending.replace(':n', pendingOps)"></p>
                    <p x-show="syncing" x-text="t.syncing"></p>
                </div>
            </header>

            <p x-show="toast" x-cloak x-text="toast" class="card card-pad fixed inset-x-4 top-20 z-50 mx-auto max-w-md text-center text-sm" role="status"></p>

            <main class="mx-auto flex w-full flex-1 flex-col justify-center px-5 pt-4 lg:px-10 lg:pt-10" :class="[(screen === 'exercise' && allSetsDone && !rest) ? 'pb-28' : 'pb-6 lg:pb-10', screen === 'exercise' ? 'max-w-2xl lg:max-w-6xl' : 'max-w-2xl']">
            <p x-show="loading" class="py-20 text-center text-gray-400" x-text="t.loading"></p>
            <p x-show="error" x-cloak class="card card-pad text-warn-200" x-text="error" role="alert"></p>

            {{-- Tur sesi pertama --}}
            <section x-show="screen === 'tour'" x-cloak class="space-y-6">
                <template x-for="(slide, i) in t.tour" :key="i">
                    <div x-show="tourStep === i + 1" class="space-y-4">
                        <p class="eyebrow" x-text="(i + 1) + ' / ' + t.tour.length"></p>
                        <h1 class="display text-5xl leading-[.95] lg:text-6xl [@media(max-height:700px)]:!text-4xl" x-text="slide[0]"></h1>
                        <p class="text-lg leading-relaxed text-gray-300" x-text="slide[1]"></p>
                    </div>
                </template>
                <div class="flex gap-2" aria-hidden="true"><template x-for="(s, i) in t.tour" :key="i"><span class="h-1.5 rounded-full transition-all" :class="tourStep === i + 1 ? 'w-8 bg-brand-300' : 'w-3 bg-white/15'"></span></template></div>
                <div class="flex gap-3">
                    <button class="btn-quiet" @click="endTour()" x-text="t.tour_skip"></button>
                    <button class="btn-primary min-h-[52px] flex-1" @click="nextTour()" x-text="tourStep >= t.tour.length ? t.tour_start : t.tour_next"></button>
                </div>
            </section>

            {{-- a. Pemanasan --}}
            <section x-show="screen === 'warmup'" x-cloak class="space-y-5">
                <p x-show="snap?.session.deload" class="rounded-2xl bg-brand-400/10 px-4 py-3 text-sm text-gray-200 ring-1 ring-brand-400/30"><span class="font-semibold text-brand-300" x-text="t.deload_title"></span> · <span x-text="t.deload_body"></span></p>
                {{-- STR-08: pemanasan cardio ringan, alat sesuai yang dimiliki pengguna --}}
                <div class="relative overflow-hidden rounded-[22px] bg-gray-800 ring-1 ring-white/[.06]" :class="(snap?.session.warmup?.images || []).length ? 'h-56 sm:h-72 [@media(max-height:700px)]:!h-40' : ''">
                    <template x-if="(snap?.session.warmup?.images || []).length">
                        <div class="absolute inset-0">
                            <img :src="snap.session.warmup.images[0]" :alt="snap.session.warmup.name" class="photo h-full w-full object-cover">
                            <img x-show="snap.session.warmup.images[1]" :src="snap.session.warmup.images[1]" alt="" aria-hidden="true" class="kb-frame2 photo absolute inset-0 h-full w-full object-cover">
                            <div class="absolute inset-0 bg-gradient-to-b from-transparent from-30% to-black/85"></div>
                        </div>
                    </template>
                    <div :class="(snap?.session.warmup?.images || []).length ? 'absolute inset-x-4 bottom-3.5' : 'p-5'">
                        <p class="text-xs font-semibold text-brand-300">{{ __('session.warmup_title') }} · <span x-text="t.warmup_minutes.replace(':n', snap?.session.warmup?.minutes ?? 5)"></span></p>
                        <h1 class="display mt-0.5 text-3xl sm:text-4xl" :class="(snap?.session.warmup?.images || []).length && 'text-[#fff]'" x-text="snap?.session.warmup?.name"></h1>
                    </div>
                </div>
                <p class="text-lg leading-relaxed text-gray-200" x-text="snap?.session.warmup?.body"></p>
                {{-- Timer hitung mundur pemanasan (lokal, tidak dicatat) --}}
                <div x-data="{ left: null, iv: null, total() { return (snap?.session.warmup?.minutes ?? 5) * 60 }, toggle() { if (this.iv) { clearInterval(this.iv); this.iv = null; return } if (this.left === null || this.left <= 0) this.left = this.total(); this.iv = setInterval(() => { this.left--; if (this.left <= 0) { clearInterval(this.iv); this.iv = null; navigator.vibrate?.(300) } }, 1000) }, fmtT(s) { return Math.floor(s / 60) + ':' + String(s % 60).padStart(2, '0') } }" x-effect="if (screen !== 'warmup' && iv) { clearInterval(iv); iv = null }" class="flex items-center gap-4 rounded-2xl bg-gray-900 p-4 ring-1 ring-white/[.06]">
                    <p class="display num flex-1 text-4xl" x-text="fmtT(left ?? total())" aria-live="off"></p>
                    <button type="button" class="btn-ghost min-w-[7.5rem]" @click="toggle()" x-text="iv ? t.timer_pause : (left !== null && left > 0 && left < total() ? t.timer_resume : (left === 0 ? t.timer_restart : t.timer_start))"></button>
                </div>
                <template x-if="snap?.session.gap_policy === 'small'"><p class="card card-pad text-sm text-gray-300" x-text="t.gap_small.replace(':days', snap.session.gap_days)"></p></template>
                <template x-if="snap?.session.gap_policy === 'large'"><p class="card card-pad text-sm text-gray-300" x-text="t.gap_large"></p></template>
                <button class="btn-primary min-h-[56px] w-full" @click="finishWarmup()" x-text="t.warmup_next"></button>
                <button class="min-h-[48px] w-full text-sm text-gray-400" @click="finishWarmup()" x-text="t.warmup_skip"></button>
            </section>

            {{-- b. Layar exercise: demo gerakan + info di kiri, pencatatan set di kanan (layar lebar) --}}
            <section x-show="screen === 'exercise'" x-cloak>
                <template x-if="ex">
                    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(0,25rem)] lg:items-start lg:gap-10 [@media(max-height:700px)]:gap-3">
                        <div class="space-y-4 lg:sticky lg:top-10 [@media(max-height:700px)]:space-y-3">
                            {{-- Demo gerakan: dua foto sumber bergantian (awal ↔ akhir), bisa dijeda dan dipilih per posisi --}}
                            <figure x-show="ex.exercise.images[0]" x-data="{ playing: true, frame: 1 }" class="relative overflow-hidden rounded-[22px] bg-[#f4f4f2] ring-1 ring-white/[.06]">
                                <div class="relative aspect-[4/3] max-h-[38vh] w-full lg:max-h-none [@media(max-height:700px)]:max-h-[28vh]">
                                    <img :src="ex.exercise.images[0]" :alt="ex.exercise.name" class="absolute inset-0 h-full w-full object-contain">
                                    <img x-show="ex.exercise.images[1]" :src="ex.exercise.images[1]" alt="" aria-hidden="true" class="absolute inset-0 h-full w-full object-contain transition-opacity duration-300"
                                         :class="playing ? 'kb-frame2' : (frame === 2 ? 'opacity-100' : 'opacity-0')">
                                </div>
                                <button type="button" class="absolute right-3 top-3 flex h-9 items-center gap-1.5 rounded-full bg-gray-950/80 px-3 text-[13px] font-semibold text-gray-50 backdrop-blur" @click="sheet = 'guide'">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                                    <span x-text="t.how_to"></span>
                                </button>
                                <figcaption class="absolute inset-x-3 bottom-3 flex items-center gap-2">
                                    <button type="button" x-show="ex.exercise.images[1]" @click="playing = !playing" class="grid h-9 w-9 place-items-center rounded-full bg-gray-950/80 text-gray-50 backdrop-blur" :aria-label="playing ? t.demo_pause : t.demo_play">
                                        <svg x-show="playing" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/></svg>
                                        <svg x-show="!playing" class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg>
                                    </button>
                                    <div x-show="ex.exercise.images[1]" class="flex rounded-full bg-gray-950/80 p-0.5 text-[12px] font-semibold backdrop-blur">
                                        <button type="button" @click="playing = false; frame = 1" class="rounded-full px-3 py-1.5 transition" :class="!playing && frame === 1 ? 'bg-gray-50 text-gray-950' : 'text-gray-200'" x-text="t.demo_start"></button>
                                        <button type="button" @click="playing = false; frame = 2" class="rounded-full px-3 py-1.5 transition" :class="!playing && frame === 2 ? 'bg-gray-50 text-gray-950' : 'text-gray-200'" x-text="t.demo_end"></button>
                                    </div>
                                    <a :href="'https://www.youtube.com/results?search_query=' + encodeURIComponent(ex.exercise.name + ' exercise form')" target="_blank" rel="noopener noreferrer"
                                       class="ml-auto flex h-9 items-center gap-1.5 rounded-full bg-gray-950/80 px-3 text-[13px] font-semibold text-gray-50 backdrop-blur">
                                        <svg class="h-4 w-4 text-brand-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4a2.5 2.5 0 0 0-1.8 1.8C2 8.8 2 12 2 12s0 3.2.4 4.8a2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8c.4-1.6.4-4.8.4-4.8s0-3.2-.4-4.8ZM10 15V9l5.2 3L10 15Z"/></svg>
                                        <span x-text="t.watch_video"></span>
                                    </a>
                                </figcaption>
                            </figure>

                            <div>
                                <p class="text-xs font-semibold text-brand-300" x-text="t.exercise_of.replace(':a', idx + 1).replace(':b', total)"></p>
                                <h1 class="display mt-0.5 text-3xl leading-tight sm:text-4xl [@media(max-height:700px)]:!text-2xl" x-text="ex.exercise.name"></h1>
                                <ul class="mt-2 flex flex-wrap gap-1.5" x-show="ex.exercise.muscles.primary.length">
                                    <template x-for="m in ex.exercise.muscles.primary" :key="m"><li class="rounded-full bg-brand-400/15 px-2.5 py-0.5 text-xs font-medium capitalize text-brand-200" x-text="m"></li></template>
                                    <template x-for="m in ex.exercise.muscles.secondary.slice(0, 2)" :key="'s' + m"><li class="rounded-full bg-white/[.06] px-2.5 py-0.5 text-xs capitalize text-gray-400" x-text="m"></li></template>
                                </ul>
                            </div>

                            {{-- Target ringkas: tiga angka yang paling dibutuhkan --}}
                            <dl class="grid grid-cols-3 gap-2 [@media(max-height:700px)]:hidden">
                                <div class="rounded-2xl bg-gray-900 px-3 py-2.5 ring-1 ring-white/[.06]"><dt class="text-[11px] text-gray-500" x-text="t.stat_sets"></dt><dd class="num text-xl" x-text="ex.sets_planned"></dd></div>
                                <div class="rounded-2xl bg-gray-900 px-3 py-2.5 ring-1 ring-white/[.06]"><dt class="text-[11px] text-gray-500" x-text="ex.measure_type === 'time' ? t.seconds : t.reps"></dt><dd class="num text-xl" x-text="ex.rep_min === ex.rep_max ? ex.rep_max : ex.rep_min + '–' + ex.rep_max"></dd></div>
                                <div class="rounded-2xl bg-gray-900 px-3 py-2.5 ring-1 ring-white/[.06]"><dt class="text-[11px] text-gray-500" x-text="t.stat_rest"></dt><dd class="num text-xl" x-text="ex.rest_seconds + 's'"></dd></div>
                            </dl>
                            <p x-show="ex.exercise.needs_supervision" class="card card-pad border-warn-400/40 text-sm text-warn-200" x-text="t.supervision"></p>
                            <button type="button" x-show="ex.note" @click="openNote()" class="block w-full rounded-xl border border-brand-300/20 bg-brand-300/[.06] px-3 py-2 text-left text-sm text-brand-100"><span class="mr-1 text-brand-300">✎</span><span x-text="ex.note"></span></button>
                        </div>

                        <div class="space-y-4 [@media(max-height:700px)]:space-y-3">
                            <div x-show="warmupHint && !warmupDoneForEx && !editing" class="flex items-center justify-between gap-3 rounded-xl border hairline bg-white/[.03] px-3 py-2">
                                <span class="text-sm text-gray-300" x-text="t.warmup_do.replace(':weight', fmt(warmupHint))"></span>
                                <button type="button" class="chip !min-h-[34px] shrink-0 !px-3 text-xs" @click="logWarmup()" x-text="t.warmup_log"></button>
                            </div>
                            <p x-show="warmupHint && warmupDoneForEx" class="text-xs text-gray-500" x-text="'✓ ' + t.warmup_logged"></p>

                            {{-- Daftar set: selesai (ketuk untuk ubah), sedang berjalan, dan yang akan datang --}}
                            <ol class="overflow-hidden rounded-2xl bg-gray-900 ring-1 ring-white/[.06]">
                                <template x-for="s in sets" :key="s.uuid">
                                    <li><button type="button" class="flex w-full items-center gap-3 border-b hairline px-4 py-2.5 text-left transition hover:bg-white/[.03]" @click="editSet(s)" :aria-label="t.set.replace(':n', s.set_no)">
                                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-brand-400 text-gray-950"><svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path d="M7.7 13.3 4.4 10l-1.1 1.1 4.4 4.4 9-9-1.1-1.1z"/></svg></span>
                                        <span class="flex-1 text-sm text-gray-400" x-text="t.set.replace(':n', s.set_no)"></span>
                                        <span class="num text-base" x-text="(s.weight_kg != null ? fmt(s.weight_kg) + ' kg × ' : '') + s.reps"></span>
                                        <span class="text-xs text-gray-500">✎</span>
                                    </button></li>
                                </template>
                                <li x-show="!allSetsDone && !editing" class="flex items-center gap-3 border-b hairline bg-brand-400/[.07] px-4 py-2.5">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full ring-2 ring-brand-400 text-xs font-bold text-brand-200" x-text="pending ? pending.set_no : draft.set_no"></span>
                                    <span class="flex-1 text-sm font-semibold text-brand-200" x-text="t.set_now"></span>
                                    <span class="num text-base" x-text="pending ? ((pending.weight_kg != null ? fmt(pending.weight_kg) + ' kg × ' : '') + pending.reps) : ((isWeighted ? fmt(draft.weight) + ' kg × ' : '') + draft.reps)"></span>
                                </li>
                                <template x-for="u in (allSetsDone || editing || pending ? [] : upcoming)" :key="'u' + u.set_no">
                                    <li class="flex items-center gap-3 border-b hairline px-4 py-2.5 text-gray-500">
                                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full ring-1 ring-white/15 text-xs" x-text="u.set_no"></span>
                                        <span class="flex-1 text-sm" x-text="t.set.replace(':n', u.set_no)"></span>
                                        <span class="num text-base" x-text="(isWeighted ? fmt(u.weight) + ' kg × ' : '') + u.reps"></span>
                                    </li>
                                </template>
                            </ol>

                            {{-- Set aktif --}}
                            <div x-show="!allSetsDone || editing" class="card card-pad space-y-5 border-brand-400/30">
                                <template x-if="pending">
                                    <div class="space-y-3">
                                        <div><p class="display text-3xl" x-text="t.ask_title"></p><p class="mt-1 text-sm text-gray-400 [@media(max-height:700px)]:hidden" x-text="t.ask_sub"></p></div>
                                        <button class="btn-ghost min-h-[60px] w-full !justify-between [@media(max-height:700px)]:!min-h-[46px]" @click="answerReserve('4_plus')"><span class="whitespace-nowrap font-display text-lg font-bold" x-text="t.ask_4_plus"></span><span class="text-xs font-normal text-gray-400" x-text="t.ask_4_plus_sub"></span></button>
                                        <button class="btn-ghost min-h-[60px] w-full !justify-between [@media(max-height:700px)]:!min-h-[46px]" @click="answerReserve('2_3')"><span class="whitespace-nowrap font-display text-lg font-bold" x-text="t.ask_2_3"></span><span class="text-xs font-normal text-gray-400" x-text="t.ask_2_3_sub"></span></button>
                                        <button class="btn-ghost min-h-[60px] w-full !justify-between [@media(max-height:700px)]:!min-h-[46px]" @click="answerReserve('0_1')"><span class="whitespace-nowrap font-display text-lg font-bold" x-text="t.ask_0_1"></span><span class="text-xs font-normal text-gray-400" x-text="t.ask_0_1_sub"></span></button>
                                        <div class="flex flex-wrap gap-x-5 gap-y-1 pt-1 text-sm">
                                            <button :class="pending?.technique_flag ? 'text-brand-300 font-semibold' : 'text-gray-400'" @click="toggleTechnique()" x-text="t.flag_technique"></button>
                                            <button class="text-gray-400" @click="sheet = 'discomfort'" x-text="t.flag_discomfort"></button>
                                            <button class="ml-auto text-gray-500" @click="cancelPending()" x-text="t.edit_cancel"></button>
                                        </div>
                                    </div>
                                </template>
                                <div x-show="!pending" class="space-y-5 [@media(max-height:700px)]:space-y-3">
                                    <p class="eyebrow" x-text="(editing ? t.edit_set : t.set).replace(':n', draft.set_no)"></p>
                                    <div class="grid gap-4" :class="isWeighted && 'sm:grid-cols-2 lg:grid-cols-1'">
                                        <div x-show="isWeighted" class="rounded-2xl bg-white/[.03] p-3">
                                            <p class="mb-1 text-center text-xs text-gray-400" x-text="unitLabel"></p>
                                            <div class="flex items-center justify-between gap-3">
                                                <button class="btn-ghost h-14 w-14 text-2xl [@media(max-height:700px)]:!h-11 [@media(max-height:700px)]:!w-11" @pointerdown.prevent="hold(() => adjustWeight(-1))" @pointerup="release()" @pointerleave="release()" @pointercancel="release()" @click="$event.detail === 0 && adjustWeight(-1)" :aria-label="t.weight + ' −'">−</button>
                                                <p class="num text-5xl leading-none [@media(max-height:700px)]:!text-4xl" x-text="fmt(draft.weight)"></p>
                                                <button class="btn-ghost h-14 w-14 text-2xl [@media(max-height:700px)]:!h-11 [@media(max-height:700px)]:!w-11" @pointerdown.prevent="hold(() => adjustWeight(1))" @pointerup="release()" @pointerleave="release()" @pointercancel="release()" @click="$event.detail === 0 && adjustWeight(1)" :aria-label="t.weight + ' +'">+</button>
                                            </div>
                                            <p x-show="plateText" class="mt-2 text-center text-xs text-brand-200" x-text="plateText"></p>
                                        </div>
                                        <div class="rounded-2xl bg-white/[.03] p-3">
                                            <p class="mb-1 text-center text-xs text-gray-400" x-text="ex.measure_type === 'time' ? t.seconds : t.reps"></p>
                                            <div class="flex items-center justify-between gap-3">
                                                <button class="btn-ghost h-14 w-14 text-2xl [@media(max-height:700px)]:!h-11 [@media(max-height:700px)]:!w-11" @pointerdown.prevent="hold(() => adjustReps(ex.measure_type === 'time' ? -5 : -1))" @pointerup="release()" @pointerleave="release()" @pointercancel="release()" @click="$event.detail === 0 && adjustReps(ex.measure_type === 'time' ? -5 : -1)" :aria-label="t.reps + ' −'">−</button>
                                                <p class="num text-5xl leading-none [@media(max-height:700px)]:!text-4xl" x-text="draft.reps"></p>
                                                <button class="btn-ghost h-14 w-14 text-2xl [@media(max-height:700px)]:!h-11 [@media(max-height:700px)]:!w-11" @pointerdown.prevent="hold(() => adjustReps(ex.measure_type === 'time' ? 5 : 1))" @pointerup="release()" @pointerleave="release()" @pointercancel="release()" @click="$event.detail === 0 && adjustReps(ex.measure_type === 'time' ? 5 : 1)" :aria-label="t.reps + ' +'">+</button>
                                            </div>
                                        </div>
                                    </div>
                                    <template x-if="!editing"><button class="btn-primary min-h-[56px] w-full text-base" @click="completeSet()" x-text="t.done_set"></button></template>
                                    <template x-if="editing"><div class="grid grid-cols-2 gap-3"><button class="btn-ghost min-h-[56px]" @click="cancelEdit()" x-text="t.edit_cancel"></button><button class="btn-primary min-h-[56px]" @click="saveEdit()" x-text="t.edit_save"></button></div></template>
                                </div>
                            </div>

                            <div x-show="!pending" class="grid grid-cols-2 gap-2 text-sm sm:grid-cols-4 lg:grid-cols-2 [&_.chip]:justify-center [@media(max-height:700px)]:gap-1.5 [&_.chip]:[@media(max-height:700px)]:!min-h-[34px]">
                                <button class="chip" @click="sheet = 'guide'" x-text="t.how_to"></button>
                                <button class="chip" @click="sheet = 'swap'" x-show="ex.alternatives.length" x-text="t.swap"></button>
                                <button class="chip" @click="openNote()" x-text="t.note"></button>
                                <button class="chip" @click="openSkip()" x-text="t.skip_exercise"></button>
                            </div>
                        </div>
                    </div>
                </template>
            </section>

            {{-- e. Kalibrasi --}}
            <section x-show="screen === 'calibration'" x-cloak class="space-y-5">
                <template x-if="ex">
                    <div class="space-y-5">
                        <div>
                            <p class="eyebrow" x-text="t.cal_title"></p>
                            <h1 class="display mt-1 text-4xl sm:text-5xl lg:text-6xl [@media(max-height:700px)]:!text-3xl" x-text="ex.exercise.name"></h1>
                        </div>
                        <template x-if="!calib">
                            <div class="space-y-5">
                                <div class="card card-pad space-y-3"><p class="leading-relaxed text-gray-200" x-text="t.cal_intro"></p>
                                    <ol class="space-y-2 text-sm text-gray-300 [@media(max-height:700px)]:hidden"><template x-for="(line, i) in t.cal_steps" :key="i"><li class="flex gap-3"><span class="display num w-4 text-brand-300" x-text="i + 1"></span><span x-text="line"></span></li></template></ol>
                                    <p class="text-xs text-gray-500" x-text="t.cal_first_time"></p></div>
                                <button class="btn-primary min-h-[56px] w-full" @click="startCalibration()" x-text="t.cal_start"></button>
                                <button class="min-h-[48px] w-full text-sm text-gray-400" @click="calibManual()" x-text="t.cal_known"></button>
                            </div>
                        </template>
                        <template x-if="calib && (calib.phase === 'intro')">
                            <div class="card card-pad space-y-5 border-brand-400/30">
                                <p class="eyebrow" x-text="t.cal_try.replace(':n', calib.attempt)"></p>
                                <div class="flex items-center justify-between gap-3">
                                    <button class="btn-ghost h-14 w-14 text-2xl [@media(max-height:700px)]:!h-11 [@media(max-height:700px)]:!w-11" @pointerdown.prevent="hold(() => calibAdjust(-1))" @pointerup="release()" @pointerleave="release()" @pointercancel="release()" @click="$event.detail === 0 && calibAdjust(-1)">−</button>
                                    <div class="text-center"><p class="num text-5xl leading-none [@media(max-height:700px)]:!text-4xl" x-text="fmt(calib.weight)"></p><p class="mt-1 text-xs text-gray-400" x-text="unitLabel"></p></div>
                                    <button class="btn-ghost h-14 w-14 text-2xl [@media(max-height:700px)]:!h-11 [@media(max-height:700px)]:!w-11" @pointerdown.prevent="hold(() => calibAdjust(1))" @pointerup="release()" @pointerleave="release()" @pointercancel="release()" @click="$event.detail === 0 && calibAdjust(1)">+</button>
                                </div>
                                <p class="text-center text-gray-300" x-text="t.cal_do"></p>
                                <button class="btn-primary min-h-[56px] w-full" @click="calibTried()" x-text="t.cal_finished"></button>
                                <button class="min-h-[44px] w-full text-sm text-gray-400" @click="calibManual()" x-text="t.cal_known"></button>
                            </div>
                        </template>
                        <template x-if="calib && calib.phase === 'answer'">
                            <div class="space-y-3">
                                <div class="card card-pad flex items-center justify-between">
                                    <span class="text-sm text-gray-300" x-text="t.cal_reps_done"></span>
                                    <span class="flex items-center gap-3"><button class="btn-ghost h-11 w-11" @click="calib.reps = Math.max(0, calib.reps - 1)">−</button><b class="num text-2xl" x-text="calib.reps"></b><button class="btn-ghost h-11 w-11" @click="calib.reps++">+</button></span>
                                </div>
                                <div><p class="font-semibold" x-text="t.ask_title"></p><p class="text-xs text-gray-400" x-text="t.ask_sub"></p></div>
                                <button class="btn-ghost min-h-[60px] w-full !justify-between [@media(max-height:700px)]:!min-h-[46px]" @click="calibAnswer('6_plus')"><span class="whitespace-nowrap font-display text-lg font-bold" x-text="t.ask_6_plus"></span><span class="text-xs font-normal text-gray-400" x-text="t.ask_6_plus_sub"></span></button>
                                <button class="btn-ghost min-h-[60px] w-full !justify-between [@media(max-height:700px)]:!min-h-[46px]" @click="calibAnswer('4_plus')"><span class="whitespace-nowrap font-display text-lg font-bold" x-text="t.ask_4_plus"></span><span class="text-xs font-normal text-gray-400" x-text="t.ask_4_plus_sub"></span></button>
                                <button class="btn-ghost min-h-[60px] w-full !justify-between [@media(max-height:700px)]:!min-h-[46px]" @click="calibAnswer('2_3')"><span class="whitespace-nowrap font-display text-lg font-bold" x-text="t.ask_2_3"></span><span class="text-xs font-normal text-gray-400" x-text="t.ask_2_3_sub"></span></button>
                                <button class="btn-ghost min-h-[60px] w-full !justify-between [@media(max-height:700px)]:!min-h-[46px]" @click="calibAnswer('0_1')"><span class="whitespace-nowrap font-display text-lg font-bold" x-text="t.ask_0_1"></span><span class="text-xs font-normal text-gray-400" x-text="t.ask_0_1_sub"></span></button>
                                <div class="flex gap-4 pt-1 text-sm text-gray-400">
                                    <button @click="calibAnswer('uncomfortable')" x-text="t.uncomfortable"></button>
                                    <button @click="calibAnswer('pain')" x-text="t.pain"></button>
                                </div>
                            </div>
                        </template>
                        <template x-if="calib && calib.phase === 'manual'">
                            <div class="card card-pad space-y-5">
                                <p class="font-semibold" x-text="t.cal_manual_title"></p>
                                <div class="flex items-center justify-between gap-3">
                                    <button class="btn-ghost h-14 w-14 text-2xl [@media(max-height:700px)]:!h-11 [@media(max-height:700px)]:!w-11" @pointerdown.prevent="hold(() => calibAdjust(-1))" @pointerup="release()" @pointerleave="release()" @pointercancel="release()" @click="$event.detail === 0 && calibAdjust(-1)">−</button>
                                    <p class="num text-5xl" x-text="fmt(calib.weight)"></p>
                                    <button class="btn-ghost h-14 w-14 text-2xl [@media(max-height:700px)]:!h-11 [@media(max-height:700px)]:!w-11" @pointerdown.prevent="hold(() => calibAdjust(1))" @pointerup="release()" @pointerleave="release()" @pointercancel="release()" @click="$event.detail === 0 && calibAdjust(1)">+</button>
                                </div>
                                <button class="btn-primary min-h-[56px] w-full" @click="calibManualSave()" x-text="t.cal_manual_save"></button>
                                <button class="min-h-[44px] w-full text-sm text-gray-400" @click="calib.phase = 'intro'; calib.manual = false" x-text="t.cal_instead"></button>
                            </div>
                        </template>
                        <template x-if="calib && calib.phase === 'result'">
                            <div class="card card-pad space-y-5 border-brand-400/40 text-center">
                                <p class="display text-5xl" x-text="t.cal_result.replace(':weight', fmt(calib.result))"></p>
                                <button class="btn-primary min-h-[56px] w-full" @click="calibContinue()" x-text="t.cal_go"></button>
                            </div>
                        </template>
                    </div>
                </template>
            </section>

            {{-- f. Cardio --}}
            <section x-show="screen === 'cardio'" x-cloak class="space-y-5" x-data="{ minutes: null }" x-effect="if (screen === 'cardio' && minutes === null) minutes = ex.cardio_minutes">
                <template x-if="ex">
                    <div class="space-y-5">
                        <p class="eyebrow" x-text="t.cardio_title"></p>
                        <h1 class="display text-5xl" x-text="ex.exercise.name"></h1>
                        <p class="text-gray-300" x-text="t.cardio_body"></p>
                        <div class="card card-pad flex items-center justify-between">
                            <button class="btn-ghost h-14 w-14 text-2xl [@media(max-height:700px)]:!h-11 [@media(max-height:700px)]:!w-11" @click="minutes = Math.max(1, minutes - 1)">−</button>
                            <div class="text-center"><p class="num text-5xl" x-text="minutes"></p><p class="text-xs text-gray-400" x-text="t.minutes"></p></div>
                            <button class="btn-ghost h-14 w-14 text-2xl [@media(max-height:700px)]:!h-11 [@media(max-height:700px)]:!w-11" @click="minutes++">+</button>
                        </div>
                        <button class="btn-primary min-h-[56px] w-full" @click="logCardio(minutes); minutes = null" x-text="t.done"></button>
                        <button class="min-h-[48px] w-full text-sm text-gray-400" @click="skipExercise()" x-text="t.skip_exercise"></button>
                    </div>
                </template>
            </section>

            {{-- Review --}}
            <section x-show="screen === 'review'" x-cloak class="space-y-5 pt-10 text-center">
                <h1 class="display text-5xl lg:text-6xl" x-text="t.review_title"></h1>
                <button class="btn-primary min-h-[56px] w-full" @click="requestFinish()" x-text="t.finish"></button>
            </section>

            {{-- g. Ringkasan --}}
            <section x-show="screen === 'summary'" x-cloak class="space-y-5">
                <template x-if="summary">
                    <div class="space-y-5">
                        <div class="relative overflow-hidden rounded-3xl border border-brand-400/20 bg-gradient-to-br from-gray-800 to-gray-950 p-6">
                            <div class="pointer-events-none absolute -right-8 -top-8 h-36 w-36 rounded-full bg-brand-400/20 blur-3xl"></div>
                            <h1 class="display-case text-4xl leading-snug lg:text-5xl" x-text="summary.title"></h1>
                            <p class="mt-3 flex gap-5 text-gray-300 num">
                                <span x-text="t.summary_sets.replace(':a', summary.completed_sets).replace(':b', summary.planned_sets)"></span>
                                <span x-show="summary.duration_minutes != null" x-text="t.summary_minutes.replace(':n', summary.duration_minutes)"></span>
                            </p>
                        </div>
                        <p x-show="summary.interim" class="card card-pad text-sm text-warn-200" x-text="t.summary_offline"></p>
                        <p x-show="!summary.interim && summary.counted === false" class="card card-pad text-sm text-gray-300" x-text="t.summary_not_counted"></p>
                        <template x-if="(summary.prs || []).length">
                            <div class="card card-pad"><p class="eyebrow" x-text="t.summary_pr"></p>
                                <ul class="mt-2 space-y-1"><template x-for="p in summary.prs" :key="p.name"><li><b x-text="p.name"></b> <span class="num text-brand-300" x-text="fmt(p.weight_kg) + ' kg'"></span></li></template></ul></div>
                        </template>
                        <template x-if="(summary.messages || []).length">
                            <div class="card card-pad"><p class="eyebrow" x-text="t.summary_changes"></p>
                                <ul class="mt-3 space-y-3"><template x-for="m in summary.messages" :key="m.text"><li class="flex gap-3 text-sm leading-relaxed"><span class="mt-0.5 text-brand-300" aria-hidden="true">●</span><span x-text="m.text"></span></li></template></ul></div>
                        </template>
                        <template x-if="(summary.comparisons || []).length">
                            <div class="card card-pad"><p class="eyebrow" x-text="t.summary_compare"></p>
                                <ul class="mt-3 divide-y divide-white/[.06]"><template x-for="c in summary.comparisons" :key="c.name"><li class="flex items-center justify-between gap-3 py-2 text-sm">
                                    <span class="truncate" x-text="c.name"></span>
                                    <span class="num shrink-0 text-right"><span x-show="c.weight_delta" :class="c.weight_delta > 0 ? 'text-brand-200' : 'text-gray-400'" x-text="(c.weight_delta > 0 ? '+' : '') + fmt(c.weight_delta) + ' kg · '"></span><span :class="c.reps_delta > 0 ? 'text-brand-200' : 'text-gray-400'" x-text="c.reps_delta > 0 ? t.reps_more.replace(':n', c.reps_delta) : (c.reps_delta < 0 ? t.reps_less.replace(':n', c.reps_delta) : t.reps_same)"></span></span>
                                </li></template></ul></div>
                        </template>
                        <template x-if="(summary.achievements || []).length">
                            <div class="card card-pad !border-brand-300/40"><p class="eyebrow" x-text="t.achievement_new"></p>
                                <ul class="mt-3 space-y-2"><template x-for="a in summary.achievements" :key="a.code"><li class="flex items-center gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-400 text-gray-950">★</span><span><b class="block" x-text="a.title"></b><span class="text-xs text-gray-400" x-text="a.desc"></span></span></li></template></ul></div>
                        </template>
                        <template x-if="summary.next">
                            <div class="card card-pad flex items-center justify-between gap-4"><div><p class="eyebrow" x-text="t.summary_next"></p><p class="display mt-1 text-3xl" x-text="summary.next.name"></p><p class="text-sm text-gray-400" x-text="summary.next.focus"></p></div><p class="text-right text-sm text-brand-200" x-text="summary.next.day"></p></div>
                        </template>
                        <p x-show="summary.doms_tip" class="text-sm text-gray-400" x-text="summary.doms_tip"></p>
                        <a :href="homeUrl" class="btn-primary min-h-[56px] w-full" x-text="t.summary_home"></a>
                    </div>
                </template>
            </section>
        </main>

        {{-- d. Timer istirahat (layar penuh) --}}
        <div x-show="rest && screen !== 'summary'" x-cloak x-transition.opacity class="fixed inset-0 z-40 flex flex-col items-center justify-center gap-6 bg-gray-950/95 px-8 text-center backdrop-blur-xl">
            <p class="eyebrow" x-text="restLeft === 0 ? t.rest_ready : t.rest_title"></p>
            <div class="relative grid h-64 w-64 place-items-center">
                <svg class="absolute inset-0 -rotate-90" viewBox="0 0 100 100"><circle cx="50" cy="50" r="46" fill="none" stroke="rgb(255 255 255 / .08)" stroke-width="5"/><circle cx="50" cy="50" r="46" fill="none" stroke="rgb(var(--brand-400))" stroke-width="5" stroke-linecap="round" stroke-dasharray="289" :stroke-dashoffset="289 * (1 - restProgress)" style="transition: stroke-dashoffset .25s linear"/></svg>
                <p class="num text-6xl" x-text="restLabel" aria-live="off"></p>
            </div>
            <p class="text-lg text-gray-300" x-text="rest?.label"></p>
            <button type="button" class="text-xs text-gray-500 hover:text-gray-300" @click="toggleSound()" x-text="(soundOn ? '🔔 ' + t.sound_on : '🔕 ' + t.sound_off)"></button>
            <div class="flex w-full max-w-xs gap-3">
                <button class="btn-ghost flex-1" @click="addRest(15)" x-text="t.rest_add"></button>
                <button class="btn-primary flex-1" @click="skipRest()" x-text="restLeft === 0 ? t.warmup_next : t.rest_skip"></button>
            </div>
        </div>

        {{-- Bottom sheets --}}
        <div x-show="sheet" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-black/65 backdrop-blur-sm sm:items-center" @click.self="['guide', 'swap', 'list', 'skip', 'note'].includes(sheet) && (sheet = null)">
            <div class="card max-h-[85vh] w-full max-w-lg overflow-y-auto rounded-b-none p-6 pb-[calc(1.5rem+env(safe-area-inset-bottom))] sm:rounded-2xl sm:pb-6" role="dialog" aria-modal="true">

                <div x-show="sheet === 'discomfort'" x-cloak class="space-y-3">
                    <p class="text-lg font-bold" x-text="t.discomfort_title"></p>
                    <button class="btn-ghost min-h-[56px] w-full" @click="chooseDiscomfort('uncomfortable')" x-text="t.uncomfortable"></button>
                    <button class="btn-ghost min-h-[56px] w-full" @click="chooseDiscomfort('pain')" x-text="t.pain"></button>
                    <button class="w-full min-h-[44px] text-sm text-gray-400" @click="sheet = null" x-text="t.back"></button>
                </div>

                <div x-show="sheet === 'safety'" x-cloak class="space-y-4">
                    <p class="display text-4xl" x-text="t.pain_title"></p>
                    <p class="leading-relaxed text-gray-300" x-text="t.pain_body"></p>
                    <p class="font-semibold" x-text="t.pain_avoid"></p>
                    <div class="grid grid-cols-2 gap-3">
                        <button class="btn-ghost" @click="avoidExercise(true)" x-text="t.yes_avoid"></button>
                        <button class="btn-primary" @click="avoidExercise(false)" x-text="t.no_avoid"></button>
                    </div>
                </div>

                <div x-show="sheet === 'swap'" x-cloak class="space-y-3">
                    <p class="text-lg font-bold" x-text="t.swap_title"></p>
                    <p x-show="!online" class="rounded-xl border border-warn-400/40 bg-warn-500/10 px-3 py-2 text-sm text-warn-200" x-text="t.swap_offline_note"></p>
                    <template x-for="a in (ex?.alternatives || [])" :key="a.id">
                        <button class="card flex w-full items-center gap-3 p-3 text-left disabled:opacity-40" :disabled="!online" @click="swapTo(a)">
                            <span class="h-12 w-12 overflow-hidden rounded-lg bg-gray-800"><img x-show="a.image" :src="a.image" alt="" class="h-full w-full object-cover"></span>
                            <span class="flex-1"><b class="block" x-text="a.name"></b><span class="text-xs text-gray-400" x-text="a.equipment"></span></span>
                        </button>
                    </template>
                    <button class="btn-ghost w-full" @click="sheet = null" x-text="t.swap_none"></button>
                </div>

                <div x-show="sheet === 'guide'" x-cloak class="space-y-4">
                    <p class="text-lg font-bold" x-text="t.guide_title + ' — ' + (ex?.exercise.name || '')"></p>
                    <template x-if="(ex?.exercise.images || []).length >= 2">
                        <div class="relative mx-auto max-w-sm overflow-hidden rounded-2xl bg-gray-800">
                            <img :src="ex.exercise.images[0]" alt="" class="photo aspect-[4/3] w-full object-cover">
                            <img :src="ex.exercise.images[1]" alt="" aria-hidden="true" class="kb-frame2 photo absolute inset-0 h-full w-full object-cover">
                        </div>
                    </template>
                    <div class="flex items-center gap-4 rounded-2xl bg-gray-800/60 p-3">
                        <x-muscle-map bind="ex?.exercise.muscles" class="w-44 shrink-0" />
                        <div class="space-y-2 text-sm">
                            <p class="font-semibold" x-text="t.muscles_title"></p>
                            <p class="flex items-center gap-2 text-gray-300"><span class="h-2.5 w-2.5 rounded-full bg-brand-400"></span><span x-text="t.muscles_primary"></span></p>
                            <p class="flex items-center gap-2 text-gray-300"><span class="h-2.5 w-2.5 rounded-full bg-brand-400/40"></span><span x-text="t.muscles_secondary"></span></p>
                        </div>
                    </div>
                    <template x-if="ex?.exercise.guide">
                        <div class="space-y-4 text-sm leading-relaxed">
                            <p x-text="ex.exercise.guide.purpose"></p>
                            <div><p class="eyebrow" x-text="t.guide_steps"></p><ol class="mt-2 list-decimal space-y-1 pl-5"><template x-for="s in ex.exercise.guide.steps" :key="s"><li x-text="s"></li></template></ol></div>
                            <div><p class="eyebrow" x-text="t.guide_feel"></p><p class="mt-1" x-text="ex.exercise.guide.feel"></p></div>
                            <div><p class="eyebrow" x-text="t.guide_mistakes"></p><ul class="mt-2 list-disc space-y-1 pl-5"><template x-for="s in ex.exercise.guide.mistakes" :key="s"><li x-text="s"></li></template></ul></div>
                        </div>
                    </template>
                    <p x-show="ex && !ex.exercise.guide" class="text-gray-300" x-text="t.guide_none"></p>
                    <button class="btn-ghost w-full" @click="sheet = null" x-text="t.close"></button>
                </div>

                <div x-show="sheet === 'list'" x-cloak class="space-y-3">
                    <p class="display text-3xl" x-text="t.list_title"></p>
                    <ol class="space-y-1.5">
                        <template x-for="(e, i) in exercises" :key="e.id">
                            <li><button type="button" @click="goTo(i)" :disabled="e.status !== 'pending'" class="flex w-full items-center gap-3 rounded-xl px-3 py-3 text-left transition enabled:hover:bg-white/[.05] disabled:opacity-50" :class="i === idx && 'bg-white/[.07]'">
                                <span class="num grid h-7 w-7 shrink-0 place-items-center rounded-full border text-xs" :class="e.status === 'done' ? 'border-brand-300 bg-brand-300 text-gray-950' : (i === idx ? 'border-brand-300 text-brand-200' : 'border-white/15')" x-text="e.status === 'done' ? '✓' : i + 1"></span>
                                <span class="flex-1 truncate" :class="(e.status === 'skipped' || e.status === 'swapped') && 'line-through'" x-text="e.exercise.name"></span>
                                <span class="shrink-0 text-xs text-gray-500" x-text="e.status === 'done' ? t.list_done : (e.status === 'skipped' ? t.list_skipped : (i === idx ? t.list_now : ''))"></span>
                            </button></li>
                        </template>
                    </ol>
                    <button class="btn-quiet w-full" @click="sheet = null" x-text="t.close"></button>
                </div>

                <div x-show="sheet === 'skip'" x-cloak class="space-y-3">
                    <p class="display text-3xl" x-text="t.skip_title"></p>
                    <button class="btn-ghost min-h-[60px] w-full !justify-between" @click="deferExercise()"><span class="font-semibold" x-text="t.skip_busy"></span><span class="text-xs font-normal text-gray-400" x-text="t.skip_busy_hint"></span></button>
                    <button class="btn-ghost min-h-[60px] w-full !justify-between" @click="skipExercise()"><span class="font-semibold" x-text="t.skip_tired"></span><span class="text-xs font-normal text-gray-400" x-text="t.skip_tired_hint"></span></button>
                    <button class="btn-ghost min-h-[60px] w-full !justify-between" x-show="ex?.alternatives?.length" @click="sheet = 'swap'"><span class="font-semibold" x-text="t.skip_discomfort"></span><span class="text-xs font-normal text-gray-400" x-text="t.skip_discomfort_hint"></span></button>
                    <button class="btn-quiet w-full" @click="sheet = null" x-text="t.end_back"></button>
                </div>

                <div x-show="sheet === 'note'" x-cloak class="space-y-3">
                    <p class="display text-3xl" x-text="t.note_title"></p>
                    <p class="text-sm text-gray-400" x-text="t.note_hint"></p>
                    <textarea x-model="noteDraft" maxlength="280" rows="3" class="field min-h-[96px] py-3"></textarea>
                    <div class="grid grid-cols-2 gap-3"><button class="btn-ghost" @click="sheet = null" x-text="t.close"></button><button class="btn-primary" @click="saveNote()" x-text="t.note_save"></button></div>
                </div>

                <div x-show="sheet === 'end'" x-cloak class="space-y-4">
                    <div>
                        <p class="display text-3xl" x-text="t.end_title"></p>
                        <p class="mt-1 text-sm text-gray-400" x-text="loggedSetCount ? t.end_logged.replace(':n', loggedSetCount) : t.end_none"></p>
                    </div>
                    <div>
                        <button class="w-full" :class="canCancel && !loggedSetCount ? 'btn-ghost' : 'btn-primary'" @click="endAndSave()" x-text="t.end_save"></button>
                        <p class="mt-1.5 text-xs text-gray-500" x-text="t.end_save_hint"></p>
                    </div>
                    <div x-show="canCancel">
                        <button class="w-full" :class="loggedSetCount ? 'btn-ghost' : 'btn-primary'" @click="sheet = 'cancel_confirm'" x-text="t.end_cancel"></button>
                        <p class="mt-1.5 text-xs text-gray-500" x-text="t.end_cancel_hint"></p>
                    </div>
                    <button class="btn-quiet w-full" @click="sheet = null" x-text="t.end_back"></button>
                </div>

                <div x-show="sheet === 'cancel_confirm'" x-cloak class="space-y-4">
                    <p class="display text-3xl" x-text="t.end_cancel_confirm_title"></p>
                    <p class="text-gray-300" x-text="t.end_cancel_confirm_body"></p>
                    <div class="grid grid-cols-2 gap-3">
                        <button class="btn-ghost" @click="sheet = 'end'" x-text="t.end_back"></button>
                        <button class="btn bg-warn-500/20 text-warn-200 border border-warn-400/50" @click="cancelSession()" x-text="t.end_cancel_yes"></button>
                    </div>
                </div>

                <div x-show="sheet === 'confirm_finish'" x-cloak class="space-y-4">
                    <p class="text-lg font-bold" x-text="t.finish_confirm.replace(':n', unlogged)"></p>
                    <div class="grid grid-cols-2 gap-3">
                        <button class="btn-ghost" @click="sheet = null" x-text="t.finish_no"></button>
                        <button class="btn-primary" @click="doFinish()" x-text="t.finish_yes"></button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Bar bawah: lanjut / selesai (dijangkau ibu jari) --}}
        <div x-show="screen === 'exercise' && allSetsDone && !rest" x-cloak class="glass fixed inset-x-0 bottom-0 z-30 border-t p-4 pb-[calc(1rem+env(safe-area-inset-bottom))] lg:left-[19rem] lg:px-10">
            <button class="btn-primary mx-auto min-h-[56px] w-full max-w-2xl" @click="nextExercise()" x-text="isLastExercise ? t.finish : t.next_exercise"></button>
        </div>
        </div>
    </div>
</x-app-layout>
