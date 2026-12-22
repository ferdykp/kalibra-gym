import { describe, expect, it } from 'vitest';
import { platesPerSide } from './plates.js';

describe('platesPerSide', () => {
    it('menghitung piringan per sisi', () => {
        expect(platesPerSide(20)).toBeNull();
        expect(platesPerSide(25)).toEqual({ plates: [2.5], remainder: 0 });
        expect(platesPerSide(42.5)).toEqual({ plates: [10, 1.25], remainder: 0 });
        expect(platesPerSide(60)).toEqual({ plates: [20], remainder: 0 });
        expect(platesPerSide(77.5)).toEqual({ plates: [20, 5, 2.5, 1.25], remainder: 0 });
    });
    it('menandai sisa yang tidak bisa dipasang', () => {
        expect(platesPerSide(21).remainder).toBe(0.5);
    });
});
