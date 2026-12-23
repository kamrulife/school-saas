<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import ActivityReportBody from '../../Components/ActivityReportBody.vue';
import { useAdminLang } from '../../Utils/adminLang';
import { reportRange } from '../../Utils/reportDate';

const props = defineProps({
    report: { type: Object, required: true },
});

const { lang, t } = useAdminLang();
const rangeLabel = computed(() => reportRange(props.report.from, props.report.to, lang.value));
</script>

<template>
    <Head :title="t(report.title_key)">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@500;600;700&display=swap">
    </Head>

    <article class="activity-sheet">
        <header class="mb-4 text-center">
            <h1 class="text-xl font-bold text-[#06382c]">{{ report.school.name }}</h1>
            <p v-if="report.school.address" class="text-sm text-slate-600">{{ report.school.address }}</p>
            <p v-if="report.school.phone" class="text-sm text-slate-600">{{ report.school.phone }}</p>
            <h2 class="mt-2 text-lg font-semibold">{{ t(report.title_key) }}</h2>
            <p class="text-sm">{{ rangeLabel }}</p>
        </header>
        <ActivityReportBody :report="report" />
    </article>
</template>

<style>
.activity-sheet {
    max-width: 210mm;
    margin: 0 auto;
    font-family: 'Noto Sans Bengali', 'Nirmala UI', 'Segoe UI', sans-serif;
}
@page {
    size: A4 portrait;
    margin: 8mm;
}
@media print {
    .activity-sheet { max-width: none; }
    .card { break-inside: avoid; }
}
</style>
