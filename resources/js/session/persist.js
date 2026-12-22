// Penyimpanan lokal Sesi Aktif: snapshot + antrean op. IndexedDB di browser, memori untuk fallback/test.

const STORE = 'sessions';

export function memoryStore() {
    const m = new Map();
    return {
        get: async (uuid) => structuredClone(m.get(uuid) ?? null),
        put: async (rec) => void m.set(rec.uuid, structuredClone(rec)),
        delete: async (uuid) => void m.delete(uuid),
    };
}

export function idbStore(name = 'gympemula', idb = globalThis.indexedDB) {
    let dbp = null;
    const open = () =>
        (dbp ??= new Promise((resolve, reject) => {
            const req = idb.open(name, 1);
            req.onupgradeneeded = () => req.result.createObjectStore(STORE, { keyPath: 'uuid' });
            req.onsuccess = () => resolve(req.result);
            req.onerror = () => reject(req.error);
        }));
    const run = async (mode, fn) => {
        const db = await open();
        return new Promise((resolve, reject) => {
            const tx = db.transaction(STORE, mode);
            const req = fn(tx.objectStore(STORE));
            tx.oncomplete = () => resolve(req?.result ?? null);
            tx.onerror = () => reject(tx.error);
            tx.onabort = () => reject(tx.error);
        });
    };
    return {
        get: (uuid) => run('readonly', (s) => s.get(uuid)),
        put: (rec) => run('readwrite', (s) => s.put(JSON.parse(JSON.stringify(rec)))),
        delete: (uuid) => run('readwrite', (s) => s.delete(uuid)),
    };
}

export function defaultStore() {
    try {
        return globalThis.indexedDB ? idbStore() : memoryStore();
    } catch {
        return memoryStore();
    }
}
