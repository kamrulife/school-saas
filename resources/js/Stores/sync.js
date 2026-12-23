import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { defineStore } from 'pinia';
import { offlineSync } from '../Services/offlineSync';
import { useNetworkStore } from './network';
import { useToastStore } from './toast';

/**
 * Reactive facade over the IndexedDB queue (Services/offlineSync.js).
 * Components talk to this store; it keeps `items` in sync across tabs.
 */
export const useSyncStore = defineStore('sync', () => {
    const toast = useToastStore();
    const network = useNetworkStore();

    const items = ref([]);
    const syncing = ref(false);
    const lastSyncedAt = ref(null);
    const userId = ref(null);

    const pending = computed(() => items.value.filter((i) => i.status === 'pending'));
    const failed = computed(() => items.value.filter((i) => i.status === 'failed'));
    const pendingCount = computed(() => pending.value.length);
    const failedCount = computed(() => failed.value.length);
    const queuedCreates = computed(() => items.value.filter((i) => i.type === 'entry.create'));
    const queuedUpdates = computed(() => new Map(items.value.filter((i) => i.type === 'entry.update').map((i) => [i.targetId, i])));

    let unsubscribe = null;
    let stopAuto = null;

    // Connectivity came back (browser event OR successful probe) → push the queue.
    watch(
        () => network.online,
        (isOnline) => {
            if (isOnline && userId.value != null && pendingCount.value > 0) setTimeout(() => sync(), 600);
        },
    );

    async function refresh() {
        try {
            items.value = userId.value == null ? [] : await offlineSync.list(userId.value);
        } catch {
            items.value = []; // IndexedDB unavailable (private mode, etc.)
        }
    }

    /** Bind to the signed-in user, start auto-sync, and flush anything left over from last session. */
    function init(id) {
        if (id == null) return;
        if (userId.value === id && unsubscribe) return;

        userId.value = id;
        refresh();

        unsubscribe?.();
        unsubscribe = offlineSync.subscribe(refresh);

        stopAuto?.();
        stopAuto = offlineSync.startAutoSync({ getUserId: () => userId.value, run: () => sync() });

        if (network.online) setTimeout(() => sync(), 1200);
    }

    function teardown() {
        unsubscribe?.();
        stopAuto?.();
        unsubscribe = stopAuto = null;
        userId.value = null;
        items.value = [];
    }

    async function sync({ manual = false } = {}) {
        if (syncing.value || userId.value == null) return null;

        if (!network.online) {
            if (manual) toast.info('You are offline. Queued changes will sync automatically once you reconnect.');
            return null;
        }

        syncing.value = true;
        try {
            const result = await offlineSync.flush({ userId: userId.value });
            await refresh();

            switch (result.status) {
                case 'ok': {
                    lastSyncedAt.value = new Date().toISOString();
                    if (result.applied > 0) {
                        toast.success(`Synced ${result.applied} offline ${result.applied === 1 ? 'change' : 'changes'}.`);
                    }
                    if (result.discarded > 0) {
                        toast.warning(
                            `${result.discarded} ${result.discarded === 1 ? 'change was' : 'changes were'} skipped because newer data exists on the server.`,
                        );
                    }
                    if (result.failed > 0) {
                        toast.error(`${result.failed} ${result.failed === 1 ? 'change needs' : 'changes need'} your attention.`);
                    }
                    if (result.applied > 0 || result.discarded > 0) {
                        router.reload({ preserveScroll: true });
                    }
                    break;
                }
                case 'offline':
                    // The browser said "online" but the request failed → let the network store probe & recover.
                    network.markUnreachable();
                    if (manual) toast.info('Cannot reach the server right now. We will retry automatically.');
                    break;
                case 'auth':
                    toast.warning(result.message);
                    break;
                case 'error':
                    if (manual) toast.error(result.message ?? 'Sync failed. We will retry shortly.');
                    break;
                case 'idle':
                    if (manual) toast.info('Everything is already up to date.');
                    break;
            }

            return result;
        } finally {
            syncing.value = false;
        }
    }

    /* ------------------------------ queue actions ------------------------------ */

    async function queueEntryCreate(payload) {
        await offlineSync.enqueue({
            type: 'entry.create',
            payload,
            label: `Create “${payload.title}”`,
            userId: userId.value,
        });
        toast.info('Saved offline. It will sync when you are back online.', { duration: 3500 });
    }

    async function queueEntryUpdate(entryId, payload) {
        await offlineSync.enqueue({
            type: 'entry.update',
            targetId: entryId,
            payload,
            label: `Update “${payload.title}”`,
            userId: userId.value,
        });
        toast.info('Change saved offline. It will sync when you are back online.', { duration: 3500 });
    }

    async function updateQueued(id, payload) {
        const record = items.value.find((i) => i.id === id);
        const verb = record?.type === 'entry.update' ? 'Update' : 'Create';
        await offlineSync.updateQueued(id, { payload, label: `${verb} “${payload.title}”` });
        toast.info('Queued change updated.', { duration: 2500 });
    }

    async function discard(id) {
        await offlineSync.remove(id);
    }

    async function retry(id) {
        await offlineSync.markPending(id);
        sync({ manual: true });
    }

    return {
        items,
        syncing,
        lastSyncedAt,
        pending,
        failed,
        pendingCount,
        failedCount,
        queuedCreates,
        queuedUpdates,
        init,
        teardown,
        sync,
        queueEntryCreate,
        queueEntryUpdate,
        updateQueued,
        discard,
        retry,
    };
});
