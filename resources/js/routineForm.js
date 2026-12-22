// CUS-01: penyusun rutinitas. Logika murni (cari, pindah) dipisah supaya bisa diuji Vitest.

const norm = (s) => (s ?? '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');

/** Cocokkan semua kata kueri ke nama/nama alternatif/alat; maksimal `limit` hasil. */
export function searchCatalog(catalog, query, limit = 30) {
    const words = norm(query).split(/\s+/).filter(Boolean);
    if (!words.length) return [];
    const out = [];
    for (const ex of catalog) {
        const hay = norm(`${ex.name} ${ex.alt} ${ex.eq}`);
        if (words.every((w) => hay.includes(w))) out.push(ex);
        if (out.length >= limit) break;
    }
    return out;
}

/** Pindahkan elemen i sejauh dir (−1/+1) tanpa keluar batas. Mengubah array di tempat. */
export function moveItem(list, i, dir) {
    const j = i + dir;
    if (j < 0 || j >= list.length) return list;
    [list[i], list[j]] = [list[j], list[i]];
    return list;
}

let seq = 0;

export function routineForm(rows, catalog, max, defaults) {
    const byId = new Map(catalog.map((e) => [e.id, e]));
    return {
        rows: rows.map((r) => ({ ...r, exercise_id: Number(r.exercise_id), key: ++seq })),
        q: '',
        max,
        nameOf(id) { return byId.get(Number(id))?.name ?? '?'; },
        results() { return searchCatalog(catalog, this.q); },
        add(id) {
            if (this.rows.length >= this.max) return;
            this.rows.push({ exercise_id: id, ...defaults, key: ++seq });
            this.q = '';
        },
        move(i, dir) { moveItem(this.rows, i, dir); },
    };
}
