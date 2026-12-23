<script setup>
import { computed } from 'vue';
import { CloudOff, LoaderCircle, RefreshCw, Wifi, WifiOff } from 'lucide-vue-next';
import { useNetworkStore } from '../Stores/network';
import { useSyncStore } from '../Stores/sync';

const props = defineProps({
    compact: { type: Boolean, default: false },
});

const network = useNetworkStore();
const sync = useSyncStore();

/**
 * online + idle        → green  "Online"
 * online + syncing     → indigo "Syncing…"
 * online + queued      → violet "N queued" (tap to sync)
 * offline              → amber  "Offline"
 * offline + queued     → amber  "Offline Mode (Queued)"
 */
const state = computed(() => {
    if (!network.online) {
        return sync.pendingCount > 0
            ? { key: 'offline-queued', label: 'Offline Mode (Queued)', short: `Queued · ${sync.pendingCount}`, icon: CloudOff, tone: 'amber' }
            : { key: 'offline', label: 'Offline', short: 'Offline', icon: WifiOff, tone: 'amber' };
    }
    if (sync.syncing) return { key: 'syncing', label: 'Syncing…', short: 'Syncing', icon: LoaderCircle, tone: 'brand', spin: true };
    if (sync.pendingCount > 0) {
        return { key: 'queued', label: `${sync.pendingCount} queued · Sync now`, short: `${sync.pendingCount} queued`, icon: RefreshCw, tone: 'violet', action: true };
    }
    if (sync.failedCount > 0) return { key: 'failed', label: `${sync.failedCount} need attention`, short: `${sync.failedCount} failed`, icon: CloudOff, tone: 'red' };
    return { key: 'online', label: 'Online', short: 'Online', icon: Wifi, tone: 'emerald' };
});

const tones = {
    emerald: 'bg-emerald-500/10 text-emerald-700 ring-emerald-500/20 dark:text-emerald-300',
    amber: 'bg-amber-500/10 text-amber-700 ring-amber-500/25 dark:text-amber-300',
    brand: 'bg-brand-500/10 text-brand-700 ring-brand-500/20 dark:text-brand-300',
    violet: 'bg-violet-500/10 text-violet-700 ring-violet-500/25 dark:text-violet-300',
    red: 'bg-red-500/10 text-red-700 ring-red-500/25 dark:text-red-300',
};

function onClick() {
    if (state.value.action || state.value.key === 'failed') sync.sync({ manual: true });
}
</script>

<template>
    <component
        :is="state.action ? 'button' : 'div'"
        :type="state.action ? 'button' : undefined"
        role="status"
        aria-live="polite"
        class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1.5 text-xs font-semibold ring-1 transition-colors"
        :class="[tones[state.tone], state.action ? 'cursor-pointer active:scale-95' : '']"
        :title="state.label"
        @click="onClick"
    >
        <component :is="state.icon" class="size-3.5 shrink-0" :class="state.spin ? 'animate-spin' : ''" />
        <span :class="props.compact ? 'hidden min-[380px]:inline' : ''">{{ props.compact ? state.short : state.label }}</span>
    </component>
</template>
