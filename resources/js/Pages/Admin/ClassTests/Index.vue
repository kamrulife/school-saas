<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import Modal from '../../../Components/Modal.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import { useAdminLang } from '../../../Utils/adminLang';
import { formatDate, today } from '../../../Utils/format';

const props = defineProps({
    tests: { type: Array, required: true },
    test: { type: Object, default: null },
    students: { type: Array, default: () => [] },
    filters: { type: Object, required: true },
    lookups: { type: Object, required: true },
});

const { t } = useAdminLang();
const classId = ref(props.filters.class_id ?? '');
const showForm = ref(false);
const editing = ref(null);

const form = useForm({
    name: '',
    school_class_id: '',
    section_id: '',
    subject_id: '',
    test_on: today(),
    full_marks: 20,
    pass_marks: 8,
});

const marks = useForm({
    rows: [],
});

const sections = computed(() => (props.lookups.sections ?? []).filter((s) => !form.school_class_id || s.parent === Number(form.school_class_id)));
const subjects = computed(() => (props.lookups.subjects ?? []).filter((s) => !form.school_class_id || !s.parent || s.parent === Number(form.school_class_id)));

watch(classId, () => {
    router.get('/class-tests', { class_id: classId.value || undefined, test: props.filters.test || undefined }, { preserveState: true, replace: true });
});

watch(
    () => props.students,
    (rows) => {
        marks.rows = rows.map((s) => ({ student_id: s.id, marks: s.marks ?? '', is_absent: s.is_absent }));
    },
    { immediate: true },
);

function openNew() {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.test_on = today();
    form.full_marks = 20;
    form.pass_marks = 8;
    showForm.value = true;
}

function openEdit(row) {
    editing.value = row.id;
    form.name = row.name;
    form.school_class_id = row.school_class_id;
    form.section_id = row.section_id || '';
    form.subject_id = row.subject_id;
    form.test_on = row.test_on;
    form.full_marks = row.full_marks;
    form.pass_marks = row.pass_marks;
    form.clearErrors();
    showForm.value = true;
}

function submit() {
    const done = { preserveScroll: true, onSuccess: () => (showForm.value = false) };
    if (editing.value) form.put(`/class-tests/${editing.value}`, done);
    else form.post('/class-tests', done);
}

function saveMarks() {
    if (!props.test) return;
    marks.rows.forEach((row) => {
        if (row.marks === '') row.marks = null;
    });
    marks.post(`/class-tests/${props.test.id}/marks`, { preserveScroll: true });
}

function remove(row) {
    if (confirm(`Delete ${row.name}?`)) router.delete(`/class-tests/${row.id}`);
}
</script>

