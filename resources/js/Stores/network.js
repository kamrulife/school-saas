import { computed, ref, watch } from 'vue';
import { defineStore } from 'pinia';
import { useToastStore } from './toast';

const PROBE_URL = '/sync/ping';
const PROBE_EVERY_MS = 8000;

/**
 * "Online" means two things:
 *   1. the browser reports a connection (`navigator.onLine`), AND
 *   2. our server is actually reachable.
 *
 * `navigator.onLine` alone lies on captive portals, dead Wi-Fi and when the API is down,
 * so a failed request flips `reachable` to false and a light probe flips it back.
 */
export const useNetworkStore = defineStore('network', () => {
    const browserOnline = ref(typeof navigator === 'undefined' ? true : navigator.onLine);
    const reachable = ref(true);
    const online = computed(() => browserOnline.value && reachable.value);

    let probeTimer = null;
    let bound = false;

    async function probe() {
        if (!browserOnline.value) return false;

        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 6000);
        try {
            // Any HTTP answer (even 401/302) proves the server is reachable; only a network error means "down".
            await fetch(PROBE_URL, { cache: 'no-store', credentials: 'same-origin', signal: controller.signal, headers: { Accept: 'application/json' } });
            markReachable();
            return true;
        } catch {
            return false;
        } finally {
            clearTimeout(timeout);
        }
    }

    function markUnreachable() {
        if (!reachable.value) return;
        reachable.value = false;
        probeTimer ??= setInterval(probe, PROBE_EVERY_MS);
    }

    function markReachable() {
        if (reachable.value && !probeTimer) return;
        reachable.value = true;
        if (probeTimer) {
            clearInterval(probeTimer);
            probeTimer = null;
        }
    }

    function init() {
        if (bound) return;
        bound = true;

        const toast = useToastStore();

        window.addEventListener('online', () => {
            browserOnline.value = true;
            probe();
        });
        window.addEventListener('offline', () => {
            browserOnline.value = false;
        });

        watch(online, (isOnline, wasOnline) => {
            if (isOnline === wasOnline) return;
            if (isOnline) toast.success('Back online', { duration: 2500 });
            else toast.warning('You are offline. Changes will be saved on this device.', { duration: 4000 });
        });
    }

    return { online, browserOnline, reachable, init, probe, markReachable, markUnreachable };
});
