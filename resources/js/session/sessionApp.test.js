import { describe, expect, it, vi } from 'vitest';
import { memoryStore } from './persist.js';
import { createSessionApp } from './sessionApp.js';

const t = { deferred: 'dipindah', plates_side: 'Per sisi: :plates kg', plates_bar: 'batang', plates_rest: '(+:kg)', cancel_offline: 'offline', cancel_blocked: 'blocked', cancel_failed: 'gagal', cal_try: 'Percobaan :n', rest_next: 'Berikutnya: set :n — :weight kg × :reps', load_failed: 'x', swap_offline: 'offline', summary_interim_title: 'Sesi selesai' };

const snapshot = () => ({
    session: { uuid: 'u1', status: 'in_progress', type: 'A', phase: 1, started_at: new Date(0).toISOString() },
    summary: null,
    exercises: [
        { id: 1, position: 1, status: 'pending', exercise: { id: 10, name: 'Leg press' }, measure_type: 'weight_reps', step_kg: 10, min_kg: 20, start_kg: 20, sets_planned: 2, rep_min: 10, rep_max: 12, target_weight_kg: null, target_reps: [10, 10], rest_seconds: 90, warmup_sets: 0, needs_calibration: true, calibrated_weight_kg: null, sets: [], alternatives: [{ id: 99, name: 'Squat' }] },
        { id: 2, position: 2, status: 'pending', exercise: { id: 11, name: 'Plank' }, measure_type: 'time', step_kg: null, min_kg: null, sets_planned: 2, rep_min: 20, rep_max: 45, target_weight_kg: null, target_reps: [20, 20], rest_seconds: 60, warmup_sets: 0, needs_calibration: false, calibrated_weight_kg: null, sets: [], alternatives: [] },
    ],
});

async function make(over = {}) {
    let clock = 1_000_000;
    const sent = [];
    const api = { getSession: async () => snapshot(), sync: async (_u, ops) => { sent.push(...ops); return { results: ops.map((o) => ({ op_id: o.op_id, result: 'applied' })), session: { status: 'in_progress', evaluated: false }, summary: null }; }, ...over.api };
    const app = createSessionApp({ uuid: 'u1', t, noTimers: true }, { api, store: over.store ?? memoryStore(), now: () => clock, online: over.online ?? true, vibrate: () => {} });
    await app.init();
    return { app, sent, advance: (ms) => (clock += ms) };
}

describe('akhiri dan batalkan sesi', () => {
    it('batal diizinkan hanya sebelum ada data', async () => {
        const { app } = await make();
        expect(app.canCancel).toBe(true);
        app.finishWarmup();
        app.calibManual();
        app.calibManualSave();
        expect(app.canCancel).toBe(false); // sudah ada beban kalibrasi
    });

    it('batalkan sesi: kirim op, hapus data lokal, kembali ke Beranda', async () => {
        const store = memoryStore();
        const sent = [];
        const api = { getSession: async () => snapshot(), sync: async (_u, ops) => { sent.push(...ops); return { results: ops.map((o) => ({ op_id: o.op_id, result: 'applied' })), session: { status: 'cancelled', evaluated: false }, summary: null }; } };
        let went = null;
        const app = createSessionApp({ uuid: 'u1', homeUrl: '/beranda', t: { ...t, cancel_blocked: 'x', cancel_offline: 'x', cancel_failed: 'x' }, noTimers: true }, { api, store, now: () => 1_000_000, online: true, navigate: (u) => (went = u) });
        await app.init();
        await app.cancelSession();
        expect(sent.map((o) => o.type)).toEqual(['session_cancelled']);
        expect(went).toBe('/beranda');
        expect(await store.get('u1')).toBeNull();
    });

    it('batal ditolak offline dan saat sudah ada set', async () => {
        const { app } = await make();
        app.online = false;
        await app.cancelSession();
        expect(app.toast).toBe('offline');
        expect(app.pendingOps).toBe(0);
        app.online = true;
        app.ex.sets.push({ uuid: 'x', kind: 'working', set_no: 1, reps: 10 });
        await app.cancelSession();
        expect(app.canCancel).toBe(false);
    });

    it('sesi sudah hilang di server (404) dianggap batal selesai', async () => {
        const store = memoryStore();
        const api = { getSession: async () => snapshot(), sync: async () => { const e = new Error('HTTP 404'); e.status = 404; throw e; } };
        let went = null;
        const app = createSessionApp({ uuid: 'u1', homeUrl: '/beranda', t, noTimers: true }, { api, store, now: () => 1_000_000, online: true, navigate: (u) => (went = u) });
        await app.init();
        await app.cancelSession();
        expect(went).toBe('/beranda');
    });

    it('akhiri dan simpan: menutup sheet lalu menyelesaikan sesi (konfirmasi bila ada set belum dicatat)', async () => {
        const { app } = await make();
        app.finishWarmup();
        app.openEnd();
        expect(app.sheet).toBe('end');
        app.endAndSave();
        expect(app.sheet).toBe('confirm_finish');
    });
});

