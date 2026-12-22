// Antrean op sinkron (06 §5.2). Murni: tanpa DOM/jaringan, supaya mudah diuji.

export function uuid() {
    if (globalThis.crypto?.randomUUID) return globalThis.crypto.randomUUID();
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;
        return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
    });
}

export function makeOp(type, payload = {}, at = new Date()) {
    return { op_id: uuid(), type, at: at.toISOString(), payload };
}

export class OpQueue {
    /** @param {Array} initial op yang belum terkirim */
    constructor(initial = []) {
        this.ops = [...initial];
    }

    enqueue(type, payload, at) {
        const op = makeOp(type, payload, at);
        this.ops.push(op);
        return op;
    }

    get size() {
        return this.ops.length;
    }

    batch(max = 50) {
        return this.ops.slice(0, max);
    }

    /** Buang op yang sudah diproses server (applied atau skipped). */
    ack(opIds) {
        const done = new Set(opIds);
        this.ops = this.ops.filter((o) => !done.has(o.op_id));
    }

    toJSON() {
        return this.ops;
    }
}
