<script setup>
import { Head } from '@inertiajs/vue3';
import AcademicTranscript from '../../Components/AcademicTranscript.vue';
import PortalShell from '../../Components/PortalShell.vue';

defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    results: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="ফলাফল" />
    <PortalShell title="ফলাফল" subtitle="প্রকাশিত পরীক্ষার রেজাল্ট" :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="space-y-5">
            <div v-for="r in results" :key="r.exam_id" class="overflow-hidden rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                <p class="mb-3 font-semibold text-slate-900 dark:text-white">{{ r.name }} <span class="text-sm font-normal text-slate-500">· GPA {{ r.gpa }}</span></p>
                <div class="overflow-x-auto">
                    <AcademicTranscript v-if="r.transcript" :transcript="r.transcript" />
                </div>
            </div>
            <p v-if="!results.length" class="rounded-2xl bg-white p-8 text-center text-sm text-slate-400 shadow-sm ring-1 ring-slate-200/80">কোনো প্রকাশিত ফলাফল নেই।</p>
        </div>
    </PortalShell>
</template>
