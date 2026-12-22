import { describe, expect, it } from 'vitest';
import { extend, formatMMSS, remainingSeconds } from './timer.js';

describe('timer', () => {
    it('sisa waktu dari timestamp, bukan hitungan memori', () => {
        const end = 100_000;
        expect(remainingSeconds(end, 40_000)).toBe(60);
        expect(remainingSeconds(end, 99_001)).toBe(1);
        expect(remainingSeconds(end, 130_000)).toBe(0); // layar terkunci lama
    });
    it('format dan tambah 15 detik', () => {
        expect(formatMMSS(90)).toBe('01:30');
        expect(remainingSeconds(extend(100_000, 15), 100_000)).toBe(15);
    });
});
