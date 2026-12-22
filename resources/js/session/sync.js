// Kirim antrean ke server. Op yang dijawab server (applied/skipped) dibuang dari antrean.

export const BACKOFF_MS = [2000, 5000, 15000, 30000, 60000];

export async function flush(queue, api, uuid, { batchSize = 50 } = {}) {
    let last = null;
    while (queue.size > 0) {
        const batch = queue.batch(batchSize);
        last = await api.sync(uuid, batch); // lempar error → antrean utuh
        queue.ack(last.results.map((r) => r.op_id));
        if (last.results.length === 0) break;
    }
    return last;
}

export function backoffDelay(attempt) {
    return BACKOFF_MS[Math.min(attempt, BACKOFF_MS.length - 1)];
}
