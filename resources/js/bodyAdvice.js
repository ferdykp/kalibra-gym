// BMI untuk saran onboarding (informasi saja, tidak mengubah aturan latihan; docs/03 §2, docs/02 ADJ-12).
// Ambang mengikuti kategori WHO Asia-Pasifik. Tidak disimpan sebagai riwayat.

export function bmiOf(heightCm, weightKg) {
    const h = Number(heightCm);
    const w = Number(weightKg);
    if (!(h >= 100 && h <= 250 && w >= 25 && w <= 300)) return null;
    return Math.round((w / (h / 100) ** 2) * 10) / 10;
}

/** @returns {{bmi:number, category:'under'|'normal'|'above'|'very_high', goals:string[]}|null} */
export function bodyAdvice(heightCm, weightKg) {
    const bmi = bmiOf(heightCm, weightKg);
    if (bmi === null) return null;
    if (bmi < 18.5) return { bmi, category: 'under', goals: ['muscle', 'strength'] };
    if (bmi < 23) return { bmi, category: 'normal', goals: [] };
    if (bmi < 35) return { bmi, category: 'above', goals: ['fat_loss', 'recomposition'] };
    return { bmi, category: 'very_high', goals: ['fat_loss', 'general'] };
}
