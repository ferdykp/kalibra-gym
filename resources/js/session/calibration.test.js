import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import { decide, roundDown } from './calibration.js';

const vectors = JSON.parse(readFileSync(new URL('../../../tests/fixtures/calibration_cases.json', import.meta.url), 'utf8'));

describe('calibration.js lulus vector bersama PHP', () => {
    it.each(vectors.calibration.map((c) => [c.name, c]))('%s', (_n, c) => {
        const i = c.input;
        const r = decide({ attemptNo: i.attempt_no, weight: i.weight_kg, step: i.step_kg, min: i.min_kg, answer: i.answer, completedReps: i.completed_reps });
        expect(r.done).toBe(c.expected.done);
        expect(r.reason).toBe(c.expected.reason);
        if ('next_weight' in c.expected) expect(r.nextWeight).toBe(c.expected.next_weight);
        if ('working_weight' in c.expected) expect(r.workingWeight).toBe(c.expected.working_weight);
        if ('stopped' in c.expected) expect(r.stopped).toBe(c.expected.stopped);
    });

    it.each(vectors.rounding.map((c) => [JSON.stringify(c.input), c]))('rounding %s', (_n, c) => {
        expect(roundDown(c.input.weight_kg, c.input.step_kg, c.input.min_kg)).toBe(c.expected);
    });
});
