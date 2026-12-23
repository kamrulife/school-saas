/**
 * Offline write queue backed by IndexedDB (native API – no dependencies).
 *
 *   enqueue()  → persist an operation locally while offline
 *   flush()    → push every pending operation to POST /sync/push in order
 *   startAutoSync() → flush automatically on `online`, tab focus and on a timer
 *
 * Design notes
 *  - Every operation carries a client-generated `uuid`. The server stores it
 *    (entries.client_uuid) so replaying the same operation twice is harmless.
 *  - Edits to the same record are coalesced into one queued operation.
 *  - A Web Lock + BroadcastChannel keep several open tabs from double-flushing
 *    and let every tab see queue changes instantly.
 *  - 4xx validation failures are kept as `failed` (user can fix / discard);
 *    network & 5xx errors stay `pending` and are retried later.
 */

const DB_NAME = 'nexus-offline';
const DB_VERSION = 1;
const STORE = 'queue';
const LOCK_NAME = 'nexus-offline-flush';
const CHANNEL_NAME = 'nexus-offline-sync';

const PUSH_URL = '/sync/push';
const PING_URL = '/sync/ping';
const BATCH_SIZE = 50;

/* ------------------------------------------------------------------ */
/* Tiny pub/sub (+ cross-tab broadcast)                                 */
/* ------------------------------------------------------------------ */

const listeners = new Set();
const channel = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel(CHANNEL_NAME) : null;

function notify() {
    listeners.forEach((fn) => {
        try {
            fn();
        } catch {
            /* a bad subscriber must never break the queue */
        }
    });
}

function emit() {
    notify();
    channel?.postMessage({ type: 'changed' });
}

channel?.addEventListener('message', notify);

export function subscribe(fn) {
    listeners.add(fn);
    return () => listeners.delete(fn);
}

/* ------------------------------------------------------------------ */
/* IndexedDB plumbing                                                   */
/* ------------------------------------------------------------------ */

let dbPromise = null;

function openDb() {
    if (typeof indexedDB === 'undefined') {
        return Promise.reject(new Error('IndexedDB is not available in this browser.'));
    }

    dbPromise ??= new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, DB_VERSION);

        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains(STORE)) {
                const store = db.createObjectStore(STORE, { keyPath: 'id', autoIncrement: true });
                store.createIndex('uuid', 'uuid', { unique: true });
                store.createIndex('userId', 'userId');
            }
        };
        request.onsuccess = () => {
            const db = request.result;
            db.onversionchange = () => {
                db.close();
                dbPromise = null;
            };
            resolve(db);
        };
        request.onerror = () => {
            dbPromise = null;
            reject(request.error);
        };
    });

    return dbPromise;
}

/** Run one transaction. `fn` receives the object store and may return an IDBRequest. */
async function run(mode, fn) {
    const db = await openDb();

    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE, mode);
        let result;
        const req = fn(tx.objectStore(STORE));
        if (req) {
            req.onsuccess = () => {
                result = req.result;
            };
        }
        tx.oncomplete = () => resolve(result);
        tx.onerror = () => reject(tx.error);
        tx.onabort = () => reject(tx.error);
    });
}

export function uuid() {
    if (typeof crypto !== 'undefined' && crypto.randomUUID) {
        return crypto.randomUUID();
    }
    // Fallback for non-secure contexts (e.g. http://192.168.x.x during LAN testing)
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 0x0f) | 0x40;
    bytes[8] = (bytes[8] & 0x3f) | 0x80;
    const hex = [...bytes].map((b) => b.toString(16).padStart(2, '0'));
    return `${hex.slice(0, 4).join('')}-${hex.slice(4, 6).join('')}-${hex.slice(6, 8).join('')}-${hex.slice(8, 10).join('')}-${hex.slice(10).join('')}`;
}

/* ------------------------------------------------------------------ */
/* Queue API                                                            */
/* ------------------------------------------------------------------ */

