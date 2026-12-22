import { describe, expect, it } from 'vitest';
import { moveItem, routineForm, searchCatalog } from './routineForm.js';

const catalog = [
    { id: 1, name: 'Bench press', alt: 'Barbell Bench Press', eq: 'Barbell' },
    { id: 2, name: 'Leg press', alt: '', eq: 'Machine' },
    { id: 3, name: 'Dumbbell Bench Press', alt: '', eq: 'Dumbbell' },
];

describe('searchCatalog', () => {
    it('semua kata harus cocok, tanpa peduli huruf besar', () => {
        expect(searchCatalog(catalog, 'BENCH dumb').map((e) => e.id)).toEqual([3]);
        expect(searchCatalog(catalog, 'press').map((e) => e.id)).toEqual([1, 2, 3]);
        expect(searchCatalog(catalog, 'machine').map((e) => e.id)).toEqual([2]);
    });
    it('kueri kosong → kosong, dan dibatasi limit', () => {
        expect(searchCatalog(catalog, '  ')).toEqual([]);
        expect(searchCatalog(catalog, 'press', 2)).toHaveLength(2);
    });
});

describe('moveItem', () => {
    it('menukar dengan tetangga dan tidak keluar batas', () => {
        expect(moveItem([1, 2, 3], 0, 1)).toEqual([2, 1, 3]);
        expect(moveItem([1, 2, 3], 0, -1)).toEqual([1, 2, 3]);
        expect(moveItem([1, 2, 3], 2, 1)).toEqual([1, 2, 3]);
    });
});

describe('routineForm', () => {
    it('menambah dengan nilai default sampai batas maksimum', () => {
        const f = routineForm([], catalog, 2, { sets: 3, reps: 10, rest_seconds: 90 });
        f.q = 'leg';
        f.add(2);
        f.add(1);
        f.add(3);
        expect(f.rows.map((r) => r.exercise_id)).toEqual([2, 1]);
        expect(f.rows[0]).toMatchObject({ sets: 3, reps: 10, rest_seconds: 90 });
        expect(f.q).toBe('');
        expect(f.nameOf(2)).toBe('Leg press');
    });
});
