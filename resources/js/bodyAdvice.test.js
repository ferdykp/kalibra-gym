import { describe, expect, it } from 'vitest';
import { bmiOf, bodyAdvice } from './bodyAdvice.js';

describe('bodyAdvice', () => {
    it('menghitung BMI satu desimal', () => {
        expect(bmiOf(170, 65)).toBe(22.5);
        expect(bmiOf('180', '90')).toBe(27.8);
    });
    it('menolak data tidak masuk akal atau kosong', () => {
        for (const [h, w] of [[null, 60], [170, ''], [50, 60], [170, 10], [300, 60], [170, 400], ['abc', 'x']]) expect(bodyAdvice(h, w)).toBeNull();
    });
    it('kategori Asia-Pasifik dan tujuan yang disorot', () => {
        expect(bodyAdvice(170, 50)).toMatchObject({ category: 'under', goals: ['muscle', 'strength'] }); // 17.3
        expect(bodyAdvice(170, 65)).toMatchObject({ category: 'normal', goals: [] }); // 22.5
        expect(bodyAdvice(170, 67)).toMatchObject({ category: 'above' }); // 23.2 (batas 23)
        expect(bodyAdvice(170, 85)).toMatchObject({ category: 'above', goals: ['fat_loss', 'recomposition'] }); // 29.4
        expect(bodyAdvice(170, 101)).toMatchObject({ category: 'above' }); // 34.9, tepat di bawah batas 35
    });
    it('BMI sangat tinggi menyarankan konsultasi dokter', () => {
        expect(bodyAdvice(160, 95)).toMatchObject({ category: 'very_high' }); // 37.1
        expect(bodyAdvice(170, 102)).toMatchObject({ category: 'very_high', goals: ['fat_loss', 'general'] }); // 35.3
    });
    it('batas tepat 18.5 dan 23 masuk kategori atasnya', () => {
        expect(bmiOf(200, 74)).toBe(18.5);
        expect(bodyAdvice(200, 74).category).toBe('normal');
        expect(bmiOf(200, 92)).toBe(23);
        expect(bodyAdvice(200, 92).category).toBe('above');
    });
});