<template>
    <Head :title="t('Class test')" />
    <PageHeader :title="t('Class test')" subtitle="Create a class test, then enter marks. Students see them on their dashboard.">
        <template #actions>
            <button type="button" class="btn btn-primary" @click="openNew"><Plus class="size-[18px]" /> New class test</button>
        </template>
    </PageHeader>

    <div class="mb-4">
        <select v-model="classId" class="input w-auto">
            <option value="">All classes</option>
            <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
        </select>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead>
                <tr>
                    <th class="px-4 py-3">Test</th>
                    <th class="px-4 py-3">Class</th>
                    <th class="px-4 py-3">Subject</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Full</th>
                    <th class="px-4 py-3">Entered</th>
                    <th class="px-4 py-3" />
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-if="!tests.length">
                    <td colspan="7" class="px-4 py-8 text-center text-slate-400">No class tests yet.</td>
                </tr>
                <tr v-for="row in tests" :key="row.id" :class="test?.id === row.id ? 'bg-[#e7f5ee] dark:bg-white/5' : ''">
                    <td class="px-4 py-3 font-medium">{{ row.name }}</td>
                    <td class="px-4 py-3">{{ row.class_name }}<span v-if="row.section_name" class="text-slate-400"> · {{ row.section_name }}</span></td>
                    <td class="px-4 py-3">{{ row.subject_name }}</td>
                    <td class="px-4 py-3">{{ formatDate(row.test_on) }}</td>
                    <td class="px-4 py-3">{{ row.full_marks }}</td>
                    <td class="px-4 py-3">{{ row.marks_count }}</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <Link :href="`/class-tests?test=${row.id}${classId ? `&class_id=${classId}` : ''}`" class="btn btn-ghost">Marks</Link>
                        <button type="button" class="btn btn-ghost" @click="openEdit(row)">Edit</button>
                        <button type="button" class="btn btn-ghost" @click="remove(row)">Delete</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <form v-if="test" class="card mt-4 overflow-x-auto" @submit.prevent="saveMarks">
        <div class="border-b border-[#e4eee8] px-4 py-3 dark:border-white/10">
            <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ test.name }} · {{ test.subject_name }}</h2>
            <p class="text-xs text-slate-500">Full {{ test.full_marks }} · pass {{ test.pass_marks }} · {{ test.class_name }}<span v-if="test.section_name"> · {{ test.section_name }}</span></p>
        </div>
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead>
                <tr>
                    <th class="px-4 py-3">Roll</th>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">Marks</th>
                    <th class="px-4 py-3">Absent</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-if="!marks.rows.length">
                    <td colspan="4" class="px-4 py-8 text-center text-slate-400">No active students in this class.</td>
                </tr>
                <tr v-for="(row, i) in marks.rows" :key="row.student_id">
                    <td class="px-4 py-2">{{ students[i]?.roll_no || '—' }}</td>
                    <td class="px-4 py-2 font-medium">{{ students[i]?.name }} <span class="text-xs text-slate-400">{{ students[i]?.student_uid }}</span></td>
                    <td class="px-4 py-2"><input v-model="row.marks" type="number" min="0" :max="test.full_marks" step="0.5" class="input w-28" :disabled="row.is_absent" /></td>
                    <td class="px-4 py-2"><input v-model="row.is_absent" type="checkbox" class="size-4 accent-brand-600" /></td>
                </tr>
            </tbody>
        </table>
        <div class="flex justify-end px-4 py-3">
            <p v-if="marks.errors.rows" class="mr-auto field-error">{{ marks.errors.rows }}</p>
            <button class="btn btn-primary" :disabled="marks.processing || !marks.rows.length">Save marks</button>
        </div>
    </form>

    <Modal :show="showForm" :title="editing ? 'Edit class test' : 'New class test'" @close="showForm = false">
        <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="submit">
            <FormField class="sm:col-span-2" label="Name" :error="form.errors.name">
                <input v-model="form.name" type="text" class="input" maxlength="120" required />
            </FormField>
            <FormField label="Class" :error="form.errors.school_class_id">
                <select v-model="form.school_class_id" class="input" required>
                    <option value="">Select class</option>
                    <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                </select>
            </FormField>
            <FormField label="Section">
                <select v-model="form.section_id" class="input">
                    <option value="">Whole class</option>
                    <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.short || s.label }}</option>
                </select>
            </FormField>
            <FormField label="Subject" :error="form.errors.subject_id">
                <select v-model="form.subject_id" class="input" required>
                    <option value="">Select subject</option>
                    <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.label }}</option>
                </select>
            </FormField>
            <FormField label="Date" :error="form.errors.test_on">
                <input v-model="form.test_on" type="date" class="input" required />
            </FormField>
            <FormField label="Full marks" :error="form.errors.full_marks">
                <input v-model="form.full_marks" type="number" min="1" step="0.5" class="input" required />
            </FormField>
            <FormField label="Pass marks" :error="form.errors.pass_marks">
                <input v-model="form.pass_marks" type="number" min="0" step="0.5" class="input" required />
            </FormField>
            <div class="flex justify-end sm:col-span-2">
                <button class="btn btn-primary" :disabled="form.processing">Save</button>
            </div>
        </form>
    </Modal>
</template>
