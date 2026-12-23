<script setup>
import { computed, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({ lookups: { type: Object, required: true } });
const page = usePage();

const form = useForm({
    kind: 'uid',
    mode: 'class',
    school_class_id: '',
    section_id: '',
    student_id: '',
    start: 1,
    only_missing: false,
});

const sections = computed(() =>
    props.lookups.sections.filter((s) => !form.school_class_id || s.parent === Number(form.school_class_id)),
);

const selectedClassLabel = computed(
    () => props.lookups.classes.find((c) => String(c.id) === String(form.school_class_id))?.label || '',
);

const canSubmit = computed(() => {
    if (form.processing) return false;
    if (form.mode === 'class') return !!form.school_class_id;
    return !!form.student_id;
});

const printHref = computed(() => {
    const q = new URLSearchParams();
    if (form.mode === 'one' && form.student_id) {
        q.set('student_id', form.student_id);
    } else if (form.school_class_id) {
        q.set('class_id', form.school_class_id);
        if (form.section_id) q.set('section_id', form.section_id);
    } else {
        return '';
    }
    return `/print/id-cards?${q.toString()}`;
});

const flashPrintUrl = computed(() => page.props.flash?.print_url || '');

const errorList = computed(() => Object.values(form.errors).filter(Boolean));

watch(
    () => form.mode,
    (mode) => {
        if (mode === 'one') {
            form.school_class_id = '';
            form.section_id = '';
        } else {
            form.student_id = '';
        }
        form.clearErrors();
    },
);

function openPrint(url) {
    if (!url) return;
    window.open(url, '_blank', 'noopener');
}

function submit() {
    form.clearErrors();

    if (form.mode === 'class' && !form.school_class_id) {
        form.setError('school_class_id', 'Select a class first.');
        return;
    }
    if (form.mode === 'one' && !form.student_id) {
        form.setError('student_id', 'Select a student.');
        return;
    }

    const nextPrint = printHref.value;

    form
        .transform((data) => ({
            ...data,
            school_class_id: data.school_class_id || null,
            section_id: data.section_id || null,
            student_id: data.student_id || null,
            start: Number(data.start) || 1,
            only_missing: !!data.only_missing,
        }))
        .post('/tools/id-roll', {
            preserveScroll: true,
            onSuccess: (pageResult) => {
                const url = pageResult?.props?.flash?.print_url || nextPrint;
                openPrint(url);
            },
        });
}
</script>

<template>
    <Head title="ID & roll" />
    <PageHeader
        title="ID & roll numbers"
        subtitle="Generate roll / student ID — on success the ID card print page opens."
    />

    <form class="card mx-auto max-w-xl space-y-4 p-5" @submit.prevent="submit">
        <div v-if="page.props.flash?.success" class="space-y-2 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
            <p>{{ page.props.flash.success }}</p>
            <a
                v-if="flashPrintUrl || printHref"
                class="inline-flex font-semibold underline"
                :href="flashPrintUrl || printHref"
                target="_blank"
                rel="noopener"
            >Print ID cards again →</a>
        </div>

        <div v-if="errorList.length" class="rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700">
            <p v-for="(err, i) in errorList" :key="i">{{ err }}</p>
        </div>

        <div>
            <label class="label">What to generate</label>
            <select v-model="form.kind" class="input">
                <option value="uid">Student ID</option>
                <option value="roll">Roll numbers</option>
            </select>
        </div>

        <div>
            <label class="label">Assign to</label>
            <select v-model="form.mode" class="input">
                <option value="class">Whole class at once</option>
                <option value="one">One student</option>
            </select>
        </div>

        <template v-if="form.mode === 'class'">
            <div>
                <label class="label">Class <span class="text-rose-600">*</span></label>
                <select v-model="form.school_class_id" class="input" :class="{ 'input-error': form.errors.school_class_id }">
                    <option value="">Select class</option>
                    <option v-for="c in lookups.classes" :key="c.id" :value="String(c.id)">{{ c.label }}</option>
                </select>
                <p v-if="form.errors.school_class_id" class="field-error">{{ form.errors.school_class_id }}</p>
                <p v-else-if="!form.school_class_id" class="mt-1 text-xs text-amber-700">
                    You must select a class to generate or print.
                </p>
                <p v-else-if="selectedClassLabel" class="mt-1 text-xs text-slate-500">
                    Selected: {{ selectedClassLabel }}
                </p>
            </div>
            <div>
                <label class="label">Section</label>
                <select v-model="form.section_id" class="input">
                    <option value="">Whole class</option>
                    <option v-for="s in sections" :key="s.id" :value="String(s.id)">{{ s.short }}</option>
                </select>
            </div>
        </template>

        <div v-else>
            <label class="label">Student <span class="text-rose-600">*</span></label>
            <select v-model="form.student_id" class="input" :class="{ 'input-error': form.errors.student_id }">
                <option value="">Select student</option>
                <option v-for="s in lookups.students" :key="s.id" :value="String(s.id)">{{ s.label }}</option>
            </select>
            <p v-if="form.errors.student_id" class="field-error">{{ form.errors.student_id }}</p>
        </div>

        <div>
            <label class="label">Start from</label>
            <input v-model.number="form.start" type="number" min="1" class="input">
            <p class="mt-1 text-xs text-slate-500">
                Student ID is year + number (e.g. start 1 → 2600001). Existing numbers are skipped.
            </p>
            <p v-if="form.errors.start" class="field-error">{{ form.errors.start }}</p>
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-700">
            <input v-model="form.only_missing" type="checkbox" class="rounded border-slate-300">
            Only assign to those without ID/roll
        </label>

        <div class="flex flex-wrap justify-end gap-2">
            <a
                v-if="printHref"
                :href="printHref"
                target="_blank"
                rel="noopener"
                class="btn btn-secondary"
            >Print only</a>
            <button type="submit" class="btn btn-primary" :disabled="!canSubmit">
                {{ form.processing ? 'Generating…' : 'Generate & Print ID Card' }}
            </button>
        </div>
    </form>
</template>
