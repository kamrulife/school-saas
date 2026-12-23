<script setup>
import { Link } from '@inertiajs/vue3';
import { Activity, ArrowRight, Inbox, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import StatusBadge from './StatusBadge.vue';
import EmptyState from './EmptyState.vue';
import { formatMoney, timeAgo } from '../Utils/format';

defineProps({
    rows: { type: Array, required: true },
});

const icons = {
    'entry.created': { icon: Plus, tone: 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-300' },
    'entry.updated': { icon: Pencil, tone: 'bg-brand-500/10 text-brand-600 dark:text-brand-300' },
    'entry.deleted': { icon: Trash2, tone: 'bg-rose-500/10 text-rose-600 dark:text-rose-300' },
};
const iconFor = (type) => icons[type] ?? { icon: Activity, tone: 'bg-slate-500/10 text-slate-500' };
</script>

<template>
    <section class="card overflow-hidden">
        <header class="flex items-center justify-between px-5 pt-5 pb-3">
            <div>
                <h2 class="font-semibold text-slate-900 dark:text-white">Recent activity</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Latest actions in your workspace</p>
            </div>
            <Link href="/entries" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-300">
                View all <ArrowRight class="size-4" />
            </Link>
        </header>

        <EmptyState v-if="rows.length === 0" :icon="Inbox" title="No activity yet" description="Create your first entry and it will show up here." />

        <template v-else>
            <!-- Desktop: table -->
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-y border-slate-100 bg-slate-50/70 text-xs tracking-wide text-slate-500 uppercase dark:border-white/5 dark:bg-white/[0.02] dark:text-slate-400">
                            <th class="px-5 py-3 font-semibold">Activity</th>
                            <th class="px-5 py-3 font-semibold">User</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3 text-right font-semibold">Amount</th>
                            <th class="px-5 py-3 text-right font-semibold">When</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        <tr v-for="row in rows" :key="row.id" class="transition hover:bg-slate-50/70 dark:hover:bg-white/[0.02]">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-xl" :class="iconFor(row.type).tone">
                                        <component :is="iconFor(row.type).icon" class="size-4" />
                                    </span>
                                    <span class="font-medium text-slate-900 dark:text-slate-100">{{ row.description }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">{{ row.user }}</td>
                            <td class="px-5 py-3.5"><StatusBadge :status="row.status" /></td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-900 tabular-nums dark:text-slate-100">{{ row.amount != null ? formatMoney(row.amount, true) : '—' }}</td>
                            <td class="px-5 py-3.5 text-right text-slate-500 dark:text-slate-400">{{ timeAgo(row.created_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile: card list -->
            <ul class="divide-y divide-slate-100 md:hidden dark:divide-white/5">
                <li v-for="row in rows" :key="row.id" class="flex items-start gap-3 px-5 py-3.5 active:bg-slate-50 dark:active:bg-white/[0.03]">
                    <span class="mt-0.5 inline-flex size-10 shrink-0 items-center justify-center rounded-xl" :class="iconFor(row.type).tone">
                        <component :is="iconFor(row.type).icon" class="size-[18px]" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm leading-snug font-medium text-slate-900 dark:text-slate-100">{{ row.description }}</p>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                            <StatusBadge :status="row.status" />
                            <span>{{ timeAgo(row.created_at) }}</span>
                        </div>
                    </div>
                    <p v-if="row.amount != null" class="shrink-0 text-sm font-semibold text-slate-900 tabular-nums dark:text-slate-100">{{ formatMoney(row.amount) }}</p>
                </li>
            </ul>
        </template>
    </section>
</template>
