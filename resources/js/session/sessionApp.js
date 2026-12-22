import { decide, roundDown } from './calibration.js';
import { createApi } from './api.js';
import { workingWeight, draftFor, exerciseFinished, firstOpenIndex, isCardio, isOpen, isWeighted, needsCalibration, nextSetNo, stepValue, unloggedSets, warmupWeight, workingSets } from './model.js';
import { defaultStore } from './persist.js';
import { platesPerSide } from './plates.js';
import { OpQueue, uuid } from './queue.js';
import { backoffDelay, flush } from './sync.js';
import { formatMMSS, remainingSeconds } from './timer.js';

/**
 * Logika Sesi Aktif tanpa ketergantungan Alpine (supaya bisa diuji). Alpine hanya membungkusnya.
 * Aksi ditulis ke penyimpanan lokal lebih dulu, lalu masuk antrean op (06 §5.1).
 */
export function createSessionApp(cfg, deps = {}) {
    const api = deps.api ?? createApi();
    const store = deps.store ?? defaultStore();
    const now = deps.now ?? (() => Date.now());

    return {
        t: cfg.t,
        uuid: cfg.uuid,
        homeUrl: cfg.homeUrl,
        loading: true,
        error: null,
        cancelled: false,
        snap: null,
        idx: 0,
        warmupDone: false,
        draft: { set_no: 1, weight: null, reps: 0 },
        noteDraft: '',
        soundOn: true,
        _hold: null,
        _title: null,
        tourStep: 0, // tur sesi pertama (0 = tidak tampil)
        editing: null, // uuid set yang sedang diedit
        pending: null, // set yang menunggu jawaban "masih bisa berapa lagi"
        sheet: null, // reserve | discomfort | safety | swap | guide | confirm_finish | menu
        rest: null, // { endsAt, total, label }
        restFired: false,
        calib: null,
        summary: null,
        toast: null,
        tick: now(),
        online: deps.online ?? (typeof navigator === 'undefined' ? true : navigator.onLine),
        pendingOps: 0,
        syncing: false,
        failures: 0,
        _queue: new OpQueue(),
        _syncTimer: null,

        // ---------- inisialisasi ----------
        async init() {
            try {
                const local = await store.get(this.uuid);
                if (local) {
                    this.snap = local.snapshot;
                    this._queue = new OpQueue(local.ops);
                    this.idx = local.idx ?? 0;
                    this.warmupDone = !!local.warmupDone;
                    this.rest = local.rest ?? null;
                    this.calib = local.calib ?? null;
                    this.summary = local.summary ?? null;
                }
                if (this.online && (!local || this._queue.size === 0)) {
                    try {
                        const fresh = await api.getSession(this.uuid);
                        this.snap = fresh;
                        if (!local) this.idx = firstOpenIndex(fresh.exercises);
                        this.summary = fresh.summary ?? this.summary;
                    } catch (e) {
                        if (!local) throw e;
                    }
                }
                if (!this.snap) throw new Error('offline');
                try { this.soundOn = globalThis.localStorage?.getItem('kalibra:sound') !== '0'; } catch { /* abaikan */ }
                this.pendingOps = this._queue.size;
                if (this.snap.session.sequence_no === 1 && !this.exercises.some((e) => e.sets.length) && !this.flag('kalibra:tour')) this.tourStep = 1;
                this.precacheImages();
                this.prepareDraft();
                if (!cfg.noTimers) this.startRuntime();
                this.loading = false;
                await this.save();
                if (this._queue.size > 0) this.flushNow();
            } catch (e) {
                console.error('session init', e);
                this.error = this.t.load_failed;
                this.loading = false;
            }
        },

        /** US-24: gambar exercise sesi disimpan ke cache SW supaya tampil saat offline. */
        async precacheImages() {
            if (typeof caches === 'undefined') return;
            const urls = new Set(this.exercises.flatMap((e) => [...e.exercise.images, ...e.alternatives.map((a) => a.image)]).filter(Boolean));
            try {
                const cache = await caches.open('exercise-images');
                await Promise.all([...urls].map(async (u) => (await cache.match(u)) || cache.add(u).catch(() => {})));
            } catch {
                /* cache tidak tersedia: abaikan */
            }
        },

        startRuntime() {
            setInterval(() => this.onTick(), 250);
            window.addEventListener('online', () => ((this.online = true), this.flushNow()));
            window.addEventListener('offline', () => (this.online = false));
            document.addEventListener('visibilitychange', () => document.visibilityState === 'visible' && this.requestWakeLock());
            this.requestWakeLock();
        },

        async requestWakeLock() {
            try {
                this._lock = await navigator.wakeLock?.request('screen');
            } catch {
                /* tidak didukung / ditolak: abaikan */
            }
        },

        onTick() {
            this.tick = now();
            if (this.rest && this.restLeft === 0 && !this.restFired) {
                this.restFired = true;
                (deps.vibrate ?? ((p) => navigator.vibrate?.(p)))([200, 100, 200]);
                this.beep();
            }
            if (typeof document !== 'undefined') {
                this._title ??= document.title;
                document.title = this.rest && this.restLeft > 0 ? `⏱ ${this.restLabel} · Kalibra` : this._title;
            }
        },

        async save() {
            if (this.cancelled) return;
            await store.put({
                uuid: this.uuid, snapshot: JSON.parse(JSON.stringify(this.snap)), ops: this._queue.toJSON(), idx: this.idx,
                warmupDone: this.warmupDone, rest: this.rest, calib: this.calib, summary: this.summary, updatedAt: now(),
            });
        },

        // ---------- turunan ----------
        get exercises() { return this.snap?.exercises ?? []; },
        get ex() { return this.exercises[this.idx] ?? null; },
        get total() { return this.exercises.length; },
        get finished() { return this.snap?.session.status !== 'in_progress'; },
        get screen() {
            if (this.loading) return 'loading';
            if (this.finished) return 'summary';
            if (this.tourStep > 0) return 'tour';
            if (!this.warmupDone && !this.exercises.some((e) => e.sets.length)) return 'warmup';
            if (this.idx >= this.total) return 'review';
            if (isCardio(this.ex)) return 'cardio';
            if (needsCalibration(this.ex) || this.calib) return 'calibration';
            return 'exercise';
        },
        get restLeft() { return this.rest ? remainingSeconds(this.rest.endsAt, this.tick) : 0; },
        get restLabel() { return formatMMSS(this.restLeft); },
        get restProgress() { return this.rest ? 1 - this.restLeft / this.rest.total : 0; },
        get elapsed() {
            if (!this.snap) return '';
            const start = new Date(this.snap.session.started_at).getTime();
            return formatMMSS(Math.max(0, (this.tick - start) / 1000));
        },
        get sets() { return this.ex ? workingSets(this.ex) : []; },
        get allSetsDone() { return this.ex ? exerciseFinished(this.ex) : false; },
        get isLastExercise() { return this.exercises.slice(this.idx + 1).every((e) => !isOpen(e)); },
        get isWeighted() { return !!this.ex && isWeighted(this.ex); },
        get plateText() {
            if (this.ex?.load_type !== 'barbell' || !this.draft.weight) return '';
            const r = platesPerSide(this.draft.weight);
            if (!r) return this.t.plates_bar;
            return this.t.plates_side.replace(':plates', r.plates.map((p) => this.fmt(p)).join(' + ')) + (r.remainder ? ' ' + this.t.plates_rest.replace(':kg', this.fmt(r.remainder)) : '');
        },
        get warmupDoneForEx() { return !!this.ex?.sets.some((s) => s.kind === 'warmup'); },
        get unitLabel() { return this.ex?.load_type === 'dumbbell' ? this.t.kg_per_hand : this.t.kg; },
        get unlogged() { return unloggedSets(this.exercises); },
        get loggedSetCount() { return this.exercises.reduce((n, e) => n + e.sets.length, 0); },
        /** Batal hanya boleh kalau belum ada data sama sekali (sama dengan aturan CancelSession di server). */
        get canCancel() { return this.exercises.every((e) => e.sets.length === 0 && e.status === 'pending' && e.calibrated_weight_kg == null); },
        get warmupHint() {
            return this.ex ? warmupWeight(this.ex, (w) => roundDown(w, this.ex.step_kg ?? 1, this.ex.min_kg ?? 0)) : null;
        },
        fmt(n) { return n == null ? '' : String(Math.round(n * 100) / 100).replace('.', ','); },
        targetText(ex) { return `${ex.sets_planned} × ${ex.rep_min}–${ex.rep_max}`; },

        prepareDraft() {
            if (this.ex && !isCardio(this.ex) && !needsCalibration(this.ex)) this.draft = draftFor(this.ex);
        },

        // ---------- antrean & sinkron ----------
        enqueue(type, payload) {
            const op = this._queue.enqueue(type, payload);
            this.pendingOps = this._queue.size;
            this.scheduleSync();
            return op;
        },

        scheduleSync(delay = 2000) {
            clearTimeout(this._syncTimer);
            this._syncTimer = setTimeout(() => this.flushNow(), delay);
        },

        async flushNow() {
            if (this.syncing || !this.online || this._queue.size === 0) return null;
            this.syncing = true;
            try {
                const last = await flush(this._queue, api, this.uuid);
                this.failures = 0;
                if (last?.session?.evaluated) {
                    this.summary = last.summary;
                    this.snap.session.status = last.session.status;
                }
                return last;
            } catch (e) {
                if (e.status === 404) this._gone = true; // sesi sudah dihapus di server (dibatalkan)
                this.failures++;
                if (e.status === 401 || e.status === 403) this.error = this.t.load_failed;
                else this.scheduleSync(backoffDelay(this.failures));
                return null;
            } finally {
                this.syncing = false;
                this.pendingOps = this._queue.size;
                await this.save();
            }
        },

        // ---------- daftar & urutan ----------
        openList() { this.sheet = 'list'; },
        goTo(i) {
            if (!isOpen(this.exercises[i])) return;
            this.idx = i;
            this.rest = null;
            this.editing = null;
            this.sheet = null;
            this.prepareDraft();
            this.save();
        },
        /** "Kerjakan nanti": alat sedang dipakai → pindahkan exercise ke akhir urutan (hanya di HP, server tidak peduli urutan). */
        deferExercise() {
            const ex = this.ex;
            if (!ex) return;
            this.exercises.splice(this.idx, 1);
            this.exercises.push(ex);
            const next = this.exercises.findIndex((e, i) => i >= this.idx && isOpen(e));
            this.idx = next === -1 ? this.total : next;
            this.sheet = null;
            this.rest = null;
            this.prepareDraft();
            this.notify(this.t.deferred);
            this.save();
        },
        openSkip() { this.sheet = 'skip'; },

        // ---------- catatan ----------
        openNote() { this.noteDraft = this.ex?.note ?? ''; this.sheet = 'note'; },
        saveNote() {
            const note = this.noteDraft.trim().slice(0, 280);
            this.ex.note = note || null;
            this.enqueue('note_set', { exercise_id: this.ex.exercise.id, note });
            this.sheet = null;
            this.save();
        },

        // ---------- set pemanasan ----------
        logWarmup() {
            const ex = this.ex;
            const row = { uuid: uuid(), set_no: 1, kind: 'warmup', weight_kg: this.warmupHint, reps: 8, reserve: null, technique_flag: false, discomfort: 'none' };
            this.upsertLocalSet(ex, row);
            this.enqueue('set_upserted', { set_uuid: row.uuid, session_exercise_id: ex.id, ...this.opSet(row) });
            this.save();
        },

        // ---------- tombol tahan (ulang cepat) ----------
        hold(fn) {
            fn();
            this.release();
            this._hold = setTimeout(() => (this._hold = setInterval(fn, 90)), 400);
        },
        release() { clearTimeout(this._hold); clearInterval(this._hold); this._hold = null; },

        // ---------- bunyi & judul tab saat istirahat ----------
        toggleSound() { this.soundOn = !this.soundOn; try { globalThis.localStorage?.setItem('kalibra:sound', this.soundOn ? '1' : '0'); } catch { /* abaikan */ } },
        beep() {
            if (!this.soundOn || typeof window === 'undefined') return;
            try {
                const ctx = (this._audio ??= new (window.AudioContext || window.webkitAudioContext)());
                [0, 0.25].forEach((delay) => {
                    const o = ctx.createOscillator();
                    const g = ctx.createGain();
                    o.frequency.value = 880;
                    g.gain.setValueAtTime(0.18, ctx.currentTime + delay);
                    g.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + delay + 0.2);
                    o.connect(g).connect(ctx.destination);
                    o.start(ctx.currentTime + delay);
                    o.stop(ctx.currentTime + delay + 0.2);
                });
            } catch { /* audio tidak tersedia */ }
        },

        // ---------- tur sesi pertama ----------
        flag(key) { try { return globalThis.localStorage?.getItem(key) === '1'; } catch { return false; } },
        nextTour() { if (this.tourStep >= (this.t.tour?.length ?? 3)) return this.endTour(); this.tourStep++; },
        endTour() { this.tourStep = 0; try { globalThis.localStorage?.setItem('kalibra:tour', '1'); } catch { /* abaikan */ } },

        // ---------- pemanasan ----------
        finishWarmup() { this.warmupDone = true; this.save(); },

        // ---------- catat set ----------
        adjustWeight(dir) { this.draft.weight = stepValue(this.draft.weight ?? 0, dir, this.ex.step_kg ?? 1, this.ex.min_kg ?? 0); },
        adjustReps(dir) { this.draft.reps = Math.max(0, this.draft.reps + dir); },

        completeSet(existing = null) {
            this.pending = {
                uuid: existing?.uuid ?? uuid(), set_no: existing?.set_no ?? this.draft.set_no, kind: 'working',
                weight_kg: this.isWeighted ? this.draft.weight : null, reps: this.draft.reps,
                reserve: existing?.reserve ?? null, technique_flag: false, discomfort: 'none',
            };
            this.sheet = null; // jawaban ditanyakan langsung di kartu set, bukan sheet yang menutupi layar
        },

        /** Edit set yang sudah dicatat: angka dimuat ke kartu set, lalu "Simpan perubahan" (jawaban lama dipertahankan). */
        editSet(set) {
            this.editing = set.uuid;
            this.draft = { set_no: set.set_no, weight: set.weight_kg, reps: set.reps };
        },
        saveEdit() {
            const old = this.ex.sets.find((x) => x.uuid === this.editing);
            if (!old) return this.cancelEdit();
            const s = { ...old, weight_kg: this.isWeighted ? this.draft.weight : null, reps: this.draft.reps };
            this.upsertLocalSet(this.ex, s);
            this.enqueue('set_upserted', { set_uuid: s.uuid, session_exercise_id: this.ex.id, ...this.opSet(s) });
            this.editing = null;
            this.prepareDraft();
            this.save();
        },
        cancelEdit() { this.editing = null; this.prepareDraft(); },

        cancelPending() { this.pending = null; this.sheet = null; },
        /** Set yang masih akan datang (setelah set aktif), untuk pil abu-abu ala daftar set. */
        get upcoming() {
            const ex = this.ex;
            if (!ex || isCardio(ex)) return [];
            const out = [];
            for (let n = this.draft.set_no + 1; n <= ex.sets_planned; n++) out.push({ set_no: n, reps: ex.target_reps[n - 1] ?? ex.rep_min, weight: workingWeight(ex) });
            return out;
        },
        toggleTechnique() { this.pending.technique_flag = !this.pending.technique_flag; },

        answerReserve(reserve) {
            this.pending.reserve = reserve;
            this.commitPending();
        },

        chooseDiscomfort(kind) {
            this.pending.discomfort = kind;
            this.commitPending();
        },

        commitPending() {
            const s = this.pending;
            this.pending = null;
            this.upsertLocalSet(this.ex, s);
            this.enqueue('set_upserted', { set_uuid: s.uuid, session_exercise_id: this.ex.id, ...this.opSet(s) });
            this.sheet = null;

            if (s.discomfort === 'pain') return this.onPain();
            if (s.discomfort === 'uncomfortable') {
                this.sheet = this.ex.alternatives.length ? 'swap' : null;
            }
            if (s.discomfort === 'none' || !this.sheet) {
                if (!exerciseFinished(this.ex)) this.startRest(this.ex.rest_seconds);
            }
            this.prepareDraft();
            this.save();
        },

        opSet(s) {
            return { set_no: s.set_no, kind: s.kind, weight_kg: s.weight_kg, reps: s.reps, reserve: s.reserve, technique_flag: s.technique_flag, discomfort: s.discomfort };
        },

        upsertLocalSet(ex, s) {
            const row = { ...this.opSet(s), uuid: s.uuid };
            const i = ex.sets.findIndex((x) => x.uuid === s.uuid);
            i === -1 ? ex.sets.push(row) : (ex.sets[i] = row);
        },

        // ---------- nyeri / tidak nyaman ----------
        onPain() { // ADJ-05: sisa set dilewati, pesan keselamatan, tawarkan hindari
            this.enqueue('exercise_skipped', { session_exercise_id: this.ex.id, reason: 'pain' });
            this.ex.status = 'skipped';
            this.ex.skip_reason = 'pain';
            this.rest = null;
            this.sheet = 'safety';
            this.save();
        },

        avoidExercise(avoid) {
            if (avoid) this.enqueue('preference_set', { exercise_id: this.ex.exercise.id, status: 'avoid' });
            this.sheet = null;
            this.nextExercise();
        },

        async swapTo(alt) {
            if (!this.online) return this.notify(this.t.swap_offline);
            const reason = this.sets.some((s) => s.discomfort === 'uncomfortable') ? 'uncomfortable' : 'user';
            const op = this.enqueue('exercise_swapped', { session_exercise_id: this.ex.id, new_exercise_id: alt.id, reason });
            const last = await this.flushNow();
            if (!last?.results.some((r) => r.op_id === op.op_id && r.result === 'applied')) return this.notify(this.t.swap_offline);
            this.snap = await api.getSession(this.uuid);
            const i = this.snap.exercises.findIndex((e) => isOpen(e) && e.position === this.ex?.position);
            this.idx = i === -1 ? firstOpenIndex(this.snap.exercises) : i;
            this.sheet = null;
            this.rest = null;
            this.prepareDraft();
            this.save();
        },

        // ---------- istirahat ----------
        startRest(seconds) {
            if (!seconds) return;
            this.rest = { endsAt: now() + seconds * 1000, total: seconds, label: this.nextSetLabel() };
            this.restFired = false;
        },
        nextSetLabel() {
            const ex = this.ex;
            if (this.calib) return `${this.t.cal_try.replace(':n', this.calib.attempt)} — ${this.fmt(this.calib.weight)} kg`;
            if (!ex || exerciseFinished(ex)) return '';
            const d = draftFor(ex);
            return this.t.rest_next.replace(':n', d.set_no).replace(':weight', this.fmt(d.weight)).replace(':reps', d.reps);
        },
        addRest(sec = 15) {
            if (!this.rest) return;
            this.rest.endsAt = Math.max(this.rest.endsAt, now()) + sec * 1000;
            this.rest.total += sec;
            this.restFired = false;
            this.save();
        },
        skipRest() { this.rest = null; this.save(); },

        // ---------- navigasi exercise ----------
        nextExercise() {
            if (this.ex && this.ex.status === 'pending') this.ex.status = 'done';
            this.rest = null;
            const next = this.exercises.findIndex((e, i) => i > this.idx && isOpen(e));
            this.idx = next === -1 ? this.total : next;
            this.prepareDraft();
            this.save();
        },

        skipExercise() {
            this.enqueue('exercise_skipped', { session_exercise_id: this.ex.id, reason: 'user' });
            this.ex.status = 'skipped';
            this.ex.skip_reason = 'user';
            this.sheet = null;
            this.nextExercise();
        },

        // ---------- kalibrasi ----------
        startCalibration() {
            const ex = this.ex;
            // Level berpengalaman biasanya sudah tahu bebannya: langsung isian manual (kalibrasi tetap bisa dipilih).
            const manual = !!this.snap?.session?.experienced;
            this.calib = { attempt: 1, weight: ex.start_kg ?? ex.min_kg ?? 5, reps: 10, phase: manual ? 'manual' : 'intro', result: null, manual };
            this.save();
        },
        calibAdjust(dir) { this.calib.weight = stepValue(this.calib.weight, dir, this.ex.step_kg ?? 1, this.ex.min_kg ?? 0); },
        calibTried() { this.calib.phase = 'answer'; this.calib.reps = 10; },
        calibAnswer(answer) {
            const ex = this.ex;
            const c = this.calib;
            const flagged = answer === 'pain' || answer === 'uncomfortable';
            const decision = decide({ attemptNo: c.attempt, weight: c.weight, step: ex.step_kg ?? 1, min: ex.min_kg ?? 0, answer, completedReps: c.reps });
            const row = { uuid: uuid(), set_no: c.attempt, kind: 'calibration', weight_kg: c.weight, reps: c.reps, reserve: flagged ? null : answer, technique_flag: false, discomfort: flagged ? answer : 'none' };
            this.upsertLocalSet(ex, row);
            this.enqueue('set_upserted', { set_uuid: row.uuid, session_exercise_id: ex.id, ...this.opSet(row) });

            if (decision.stopped) { // CAL-05: hentikan, ADJ-04 / ADJ-05
                this.calib = null;
                if (answer === 'pain') return this.onPain();
                this.sheet = ex.alternatives.length ? 'swap' : null;
                return this.save();
            }
            if (decision.done) {
                c.phase = 'result';
                c.result = decision.workingWeight;
                this.applyCalibration(decision.workingWeight, false);
            } else {
                c.attempt++;
                c.weight = decision.nextWeight;
                c.phase = 'intro';
                this.startRest(60); // CAL-06
            }
            this.save();
        },
        calibManual() { this.calib = { ...(this.calib ?? { attempt: 1, reps: 10 }), phase: 'manual', manual: true, weight: this.calib?.weight ?? this.ex.start_kg ?? this.ex.min_kg ?? 5 }; },
        calibManualSave() { this.calib.result = this.calib.weight; this.applyCalibration(this.calib.weight, true); this.calib.phase = 'result'; this.save(); },
        applyCalibration(weight, skipped) {
            const ex = this.ex;
            this.enqueue('calibration_completed', { session_exercise_id: ex.id, working_weight_kg: weight, skipped });
            ex.calibrated_weight_kg = weight;
            ex.target_weight_kg = weight;
            ex.needs_calibration = false;
            ex.target_reps = Array(ex.sets_planned).fill(ex.rep_min); // CAL-08
        },
        calibContinue() { this.calib = null; this.rest = null; this.prepareDraft(); this.save(); },

        // ---------- cardio ----------
        logCardio(minutes) {
            this.enqueue('cardio_logged', { exercise_id: this.ex.exercise.id, minutes: Number(minutes) });
            this.ex.cardio_minutes = Number(minutes);
            this.nextExercise();
        },

        // ---------- akhiri / batalkan ----------
        openEnd() { this.sheet = 'end'; },
        /** "Akhiri dan simpan": menutup sesi dengan data yang sudah ada. */
        endAndSave() { this.sheet = null; this.requestFinish(); },
        /** "Batalkan sesi": menghapus sesi tanpa jejak. Butuh koneksi karena server yang menghapus. */
        async cancelSession() {
            if (!this.canCancel) return this.notify(this.t.cancel_blocked);
            if (!this.online) return this.notify(this.t.cancel_offline);
            this.sheet = null;
            const op = this.enqueue('session_cancelled', {});
            const last = await this.flushNow();
            const done = this._gone || last?.results?.some((r) => r.op_id === op.op_id && r.result === 'applied');
            if (!done) {
                this._queue.ack([op.op_id]); // gagal: jangan biarkan op batal tertinggal di antrean
                this.pendingOps = this._queue.size;
                await this.save();
                return this.notify(this.t.cancel_failed);
            }
            await store.delete(this.uuid);
            this.cancelled = true;
            clearTimeout(this._syncTimer);
            (deps.navigate ?? ((u) => window.location.assign(u)))(this.homeUrl);
        },

        // ---------- selesai ----------
        requestFinish() { this.unlogged > 0 ? (this.sheet = 'confirm_finish') : this.doFinish(); },
        async doFinish() {
            this.sheet = null;
            this.enqueue('session_finished', { finished_at: new Date(now()).toISOString() });
            this.snap.session.status = 'finished';
            this.summary = this.interimSummary();
            await this.save();
            this.flushNow();
        },
        interimSummary() {
            const done = this.exercises.reduce((n, e) => n + workingSets(e).length, 0);
            const planned = this.exercises.filter((e) => !isCardio(e)).reduce((n, e) => n + e.sets_planned, 0);
            return { interim: true, completed_sets: done, planned_sets: planned, messages: [], prs: [], title: this.t.summary_interim_title };
        },

        notify(msg) { this.toast = msg; setTimeout(() => (this.toast = null), 3500); },
    };
}

export function registerSessionApp(Alpine) {
    Alpine.data('sessionApp', (cfg) => createSessionApp(cfg));
}
