// Kalkulator piringan barbell: berapa piringan per sisi untuk total beban tertentu.
export const DEFAULT_PLATES = [20, 15, 10, 5, 2.5, 1.25];

/** @returns {{plates:number[], remainder:number}|null} null kalau beban ≤ batang */
export function platesPerSide(totalKg, barKg = 20, plates = DEFAULT_PLATES) {
    let side = Math.round(((totalKg - barKg) / 2) * 100) / 100;
    if (!(side > 0)) return null;
    const out = [];
    for (const p of plates) {
        while (side >= p - 1e-9) {
            out.push(p);
            side = Math.round((side - p) * 100) / 100;
        }
    }
    return { plates: out, remainder: side };
}
