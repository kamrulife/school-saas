<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, Eye, Printer } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';

const props = defineProps({
    exam: { type: Object, default: null },
    filters: { type: Object, required: true },
    matrix: { type: Object, default: null },
    lookups: { type: Object, required: true },
});

const examId = ref(props.filters.exam_id ?? '');
const classId = ref(props.filters.class_id ?? '');

watch([examId, classId], () => {
    router.get(
        '/results/sheet',
        { exam_id: examId.value || undefined, class_id: classId.value || undefined },
        { preserveState: true, replace: true },
    );
});

const printHref = computed(() => {
    if (!props.exam?.id || !classId.value) return '';
    return `/results/${props.exam.id}/sheet?class_id=${classId.value}`;
});

const pdfHref = computed(() => {
    if (!props.exam?.id || !classId.value) return '';
    return `/results/${props.exam.id}/sheet.pdf?class_id=${classId.value}`;
});

const subjects = computed(() => props.matrix?.subjects ?? []);
const rows = computed(() => props.matrix?.rows ?? []);
const stats = computed(() => props.matrix?.stats ?? null);

function cell(row, subjectId) {
    return row.subjects?.[subjectId] ?? null;
}

function markLabel(cell) {
    if (!cell) return '—';
    if (cell.is_absent) return 'Ab';
    if (cell.marks === null || cell.marks === undefined) return '—';
    return cell.marks;
}
</script>

<template>
    <Head title="Result sheet" />
    <PageHeader
        title="Result sheet"
        :subtitle="exam ? `${exam.name}${matrix?.class_name ? ' · ' + matrix.class_name : ''}` : 'Select exam and class to build a printable class result sheet.'"
    >
        <template #actions>
            <Link href="/results" class="btn btn-secondary">Results</Link>
            <a v-if="printHref" :href="printHref" target="_blank" class="btn btn-secondary">
                <Eye class="size-4" />
                Preview &amp; print
            </a>
            <a v-if="pdfHref" :href="pdfHref" class="btn btn-primary">
                <Download class="size-4" />
                Download PDF
            </a>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-2">
        <select v-model="examId" class="input w-auto min-w-[220px]">
            <option value="">Select exam</option>
            <option v-for="e in lookups.exams" :key="e.id" :value="e.id">{{ e.label }}</option>
        </select>
        <select v-model="classId" class="input w-auto min-w-[180px]">
            <option value="">Select class</option>
            <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
        </select>
        <a v-if="printHref" :href="printHref" target="_blank" class="btn btn-primary">
            <Printer class="size-4" />
            Print sheet
        </a>
    </div>

    <div v-if="stats" class="mb-4 grid gap-3 sm:grid-cols-4">
        <div class="card px-4 py-3">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Students</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ stats.total }}</p>
        </div>
        <div class="card px-4 py-3">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Appeared</p>
            <p class="mt-1 text-2xl font-bold tabular-nums">{{ stats.appeared }}</p>
        </div>
        <div class="card px-4 py-3">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Passed</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-emerald-600">{{ stats.passed }}</p>
        </div>
        <div class="card px-4 py-3">
            <p class="text-xs font-medium tracking-wide text-slate-500 uppercase">Failed</p>
            <p class="mt-1 text-2xl font-bold tabular-nums text-rose-600">{{ stats.failed }}</p>
        </div>
    </div>

    <div v-if="rows.length" class="card overflow-x-auto">
        <table class="w-full min-w-[900px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs text-slate-500 uppercase dark:border-white/5">
                <tr>
                    <th class="px-3 py-3">#</th>
                    <th class="px-3 py-3">Roll</th>
                    <th class="px-3 py-3">Student</th>
                    <th v-for="sub in subjects" :key="sub.id" class="px-2 py-3 text-center">
                        <span class="block max-w-[72px] truncate" :title="sub.name">{{ sub.code || sub.name }}</span>
                    </th>
                    <th class="px-3 py-3 text-right">Total</th>
                    <th class="px-3 py-3 text-center">GPA</th>
                    <th class="px-3 py-3 text-center">Rank</th>
                    <th class="px-3 py-3">Result</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="(row, i) in rows" :key="row.student_id">
                    <td class="px-3 py-2.5 tabular-nums text-slate-500">{{ i + 1 }}</td>
                    <td class="px-3 py-2.5 tabular-nums">{{ row.roll_no ?? '—' }}</td>
                    <td class="px-3 py-2.5 font-semibold">
                        {{ row.name }}
                        <span v-if="row.section_name" class="ml-1 text-xs font-normal text-slate-400">{{ row.section_name }}</span>
                    </td>
                    <td
                        v-for="sub in subjects"
                        :key="`${row.student_id}-${sub.id}`"
                        class="px-2 py-2.5 text-center tabular-nums"
                        :class="{ 'text-rose-600': cell(row, sub.id)?.is_absent || (cell(row, sub.id)?.marks != null && !cell(row, sub.id)?.passed) }"
                    >
                        {{ markLabel(cell(row, sub.id)) }}
                    </td>
                    <td class="px-3 py-2.5 text-right tabular-nums font-medium">
                        {{ row.has_marks ? `${row.total} / ${row.full}` : '—' }}
                    </td>
                    <td class="px-3 py-2.5 text-center tabular-nums font-semibold">{{ row.has_marks ? row.gpa : '—' }}</td>
                    <td class="px-3 py-2.5 text-center tabular-nums">{{ row.rank ?? '—' }}</td>
                    <td class="px-3 py-2.5">
                        <StatusBadge v-if="row.has_marks" :status="row.passed ? 'success' : 'failed'" :label="row.passed ? 'Passed' : 'Failed'" />
                        <span v-else class="text-slate-400">No marks</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div v-else-if="exam && classId" class="card px-6 py-12 text-center text-slate-500">
        No students found for this class and exam session.
    </div>
    <div v-else class="card px-6 py-12 text-center text-slate-500">
        Choose an exam and class to generate the result sheet.
    </div>
</template>
