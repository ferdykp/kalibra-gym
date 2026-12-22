import { describe, expect, it } from 'vitest';
import { draftFor, exerciseFinished, needsCalibration, stepValue, unloggedSets } from './model.js';

const ex = (o = {}) => ({ measure_type: 'weight_reps', status: 'pending', sets: [], sets_planned: 3, target_reps: [10, 9, 8], rep_min: 8, target_weight_kg: 25, calibrated_weight_kg: null, needs_calibration: false, ...o });

describe('model', () => {
    it('isian set otomatis dari target', () => {
        expect(draftFor(ex())).toEqual({ set_no: 1, weight: 25, reps: 10 });
        const e = ex({ sets: [{ kind: 'working', set_no: 1, weight_kg: 27.5, reps: 10 }] });
        expect(draftFor(e)).toEqual({ set_no: 2, weight: 27.5, reps: 9 });
    });
    it('exercise selesai setelah semua set kerja', () => {
        expect(exerciseFinished(ex({ sets: [1, 2, 3].map((n) => ({ kind: 'working', set_no: n })) }))).toBe(true);
        expect(exerciseFinished(ex({ sets: [{ kind: 'warmup', set_no: 1 }] }))).toBe(false);
    });
    it('perlu kalibrasi hanya untuk weight_reps tanpa beban', () => {
        expect(needsCalibration(ex({ needs_calibration: true }))).toBe(true);
        expect(needsCalibration(ex({ needs_calibration: true, calibrated_weight_kg: 20 }))).toBe(false);
        expect(needsCalibration(ex({ measure_type: 'bodyweight_reps', needs_calibration: true }))).toBe(false);
    });
    it('hitung set belum tercatat', () => {
        expect(unloggedSets([ex(), ex({ status: 'done' }), ex({ measure_type: 'cardio' })])).toBe(3);
    });
    it('step beban tidak di bawah minimum', () => {
        expect(stepValue(5, -1, 5, 5)).toBe(5);
        expect(stepValue(25, 1, 2.5, 5)).toBe(27.5);
    });
});
