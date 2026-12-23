<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';

const props = defineProps({
    students: { type: Array, required: true },
    filters: { type: Object, required: true },
    lookups: { type: Object, required: true },
    suggested: { type: Object, required: true },
});

const fromSession = ref(props.filters.from_session_id ?? '');
const fromClass = ref(props.filters.from_class_id ?? '');
const examId = ref(props.filters.exam_id ?? '');
const selected = ref([]);

const form = useForm({
    student_ids: [],
    to_session_id: props.suggested.to_session_id ?? '',
    to_class_id: props.suggested.to_class_id ?? '',
    to_section_id: '',
});

watch(
    () => props.suggested,
    (s) => {
        if (!form.to_class_id) form.to_class_id = s.to_class_id ?? '';
        if (!form.to_session_id) form.to_session_id = s.to_session_id ?? '';
    },
);

function apply() {
    router.get('/promotions', { from_session_id: fromSession.value || undefined, from_class_id: fromClass.value || undefined, exam_id: examId.value || undefined }, { preserveState: true, replace: true });
}
watch([fromSession, fromClass, examId], apply);

const sections = computed(() => props.lookups.sections.filter((s) => !form.to_class_id || s.parent === Number(form.to_class_id)));

function toggleAll() {
    selected.value = selected.value.length === props.students.length ? [] : props.students.map((s) => s.id);
}

function passedOnly() {
    selected.value = props.students.filter((s) => s.passed).map((s) => s.id);
}

function submit() {
    form.student_ids = selected.value;
    form.post('/promotions', { preserveScroll: true, onSuccess: () => (selected.value = []) });
}
</script>

<template>
    <Head title="Promotions" />
    <PageHeader title="Promotions" subtitle="Move students to the next class. Use exam results to pick who passed." />

    <div class="mb-4 flex flex-wrap gap-2">
        <select v-model="fromSession" class="input w-auto">
            <option value="">From session</option>
            <option v-for="s in lookups.sessions" :key="s.id" :value="s.id">{{ s.label }}</option>
        </select>
        <select v-model="fromClass" class="input w-auto">
            <option value="">From class</option>
            <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
        </select>
        <select v-model="examId" class="input w-auto">
            <option value="">Exam (optional)</option>
            <option v-for="e in lookups.exams" :key="e.id" :value="e.id">{{ e.label }}</option>
        </select>
    </div>

    <form v-if="students.length" class="card overflow-x-auto" @submit.prevent="submit">
        <div class="grid gap-3 p-4 sm:grid-cols-3">
            <div>
                <label class="label">To session</label>
                <select v-model="form.to_session_id" class="input">
                    <option v-for="s in lookups.sessions" :key="s.id" :value="s.id">{{ s.label }}</option>
                </select>
            </div>
            <div>
                <label class="label">To class</label>
                <select v-model="form.to_class_id" class="input">
                    <option value="">Select</option>
                    <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                </select>
            </div>
            <div>
                <label class="label">To section</label>
                <select v-model="form.to_section_id" class="input">
                    <option value="">None</option>
                    <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.short }}</option>
                </select>
            </div>
        </div>
        <div class="flex flex-wrap gap-2 px-4">
            <button type="button" class="btn btn-ghost" @click="toggleAll">Select all</button>
            <button v-if="examId" type="button" class="btn btn-ghost" @click="passedOnly">Select who passed</button>
        </div>
        <table class="mt-2 w-full text-left text-sm">
            <thead class="border-y border-slate-100 text-xs text-slate-500 uppercase dark:border-white/5">
                <tr><th class="px-4 py-2" /><th class="px-4 py-2">Student</th><th class="px-4 py-2">Roll</th><th class="px-4 py-2">GPA</th><th class="px-4 py-2">Exam</th></tr>
            </thead>
            <tbody>
                <tr v-for="s in students" :key="s.id" class="border-b border-slate-100 dark:border-white/5">
                    <td class="px-4 py-2"><input v-model="selected" type="checkbox" :value="s.id" class="size-4 accent-brand-600" /></td>
                    <td class="px-4 py-2 font-medium">{{ s.name }}</td>
                    <td class="px-4 py-2">{{ s.roll_no ?? '—' }}</td>
                    <td class="px-4 py-2">{{ s.gpa ?? '—' }}</td>
                    <td class="px-4 py-2">
                        <StatusBadge v-if="s.passed === true" status="success" label="Passed" />
                        <StatusBadge v-else-if="s.failed === true" status="failed" label="Failed" />
                    </td>
                </tr>
            </tbody>
        </table>
        <div class="flex justify-end p-4"><button class="btn btn-primary" :disabled="form.processing || !selected.length">Promote {{ selected.length || '' }}</button></div>
    </form>
</template>
