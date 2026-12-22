// Klien API (Sanctum stateful: cookie sesi + header CSRF dari meta tag).

export function createApi({ fetchFn = (...a) => fetch(...a), csrf = () => document.querySelector('meta[name="csrf-token"]')?.content } = {}) {
    async function call(method, url, body) {
        const res = await fetchFn(url, {
            method,
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() ?? '', 'X-Requested-With': 'XMLHttpRequest' },
            body: body ? JSON.stringify(body) : undefined,
        });
        if (!res.ok) {
            const err = new Error(`HTTP ${res.status}`);
            err.status = res.status;
            throw err;
        }
        return res.json();
    }

    return {
        getSession: (uuid) => call('GET', `/api/sessions/${uuid}`),
        sync: (uuid, ops) => call('POST', `/api/sessions/${uuid}/sync`, { ops }),
    };
}