describe('edit set', () => {
    it('mengubah angka set yang sudah dicatat tanpa bertanya ulang', async () => {
        const { app, sent } = await make();
        app.finishWarmup();
        app.calibManual();
        app.calibManualSave();
        app.calibContinue();
        app.completeSet();
        app.answerReserve('2_3');
        app.skipRest();
        const set = app.sets[0];
        app.editSet(set);
        expect(app.editing).toBe(set.uuid);
        app.adjustReps(1);
        app.saveEdit();
        expect(app.sets[0].reps).toBe(set.reps + 1);
        expect(app.sets[0].reserve).toBe('2_3');
        expect(app.sheet).toBeNull();
        await app.flushNow();
        const ups = sent.filter((o) => o.type === 'set_upserted' && o.payload.set_uuid === set.uuid);
        expect(ups).toHaveLength(2);
    });
});

describe('sessionApp', () => {
    it('mulai dari pemanasan, lalu kalibrasi untuk exercise tanpa beban', async () => {
        const { app } = await make();
        expect(app.screen).toBe('warmup');
        app.finishWarmup();
        expect(app.screen).toBe('calibration');
    });

    it('alur kalibrasi: 4_plus naik, 2_3 selesai; op tersusun berurutan', async () => {
        const { app, sent } = await make();
        app.finishWarmup();
        app.startCalibration();
        expect(app.calib.weight).toBe(20);
        app.calibTried();
        app.calibAnswer('4_plus');
        expect(app.calib.weight).toBe(30);
        expect(app.rest.total).toBe(60);
        app.calibTried();
        app.calibAnswer('2_3'); // 30 - 10 = 20
        expect(app.screen).toBe('calibration'); // hasil tetap tampil sebelum lanjut
        expect(app.calib.phase).toBe('result');
        expect(app.calib.result).toBe(20);
        app.calibContinue();
        expect(app.screen).toBe('exercise');
        expect(app.draft).toEqual({ set_no: 1, weight: 20, reps: 10 });
        await app.flushNow();
        expect(sent.map((o) => o.type)).toEqual(['set_upserted', 'set_upserted', 'calibration_completed']);
        expect(sent.at(-1).payload).toMatchObject({ working_weight_kg: 20, skipped: false });
    });

    it('catat set → wajib jawab → timer istirahat dari timestamp', async () => {
        const { app, advance } = await make();
        app.finishWarmup();
        app.calibManual();
        app.calib.weight = 30;
        app.calibManualSave();
        app.calibContinue();
        app.completeSet();
        expect(app.sheet).toBeNull();
        expect(app.pending).not.toBeNull(); // pertanyaan tampil di kartu set, bukan sheet
        app.answerReserve('2_3');
        expect(app.sets).toHaveLength(1);
        expect(app.rest.total).toBe(90);
        app.tick = advance(30_000);
        expect(app.restLeft).toBe(60);
        app.tick = advance(100_000); // layar terkunci lama
        expect(app.restLeft).toBe(0);
        app.addRest(15);
        app.tick = advance(0);
        expect(app.restLeft).toBeGreaterThan(0);
    });

    it('nyeri: set tercatat, exercise dilewati, pesan keselamatan, lalu pilih hindari', async () => {
        const { app, sent } = await make();
        app.finishWarmup();
        app.calibManual();
        app.calibManualSave();
        app.calibContinue();
        app.completeSet();
        app.chooseDiscomfort('pain');
        expect(app.sheet).toBe('safety');
        expect(app.ex.status).toBe('skipped');
        app.avoidExercise(true);
        expect(app.ex.exercise.name).toBe('Plank');
        await app.flushNow();
        expect(sent.map((o) => o.type)).toEqual(expect.arrayContaining(['exercise_skipped', 'preference_set']));
    });

    it('selesai: konfirmasi kalau ada set belum dicatat, antrean terkirim, ringkasan sementara saat offline', async () => {
        const { app } = await make();
        app.online = false;
        app.finishWarmup();
        app.requestFinish();
        expect(app.sheet).toBe('confirm_finish');
        await app.doFinish();
        expect(app.screen).toBe('summary');
        expect(app.summary.interim).toBe(true);
        expect(app.pendingOps).toBe(1); // belum terkirim karena offline
    });

    it('pulih setelah reload: antrean dan posisi tersimpan', async () => {
        const store = memoryStore();
        const a = await make({ store });
        a.app.finishWarmup();
        a.app.calibManual();
        a.app.calibManualSave();
        a.app.calibContinue();
        a.app.completeSet();
        a.app.answerReserve('4_plus');
        await a.app.save();

        const b = await make({ store, online: false, api: { getSession: async () => { throw new Error('x'); } } });
        expect(b.app.sets).toHaveLength(1);
        expect(b.app.pendingOps).toBeGreaterThan(0);
        expect(b.app.warmupDone).toBe(true);
    });
});

