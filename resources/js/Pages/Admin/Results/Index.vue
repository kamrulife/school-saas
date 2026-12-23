<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';

const props = defineProps({
    exam: { type: Object, default: null },
    filters: { type: Object, required: true },
    rows: { type: Array, required: true },
    lookups: { type: Object, required: true },
});

const admin = computed(() => usePage().props.auth?.user?.is_admin);
const examId = ref(props.filters.exam_id ?? '');
const classId = ref(props.filters.class_id ?? '');

watch([examId, classId], () => {
    router.get('/results', { exam_id: examId.value || undefined, class_id: classId.value || undefined }, { preserveState: true, replace: true });
});
</script>

<template>
    <Head title="Results" />
    <PageHeader title="Results" :subtitle="exam ? exam.name : 'Pick an exam to see GPA and merit list.'">
        <template #actions>
            <Link v-if="exam && classId" :href="`/results/sheet?exam_id=${exam.id}&class_id=${classId}`" class="btn btn-secondary">Result sheet</Link>
            <Link v-if="exam" :href="`/results/${exam.id}/merit${classId ? `?class_id=${classId}` : ''}`" class="btn btn-secondary">Merit list</Link>
            <Link v-if="exam" :href="`/print/seat-plan/${exam.id}${classId ? `?class_id=${classId}` : ''}`" class="btn btn-secondary">Seat plan</Link>
            <Link v-if="exam" :href="`/admit-cards?exam_id=${exam.id}${classId ? `&class_id=${classId}` : ''}`" class="btn btn-secondary">Admit cards</Link>
            <Link href="/r/grades" class="btn btn-secondary">Grading scale</Link>
            <Link v-if="admin" href="/settings/marksheet" class="btn btn-secondary">Marksheet settings</Link>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-2">
        <select v-model="examId" class="input w-auto">
            <option value="">Select exam</option>
            <option v-for="e in lookups.exams" :key="e.id" :value="e.id">{{ e.label }}</option>
        </select>
        <select v-model="classId" class="input w-auto">
            <option value="">Class</option>
            <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
        </select>
    </div>

    <div v-if="rows.length" class="card overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs text-slate-500 uppercase dark:border-white/5">
                <tr>
                    <th class="px-4 py-3">Rank</th>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">Roll</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">GPA</th>
                    <th class="px-4 py-3">Result</th>
                    <th class="px-4 py-3" />
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in rows" :key="row.student_id">
                    <td class="px-4 py-3">{{ row.rank ?? '—' }}</td>
                    <td class="px-4 py-3 font-semibold">{{ row.name }}</td>
                    <td class="px-4 py-3">{{ row.roll_no ?? '—' }}</td>
                    <td class="px-4 py-3">{{ row.has_marks ? `${row.total} / ${row.full}` : '—' }}</td>
                    <td class="px-4 py-3">{{ row.has_marks ? row.gpa : '—' }}</td>
                    <td class="px-4 py-3">
                        <StatusBadge v-if="row.has_marks" :status="row.passed ? 'success' : 'failed'" :label="row.passed ? 'Passed' : 'Failed'" />
                        <span v-else class="text-slate-400">No marks</span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <Link v-if="exam?.is_published && row.has_marks" :href="`/results/${exam.id}/${row.student_id}`" class="btn btn-ghost">Marksheet</Link>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
