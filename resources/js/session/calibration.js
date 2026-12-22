// Cermin dari App\Domain\Training\Rules\CalibrationEngine + WeightRounder (CAL-03..10).
// Keduanya wajib lulus tests/fixtures/calibration_cases.json.

export const DEFAULTS = { maxAttempts: 4, attemptReps: 10 };

const r2 = (n) => Math.round(n * 100) / 100;

/** CAL-10: bulatkan ke bawah ke kelipatan step dari minimum, minimal sebesar minimum. */
export function roundDown(kg, step, min) {
    if (step <= 0 || kg <= min) return min;
    return r2(min + Math.floor((kg - min) / step + 1e-9) * step);
}

/**
 * @param {{attemptNo:number, weight:number, step:number, min:number, answer:string, completedReps:number}} i
 * answer: '6_plus' | '4_plus' | '2_3' | '0_1' | 'pain' | 'uncomfortable'
 */
export function decide(i, cfg = DEFAULTS) {
    const { attemptNo, weight, step, min, answer, completedReps } = i;
    if (answer === 'pain' || answer === 'uncomfortable') {
        return { done: true, nextWeight: null, workingWeight: null, stopped: true, reason: answer };
    }
    const finish = (w, reason) => ({ done: true, nextWeight: null, workingWeight: roundDown(w, step, min), stopped: false, reason });
    if (completedReps < cfg.attemptReps) return finish(weight - 2 * step, 'incomplete');

    switch (answer) {
        case '2_3': return finish(weight - step, 'found');
        case '0_1': return finish(weight - 2 * step, 'found_heavy');
        case '4_plus':
        case '6_plus':
            if (attemptNo >= cfg.maxAttempts) return { done: true, nextWeight: null, workingWeight: weight, stopped: false, reason: 'max_attempts' };
            return { done: false, nextWeight: r2(weight + (answer === '6_plus' ? 2 : 1) * step), workingWeight: null, stopped: false, reason: 'increase' };
        default:
            throw new Error('Jawaban kalibrasi tidak valid');
    }
}