describe('tur sesi pertama', () => {
    it('tampil di sesi pertama sebelum pemanasan dan bisa dilewati', async () => {
        const store = memoryStore();
        const snap = snapshot();
        snap.session.sequence_no = 1;
        const app = createSessionApp({ uuid: 'u1', t: { ...t, tour: [['a', 'b'], ['c', 'd'], ['e', 'f']] }, noTimers: true }, { api: { getSession: async () => snap, sync: async () => ({ results: [] }) }, store, now: () => 1, online: true });
        await app.init();
        expect(app.screen).toBe('tour');
        app.nextTour();
        app.nextTour();
        app.nextTour(); // langkah terakhir → selesai
        expect(app.screen).toBe('warmup');
    });

    it('tidak tampil di sesi berikutnya', async () => {
        const snap = snapshot();
        snap.session.sequence_no = 4;
        const app = createSessionApp({ uuid: 'u1', t, noTimers: true }, { api: { getSession: async () => snap, sync: async () => ({ results: [] }) }, store: memoryStore(), now: () => 1, online: true });
        await app.init();
        expect(app.screen).toBe('warmup');
    });
});

describe('gym nyata', () => {
    async function ready() {
        const r = await make();
        r.app.finishWarmup();
        r.app.calibManual();
        r.app.calibManualSave();
        r.app.calibContinue();
        return r;
    }

    it('kerjakan nanti: exercise pindah ke akhir urutan', async () => {
        const { app } = await ready();
        const first = app.ex.exercise.name;
        app.deferExercise();
        expect(app.ex.exercise.name).not.toBe(first);
        expect(app.exercises.at(-1).exercise.name).toBe(first);
    });

    it('lompat lewat daftar hanya ke exercise yang belum selesai', async () => {
        const { app } = await ready();
        app.goTo(1);
        expect(app.idx).toBe(1);
        app.exercises[0].status = 'done';
        app.goTo(0);
        expect(app.idx).toBe(1);
    });

    it('catatan tersimpan lokal dan dikirim sebagai op note_set', async () => {
        const { app, sent } = await ready();
        app.openNote();
        app.noteDraft = 'Kursi posisi 4';
        app.saveNote();
        expect(app.ex.note).toBe('Kursi posisi 4');
        await app.flushNow();
        expect(sent.at(-1)).toMatchObject({ type: 'note_set', payload: { note: 'Kursi posisi 4' } });
    });

    it('tombol tahan menambah berulang lalu berhenti', async () => {
        const { app } = await ready();
        vi.useFakeTimers();
        const start = app.draft.reps;
        app.hold(() => app.adjustReps(1));
        vi.advanceTimersByTime(400 + 90 * 3);
        app.release();
        vi.advanceTimersByTime(1000);
        expect(app.draft.reps).toBe(start + 4);
        vi.useRealTimers();
    });

    it('piringan barbell tampil hanya untuk barbell', async () => {
        const { app } = await ready();
        expect(app.plateText).toBe('');
        app.ex.load_type = 'barbell';
        app.draft.weight = 42.5;
        expect(app.plateText).toContain('10');
    });
});