export async function list(userId = null) {
    const all = (await run('readonly', (s) => s.getAll())) ?? [];
    return all.filter((op) => userId == null || op.userId === userId).sort((a, b) => a.id - b.id);
}

async function get(id) {
    return run('readonly', (s) => s.get(id));
}

async function put(record) {
    await run('readwrite', (s) => s.put(record));
    emit();
}

/**
 * Queue an operation.
 * @param {{type: string, targetId?: number|null, payload: object, label: string, userId: number}} op
 * @returns {Promise<object>} the stored record
 */
export async function enqueue({ type, targetId = null, payload, label, userId }) {
    const now = new Date().toISOString();

    // Coalesce repeated edits of the same record into a single pending update.
    if (targetId != null) {
        const existing = (await list(userId)).find(
            (op) => op.type === type && op.targetId === targetId && op.status === 'pending',
        );
        if (existing) {
            const merged = { ...existing, payload, label, queuedAt: now, errors: null, message: null };
            await put(merged);
            return merged;
        }
    }

    const record = {
        uuid: uuid(),
        type,
        targetId,
        payload,
        label,
        userId,
        queuedAt: now,
        status: 'pending', // pending | failed
        attempts: 0,
        errors: null,
        message: null,
    };

    const id = await run('readwrite', (s) => s.add(record));
    emit();

    return { ...record, id };
}

/** Edit a still-queued operation (e.g. a record created offline and edited again offline). */
export async function updateQueued(id, { payload, label }) {
    const record = await get(id);
    if (!record) return null;

    const next = {
        ...record,
        payload,
        label: label ?? record.label,
        queuedAt: new Date().toISOString(),
        status: 'pending',
        errors: null,
        message: null,
    };
    await put(next);

    return next;
}

export async function remove(id) {
    await run('readwrite', (s) => s.delete(id));
    emit();
}

export async function markPending(id) {
    const record = await get(id);
    if (record) await put({ ...record, status: 'pending', errors: null, message: null });
}

export async function clear(userId = null) {
    const all = await list(userId);
    await Promise.all(all.map((op) => run('readwrite', (s) => s.delete(op.id))));
    emit();
}

export async function stats(userId = null) {
    const all = await list(userId);
    return {
        pending: all.filter((o) => o.status === 'pending').length,
        failed: all.filter((o) => o.status === 'failed').length,
    };
}

/* ------------------------------------------------------------------ */
/* Flush (push to the server)                                           */
/* ------------------------------------------------------------------ */

let flushing = null;

/**
 * Push pending operations to the server.
 * Resolves with { status: 'idle'|'ok'|'offline'|'auth'|'error'|'busy', applied, discarded, failed, remaining, message }.
 */
export function flush({ userId = null } = {}) {
    if (flushing) return flushing;

    flushing = (async () => {
        if (typeof navigator !== 'undefined' && navigator.onLine === false) {
            return summary('offline');
        }

        // Only one tab flushes at a time.
        if (typeof navigator !== 'undefined' && navigator.locks) {
            return navigator.locks.request(LOCK_NAME, { ifAvailable: true }, (lock) =>
                lock ? flushLocked(userId) : summary('busy'),
            );
        }

        return flushLocked(userId);
    })().finally(() => {
        flushing = null;
    });

    return flushing;
}

function summary(status, extra = {}) {
    return { status, applied: 0, discarded: 0, failed: 0, remaining: 0, message: null, ...extra };
}

