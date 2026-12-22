// Fungsi murni atas snapshot sesi (bentuk JSON dari SessionSnapshot).

export const workingSets = (ex) => ex.sets.filter((s) => s.kind === 'working').sort((a, b) => a.set_no - b.set_no);
export const nextSetNo = (ex) => workingSets(ex).length + 1;
export const exerciseFinished = (ex) => workingSets(ex).length >= ex.sets_planned;
export const isCardio = (ex) => ex.measure_type === 'cardio';
export const isWeighted = (ex) => ex.measure_type === 'weight_reps';
export const isOpen = (ex) => ex.status === 'pending';

export function workingWeight(ex) {
    return ex.calibrated_weight_kg ?? ex.target_weight_kg ?? null;
}

export function needsCalibration(ex) {
    return ex.measure_type === 'weight_reps' && ex.needs_calibration && ex.calibrated_weight_kg == null;
}

/** Nilai awal isian set: beban kerja + target repetisi set itu; set sebelumnya jadi acuan beban kalau pengguna mengubahnya. */
export function draftFor(ex) {
    const n = nextSetNo(ex);
    const prev = workingSets(ex).at(-1);
    return {
        set_no: n,
        weight: isWeighted(ex) ? (prev?.weight_kg ?? workingWeight(ex)) : null,
        reps: ex.target_reps[Math.min(n, ex.target_reps.length) - 1] ?? ex.rep_min,
    };
}

export function stepValue(value, dir, step, min = 0) {
    const next = Math.round((value + dir * step) * 100) / 100;
    return Math.max(min, next);
}

/** Jumlah set kerja terencana yang belum dicatat di exercise yang masih terbuka (US-23). */
export function unloggedSets(exercises) {
    return exercises.filter((e) => isOpen(e) && !isCardio(e) && !needsCalibration(e)).reduce((n, e) => n + Math.max(0, e.sets_planned - workingSets(e).length), 0);
}

export function firstOpenIndex(exercises) {
    const i = exercises.findIndex(isOpen);
    return i === -1 ? exercises.length : i;
}

export function warmupWeight(ex, rounder) {
    const w = workingWeight(ex);
    return ex.warmup_sets > 0 && w ? rounder(w * 0.5) : null;
}
