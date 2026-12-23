/**
 * Queues Inertia write visits while offline and replays them when the device is back online.
 * Works alongside entry offlineSync — this covers general admin form posts (students, fees, etc.).
 */

const DB_NAME = 'nexus-mutations';
const DB_VERSION = 1;
const STORE = 'queue';

const listeners = new Set();

function emit() {
    listeners.forEach((fn) => {
        try {
            fn();
        } catch {
            /* ignore */
        }
    });
}

export function subscribeMutations(fn) {
    listeners.add(fn);
    return () => listeners.delete(fn);
}

function openDb() {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open(DB_NAME, DB_VERSION);
        req.onupgradeneeded = () => {
            const db = req.result;
            if (!db.objectStoreNames.contains(STORE)) {
                db.createObjectStore(STORE, { keyPath: 'id', autoIncrement: true });
            }
        };
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}

async function all() {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE, 'readonly');
        const req = tx.objectStore(STORE).getAll();
        req.onsuccess = () => resolve(req.result || []);
        req.onerror = () => reject(req.error);
    });
}

async function put(row) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE, 'readwrite');
        const req = tx.objectStore(STORE).add(row);
        req.onsuccess = () => {
            emit();
            resolve(req.result);
        };
        req.onerror = () => reject(req.error);
    });
}

async function remove(id) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE, 'readwrite');
        const req = tx.objectStore(STORE).delete(id);
        req.onsuccess = () => {
            emit();
            resolve();
        };
        req.onerror = () => reject(req.error);
    });
}

export async function pendingMutationCount() {
    return (await all()).length;
}

/** @returns {Promise<boolean>} true when the visit was queued (caller should cancel the live request) */
export async function enqueueMutation(visit) {
    const method = String(visit.method || 'get').toLowerCase();
    if (!['post', 'put', 'patch', 'delete'].includes(method)) return false;

    const url = String(visit.url || '');
    if (!url || url.includes('/logout') || url.includes('/mobile/login') || url.includes('/sync/')) {
        return false;
    }

    await put({
        uuid: crypto.randomUUID(),
        method,
        url,
        data: visit.data ?? {},
        headers: visit.headers ?? {},
        queuedAt: new Date().toISOString(),
    });

    return true;
}

let flushing = false;

export async function flushMutations(router) {
    if (flushing || !navigator.onLine) return { flushed: 0 };
    flushing = true;
    let flushed = 0;

    try {
        const rows = await all();
        for (const row of rows) {
            try {
                await new Promise((resolve, reject) => {
                    router.visit(row.url, {
                        method: row.method,
                        data: row.data,
                        headers: row.headers,
                        preserveState: true,
                        preserveScroll: true,
                        onSuccess: () => resolve(),
                        onError: () => resolve(), // drop validation failures after one try
                        onCancel: () => reject(new Error('cancelled')),
                        onFinish: () => {},
                    });
                });
                await remove(row.id);
                flushed += 1;
            } catch {
                break; // network still flaky — retry later
            }
        }
    } finally {
        flushing = false;
        emit();
    }

    return { flushed };
}

export function startMutationAutoSync(router) {
    const run = () => flushMutations(router);
    window.addEventListener('online', run);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') run();
    });
    const timer = setInterval(run, 20000);
    run();

    return () => {
        window.removeEventListener('online', run);
        clearInterval(timer);
    };
}