async function flushLocked(userId) {
    const pending = (await list(userId)).filter((op) => op.status === 'pending');
    if (pending.length === 0) return summary('idle');

    const totals = { applied: 0, discarded: 0, failed: 0 };

    for (let i = 0; i < pending.length; i += BATCH_SIZE) {
        const batch = pending.slice(i, i + BATCH_SIZE);
        const response = await push(batch);

        if (response.kind === 'rejected') {
            // The whole batch was malformed – keep the operations for manual review.
            for (const op of batch) {
                await put({ ...op, status: 'failed', message: response.message });
                totals.failed++;
            }
            continue;
        }

        if (response.kind !== 'ok') {
            return summary(response.kind, { ...totals, remaining: await countPending(userId), message: response.message });
        }

        for (const result of response.results) {
            const op = batch.find((o) => o.uuid === result.uuid);
            if (!op) continue;

            switch (result.status) {
                case 'applied':
                case 'duplicate':
                    await remove(op.id);
                    totals.applied++;
                    break;
                case 'stale':
                case 'not_found':
                    await remove(op.id);
                    totals.discarded++;
                    break;
                case 'invalid':
                    await put({ ...op, status: 'failed', errors: result.errors ?? null, message: 'Rejected by the server.' });
                    totals.failed++;
                    break;
                default:
                    await put({ ...op, attempts: op.attempts + 1, message: result.message ?? 'Temporary server error.' });
            }
        }
    }

    return summary('ok', { ...totals, remaining: await countPending(userId) });
}

async function countPending(userId) {
    return (await list(userId)).filter((o) => o.status === 'pending').length;
}

function xsrfToken() {
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

async function refreshCsrf() {
    try {
        await fetch(PING_URL, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    } catch {
        /* handled by the retry */
    }
}

async function push(batch, retried = false) {
    let response;

    try {
        response = await fetch(PUSH_URL, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-XSRF-TOKEN': xsrfToken(),
            },
            body: JSON.stringify({
                operations: batch.map((op) => ({
                    uuid: op.uuid,
                    type: op.type,
                    target_id: op.targetId,
                    payload: op.payload,
                    queued_at: op.queuedAt,
                })),
            }),
        });
    } catch {
        return { kind: 'offline' }; // no connectivity (or SW offline) – retry later
    }

    if (response.status === 419 && !retried) {
        await refreshCsrf(); // CSRF cookie rotated; grab a fresh one and retry once
        return push(batch, true);
    }
    if (response.status === 401 || response.status === 419 || response.redirected) {
        return { kind: 'auth', message: 'Your session expired. Sign in again to sync.' };
    }
    if (response.status === 422) {
        return { kind: 'rejected', message: 'The server rejected this request.' };
    }
    if (response.status === 429) {
        return { kind: 'error', message: 'Too many sync attempts. Retrying shortly.' };
    }
    if (!response.ok) {
        return { kind: 'error', message: `Server error (${response.status}).` };
    }

    const json = await response.json().catch(() => null);
    if (!json || !Array.isArray(json.results)) {
        return { kind: 'error', message: 'Unexpected server response.' };
    }

    return { kind: 'ok', results: json.results };
}

/* ------------------------------------------------------------------ */
/* Auto-sync                                                            */
/* ------------------------------------------------------------------ */

/**
 * Flush automatically when connectivity returns, the tab becomes visible,
 * and on a slow timer (covers "online but server unreachable" cases).
 *
 * @param {{ getUserId: () => number|null, run: () => void, intervalMs?: number }} options
 * @returns {() => void} stop function
 */
export function startAutoSync({ getUserId, run: trigger, intervalMs = 30_000 }) {
    const attempt = async () => {
        const userId = getUserId();
        if (userId == null || !navigator.onLine) return;
        if ((await stats(userId)).pending === 0) return;
        trigger();
    };

    // Small delay: right after `online` the radio is often not routable yet.
    const onOnline = () => setTimeout(attempt, 800);
    const onVisible = () => document.visibilityState === 'visible' && attempt();

    window.addEventListener('online', onOnline);
    document.addEventListener('visibilitychange', onVisible);
    const timer = setInterval(attempt, intervalMs);

    return () => {
        window.removeEventListener('online', onOnline);
        document.removeEventListener('visibilitychange', onVisible);
        clearInterval(timer);
    };
}

export const offlineSync = {
    subscribe,
    list,
    enqueue,
    updateQueued,
    remove,
    markPending,
    clear,
    stats,
    flush,
    startAutoSync,
    uuid,
};

export default offlineSync;
