import { describe, expect, it } from 'vitest';
import { backoffDelay, flush } from './sync.js';
import { OpQueue } from './queue.js';

const okApi = (log) => ({ sync: async (_u, ops) => { log.push(ops.length); return { results: ops.map((o) => ({ op_id: o.op_id, result: 'applied' })) }; } });

describe('flush', () => {
    it('mengirim per batch lalu mengosongkan antrean', async () => {
        const q = new OpQueue();
        for (let i = 0; i < 5; i++) q.enqueue('set_upserted', { i });
        const log = [];
        await flush(q, okApi(log), 'u', { batchSize: 2 });
        expect(log).toEqual([2, 2, 1]);
        expect(q.size).toBe(0);
    });

    it('gagal jaringan: antrean tetap utuh untuk dicoba lagi', async () => {
        const q = new OpQueue();
        q.enqueue('a');
        await expect(flush(q, { sync: async () => { throw new Error('offline'); } }, 'u')).rejects.toThrow('offline');
        expect(q.size).toBe(1);
    });

    it('backoff naik lalu mendatar', () => {
        expect(backoffDelay(0)).toBe(2000);
        expect(backoffDelay(99)).toBe(60000);
    });
});
