<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import { useNetworkStore } from '../../../Stores/network';

const props = defineProps({
    exam: { type: Object, default: null },
    filters: { type: Object, required: true },
    subjects: { type: Array, required: true },
    students: { type: Array, required: true },
    lookups: { type: Object, required: true },
});

const network = useNetworkStore();
const examId = ref(props.filters.exam_id ?? '');
const classId = ref(props.filters.class_id ?? '');
const subjectId = ref(props.filters.subject_id ?? '');

const form = useForm({
    exam_id: props.filters.exam_id,
    subject_id: props.filters.subject_id,
    rows: props.students.map((s) => ({ student_id: s.id, marks: s.marks ?? '', cq: s.cq ?? '', mcq: s.mcq ?? '', practical: s.practical ?? '', is_absent: s.is_absent })),
});

watch(
    () => props.students,
    (rows) => {
        form.exam_id = props.filters.exam_id;
        form.subject_id = props.filters.subject_id;
        form.rows = rows.map((s) => ({ student_id: s.id, marks: s.marks ?? '', cq: s.cq ?? '', mcq: s.mcq ?? '', practical: s.practical ?? '', is_absent: s.is_absent }));
    },
);

function apply() {
    router.get('/marks', { exam_id: examId.value || undefined, class_id: classId.value || undefined, subject_id: subjectId.value || undefined }, { preserveState: true, replace: true });
}

watch([examId, classId, subjectId], apply);
</script>

<template>
    <Head title="Marks" />
    <PageHeader title="Marks entry" :subtitle="exam ? `${exam.name} · full ${exam.full_marks} · pass ${exam.pass_marks}` : 'Pick an exam and subject.'">
        <template #actions>
            <Link href="/r/exams" class="btn btn-secondary">Exams</Link>
            <Link v-if="exam" :href="`/results?exam_id=${exam.id}`" class="btn btn-secondary">Results</Link>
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
        <select v-model="subjectId" class="input w-auto">
            <option value="">Subject</option>
            <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.label }}</option>
        </select>
    </div>

    <form v-if="students.length && subjectId" class="card overflow-x-auto" @submit.prevent="network.online && form.post('/marks', { preserveScroll: true })">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs text-slate-500 uppercase dark:border-white/5">
                <tr>
                    <th class="px-4 py-3">Roll</th>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">CQ</th>
                    <th class="px-4 py-3">MCQ</th>
                    <th class="px-4 py-3">Practical</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Absent</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="(row, i) in form.rows" :key="row.student_id">
                    <td class="px-4 py-2">{{ students[i].roll_no ?? '—' }}</td>
                    <td class="px-4 py-2 font-medium">{{ students[i].name }}</td>
                    <td class="px-4 py-2"><input v-model="row.cq" type="number" step="0.01" class="input w-20" :disabled="row.is_absent" /></td>
                    <td class="px-4 py-2"><input v-model="row.mcq" type="number" step="0.01" class="input w-20" :disabled="row.is_absent" /></td>
                    <td class="px-4 py-2"><input v-model="row.practical" type="number" step="0.01" class="input w-20" :disabled="row.is_absent" /></td>
                    <td class="px-4 py-2"><input v-model="row.marks" type="number" step="0.01" class="input w-24" :disabled="row.is_absent" /></td>
                    <td class="px-4 py-2"><input v-model="row.is_absent" type="checkbox" class="size-4 accent-brand-600" /></td>
                </tr>
            </tbody>
        </table>
        <div class="flex justify-end p-4"><button class="btn btn-primary" :disabled="form.processing">Save marks</button></div>
        <p v-if="form.errors.rows" class="field-error px-4 pb-4">{{ form.errors.rows }}</p>
    </form>
    <p v-else class="text-sm text-slate-500">Choose an exam, class and subject to enter marks.</p>
</template>
