import { describe, expect, it } from 'vitest';
import { OpQueue } from './queue.js';

describe('OpQueue', () => {
    it('menjaga urutan, batch, dan ack', () => {
        const q = new OpQueue();
        const a = q.enqueue('set_upserted', { n: 1 });
        const b = q.enqueue('set_upserted', { n: 2 });
        q.enqueue('session_finished');
        expect(q.size).toBe(3);
        expect(q.batch(2).map((o) => o.op_id)).toEqual([a.op_id, b.op_id]);
        q.ack([a.op_id]);
        expect(q.size).toBe(2);
        expect(q.batch()[0].op_id).toBe(b.op_id);
    });

    it('op_id unik dan berformat uuid', () => {
        const q = new OpQueue();
        const ids = new Set(Array.from({ length: 50 }, () => q.enqueue('x').op_id));
        expect(ids.size).toBe(50);
        expect([...ids][0]).toMatch(/^[0-9a-f-]{36}$/);
    });

    it('bisa dipulihkan dari data tersimpan', () => {
        const q = new OpQueue();
        q.enqueue('a');
        const restored = new OpQueue(JSON.parse(JSON.stringify(q)));
        expect(restored.size).toBe(1);
    });
});
