import 'fake-indexeddb/auto';
import { describe, expect, it } from 'vitest';
import { idbStore, memoryStore } from './persist.js';
import { OpQueue } from './queue.js';

describe.each([['memori', memoryStore], ['IndexedDB', () => idbStore('t-' + Math.random())]])('persist %s', (_n, make) => {
    it('simpan, pulihkan (reload), dan hapus', async () => {
        const s = make();
        const q = new OpQueue();
        q.enqueue('set_upserted', { set_no: 1 });
        await s.put({ uuid: 'abc', snapshot: { exercises: [1, 2] }, ops: q.toJSON(), restEndsAt: 123 });

        const back = await s.get('abc'); // simulasi setelah reload: instance baru membaca data yang sama
        expect(back.snapshot.exercises).toEqual([1, 2]);
        expect(new OpQueue(back.ops).size).toBe(1);
        expect(back.restEndsAt).toBe(123);

        await s.delete('abc');
        expect(await s.get('abc')).toBeNull();
    });
});
