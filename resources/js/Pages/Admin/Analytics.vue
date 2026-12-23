<script setup>
import { Head, router } from '@inertiajs/vue3';
import AreaChart from '../../Components/AreaChart.vue';
import PageHeader from '../../Components/PageHeader.vue';
import StatCard from '../../Components/StatCard.vue';
import StatusBadge from '../../Components/StatusBadge.vue';
import EmptyState from '../../Components/EmptyState.vue';
import { BarChart3 } from 'lucide-vue-next';
import { formatDate, formatMoney, titleCase } from '../../Utils/format';
import { useNetworkStore } from '../../Stores/network';
import { useToastStore } from '../../Stores/toast';

const props = defineProps({
    range: { type: Number, required: true },
    ranges: { type: Array, required: true },
    kpis: { type: Array, required: true },
    chart: { type: Object, required: true },
    byCategory: { type: Array, required: true },
    top: { type: Array, required: true },
});

const network = useNetworkStore();
const toast = useToastStore();

function setRange(value) {
    if (value === props.range) return;
    if (!network.online) return toast.info('Changing the date range needs a connection.');
    router.get('/analytics', { range: value }, { preserveState: true, preserveScroll: true, replace: true, only: ['range', 'kpis', 'chart', 'byCategory', 'top'] });
}

const barColors = ['bg-brand-500', 'bg-sky-500', 'bg-emerald-500', 'bg-amber-500', 'bg-pink-500', 'bg-violet-500'];
</script>

<template>
    <Head title="Analytics" />

    <PageHeader title="Analytics" subtitle="Understand how your numbers are moving.">
        <template #actions>
            <div class="inline-flex rounded-xl bg-slate-200/60 p-1 dark:bg-white/5" role="tablist" aria-label="Date range">
                <button
                    v-for="r in ranges"
                    :key="r"
                    type="button"
                    role="tab"
                    :aria-selected="r === range"
                    class="cursor-pointer rounded-lg px-3.5 py-1.5 text-sm font-semibold transition"
                    :class="r === range ? 'bg-white text-slate-900 shadow-sm dark:bg-white/10 dark:text-white' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                    @click="setRange(r)"
                >
                    {{ r }}d
                </button>
            </div>
        </template>
    </PageHeader>

    <section class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
        <StatCard v-for="kpi in kpis" :key="kpi.key" :stat="kpi" :caption="`vs prev. ${range}d`" />
    </section>

    <section class="card mt-4 p-5 sm:mt-5">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold text-slate-900 dark:text-white">Trend</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Last {{ range }} days · touch or hover to inspect</p>
            </div>
            <div class="flex items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
                <span class="flex items-center gap-1.5"><i class="inline-block size-2.5 rounded-full bg-brand-500" />Volume</span>
                <span class="flex items-center gap-1.5"><i class="inline-block size-2.5 rounded-full bg-emerald-500" />Entries</span>
            </div>
        </div>
        <AreaChart :labels="chart.labels" :series="chart.series" :height="260" />
    </section>

    <section class="mt-4 grid gap-4 sm:mt-5 lg:grid-cols-2">
        <div class="card p-5">
            <h2 class="font-semibold text-slate-900 dark:text-white">Volume by category</h2>
            <p class="mb-5 text-xs text-slate-500 dark:text-slate-400">Share of total volume</p>

            <EmptyState v-if="byCategory.length === 0" :icon="BarChart3" title="No data for this period" />
            <ul v-else class="space-y-4">
                <li v-for="(row, i) in byCategory" :key="row.category">
                    <div class="mb-1.5 flex items-center justify-between text-sm">
                        <span class="font-medium text-slate-700 dark:text-slate-200">{{ titleCase(row.category) }} <span class="text-xs font-normal text-slate-400">· {{ row.count }}</span></span>
                        <span class="font-semibold text-slate-900 tabular-nums dark:text-white">{{ formatMoney(row.volume) }}</span>
                    </div>
                    <div class="h-2.5 overflow-hidden rounded-full bg-slate-100 dark:bg-white/[0.06]">
                        <div class="h-full rounded-full transition-all duration-700" :class="barColors[i % barColors.length]" :style="{ width: Math.max(row.share, 2) + '%' }" />
                    </div>
                </li>
            </ul>
        </div>

        <div class="card p-5">
            <h2 class="font-semibold text-slate-900 dark:text-white">Top entries</h2>
            <p class="mb-3 text-xs text-slate-500 dark:text-slate-400">Highest value in this period</p>

            <EmptyState v-if="top.length === 0" :icon="BarChart3" title="No entries yet" />
            <ul v-else class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="(row, i) in top" :key="row.id" class="flex items-center gap-3 py-3">
                    <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-500 dark:bg-white/5 dark:text-slate-400">{{ i + 1 }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100">{{ row.title }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ titleCase(row.category) }} · {{ formatDate(row.entry_date) }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-semibold text-slate-900 tabular-nums dark:text-white">{{ formatMoney(row.amount) }}</p>
                        <StatusBadge :status="row.status" class="mt-1" />
                    </div>
                </li>
            </ul>
        </div>
    </section>
</template>
