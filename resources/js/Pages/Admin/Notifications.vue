<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { AlertTriangle, BellOff, CheckCheck, CheckCircle2, Info, XCircle } from 'lucide-vue-next';
import EmptyState from '../../Components/EmptyState.vue';
import PageHeader from '../../Components/PageHeader.vue';
import { timeAgo } from '../../Utils/format';
import { useNetworkStore } from '../../Stores/network';
import { useToastStore } from '../../Stores/toast';

const props = defineProps({
    items: { type: Array, required: true },
});

const network = useNetworkStore();
const toast = useToastStore();

const unread = computed(() => props.items.filter((i) => !i.read).length);

const levels = {
    info: { icon: Info, tone: 'bg-brand-500/10 text-brand-600 dark:text-brand-300' },
    success: { icon: CheckCircle2, tone: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-300' },
    warning: { icon: AlertTriangle, tone: 'bg-amber-500/10 text-amber-600 dark:text-amber-300' },
    danger: { icon: XCircle, tone: 'bg-rose-500/10 text-rose-600 dark:text-rose-300' },
};

function requireOnline() {
    if (network.online) return true;
    toast.info('Marking as read needs a connection.');
    return false;
}

function markRead(item) {
    if (item.read || !requireOnline()) return;
    router.post(`/notifications/${item.id}/read`, {}, { preserveScroll: true });
}

function markAll() {
    if (!requireOnline()) return;
    router.post('/notifications/read-all', {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Notifications" />

    <PageHeader title="Notifications" :subtitle="unread ? `${unread} unread` : 'You are all caught up'">
        <template #actions>
            <button v-if="unread > 0" type="button" class="btn btn-secondary" @click="markAll"><CheckCheck class="size-[18px]" /> Mark all read</button>
        </template>
    </PageHeader>

    <div class="card overflow-hidden">
        <EmptyState v-if="items.length === 0" :icon="BellOff" title="No notifications" description="When something needs your attention, it will show up here." />

        <ul v-else class="divide-y divide-slate-100 dark:divide-white/5">
            <li v-for="item in items" :key="item.id">
                <button type="button" class="flex w-full cursor-pointer items-start gap-3.5 px-4 py-4 text-left transition hover:bg-slate-50 active:bg-slate-100 sm:px-5 dark:hover:bg-white/[0.03] dark:active:bg-white/[0.05]" @click="markRead(item)">
                    <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl" :class="(levels[item.level] ?? levels.info).tone">
                        <component :is="(levels[item.level] ?? levels.info).icon" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex items-center gap-2">
                            <span class="truncate text-sm text-slate-900 dark:text-white" :class="item.read ? 'font-medium' : 'font-bold'">{{ item.title }}</span>
                            <i v-if="!item.read" class="size-2 shrink-0 rounded-full bg-brand-500" aria-label="Unread" />
                        </span>
                        <span class="mt-0.5 block text-sm text-slate-600 dark:text-slate-400">{{ item.body }}</span>
                        <span class="mt-1 block text-xs text-slate-400">{{ timeAgo(item.created_at) }}</span>
                    </span>
                </button>
            </li>
        </ul>
    </div>
</template>
