<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import ActivityReportBody from '../../../Components/ActivityReportBody.vue';
import { useAdminLang } from '../../../Utils/adminLang';
import { reportRange } from '../../../Utils/reportDate';

const props = defineProps({
    report: { type: Object, required: true },
});

const { lang, t } = useAdminLang();
const rangeLabel = computed(() => reportRange(props.report.from, props.report.to, lang.value));
const date = ref(props.report.anchor);
const periods = [
    { id: 'daily', label: 'Daily report' },
    { id: 'weekly', label: 'Weekly report' },
    { id: 'monthly', label: 'Monthly report' },
    { id: 'yearly', label: 'Yearly report' },
];

watch(() => props.report.anchor, (value) => {
    date.value = value;
});

function open(period, day) {
    router.get('/reports/activity', { period, date: day }, { preserveState: true, replace: true });
}

function query(extra = '') {
    return `/reports/activity?period=${props.report.period}&date=${props.report.anchor}${extra}`;
}
</script>

<template>
    <Head :title="t(report.title_key)" />
    <PageHeader :title="report.title_key" :subtitle="rangeLabel">
        <template #actions>
            <a :href="`${query('&print=1')}`" target="_blank" class="btn btn-secondary">{{ t('Print') }}</a>
            <a :href="`/reports/activity/pdf?period=${report.period}&date=${report.anchor}&lang=${lang}`" class="btn btn-primary">{{ t('Download PDF') }}</a>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <Link
            v-for="item in periods"
            :key="item.id"
            :href="`/reports/activity?period=${item.id}&date=${report.anchor}`"
            class="rounded-full px-3 py-1.5 text-sm font-medium"
            :class="report.period === item.id ? 'bg-[#006A4E] text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 dark:bg-white/5 dark:text-slate-200 dark:ring-white/10'"
        >{{ t(item.label) }}</Link>
        <button type="button" class="btn btn-secondary" @click="open(report.period, report.prev)">{{ t('Previous') }}</button>
        <input v-model="date" type="date" class="input w-auto" @change="open(report.period, date)">
        <button type="button" class="btn btn-secondary" @click="open(report.period, report.next)">{{ t('Next') }}</button>
    </div>

    <p class="mb-4 text-xs text-slate-500">{{ t('Income minus expense is profit or loss. Salary, inventory purchases and inventory expenses are already inside expenses. Stock and funds are the current position.') }}</p>

    <ActivityReportBody :report="report" />
</template>
