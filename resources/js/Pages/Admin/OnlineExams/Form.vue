<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    online: { type: Object, default: null },
    bank: { type: Array, required: true },
    filters: { type: Object, required: true },
    lookups: { type: Object, required: true },
});

const classId = ref(props.online?.school_class_id || props.filters.class_id || '');
const subjectId = ref(props.online?.subject_id || props.filters.subject_id || '');

const form = useForm({
    title: props.online?.title || '',
    exam_id: props.online?.exam_id || '',
    subject_id: subjectId.value,
    school_class_id: classId.value,
    section_id: props.online?.section_id || '',
    instructions: props.online?.instructions || '',
    duration_minutes: props.online?.duration_minutes || 30,
    starts_at: props.online?.starts_at || '',
    ends_at: props.online?.ends_at || '',
    is_published: props.online?.is_published ?? false,
    shuffle: props.online?.shuffle ?? true,
    question_ids: [...(props.online?.question_ids || [])].map(Number),
});

const sections = computed(() => (props.lookups.sections || []).filter((s) => !classId.value || s.parent === Number(classId.value)));
const subjects = computed(() => (props.lookups.subjects || []).filter((s) => !classId.value || !s.parent || s.parent === Number(classId.value)));
const papers = computed(() => (props.lookups.exams || []).filter((e) => !classId.value || !e.parent || e.parent === Number(classId.value)));
const selectedMarks = computed(() => props.bank.filter((q) => form.question_ids.map(Number).includes(Number(q.id))).reduce((sum, q) => sum + Number(q.mark || 0), 0));

watch([classId, subjectId], () => {
    form.school_class_id = classId.value;
    form.subject_id = subjectId.value;
    const path = props.online ? `/online-exams/${props.online.id}/edit` : '/online-exams/create';
    router.get(path, {
        class_id: classId.value || undefined,
        subject_id: subjectId.value || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true, only: ['bank', 'filters'] });
});

watch(() => props.bank, () => {
    const ids = new Set(props.bank.map((q) => Number(q.id)));
    form.question_ids = form.question_ids.map(Number).filter((id) => ids.has(id) || props.online?.locked);
});

function selected(id) {
    return form.question_ids.map(Number).includes(Number(id));
}

function toggle(id) {
    if (props.online?.locked) return;
    const value = Number(id);
    form.question_ids = selected(value)
        ? form.question_ids.map(Number).filter((n) => n !== value)
        : [...form.question_ids.map(Number), value];
}

function toggleAll(event) {
    form.question_ids = event.target.checked ? props.bank.map((q) => q.id) : [];
}

function save() {
    form.school_class_id = classId.value;
    form.subject_id = subjectId.value;
    if (props.online) form.put(`/online-exams/${props.online.id}`);
    else form.post('/online-exams');
}
</script>

<template>
    <Head :title="online ? 'Edit online exam' : 'New online exam'" />
    <PageHeader :title="online ? 'Edit online exam' : 'New online exam'" subtitle="Pick MCQs from the question bank. The score is written to the MCQ column of the selected marksheet exam.">
        <template #actions>
            <Link href="/online-exams" class="btn btn-secondary">Back</Link>
        </template>
    </PageHeader>

    <form class="mx-auto max-w-4xl space-y-5" @submit.prevent="save">
        <div class="card grid gap-4 p-5 sm:grid-cols-2">
            <label class="block text-sm sm:col-span-2">
                <span class="mb-1 block font-medium">Title</span>
                <input v-model="form.title" class="input" required maxlength="160" />
                <p v-if="form.errors.title" class="mt-1 text-xs text-rose-600">{{ form.errors.title }}</p>
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Class</span>
                <select v-model="classId" class="input" required>
                    <option value="">Select class</option>
                    <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                </select>
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Section</span>
                <select v-model="form.section_id" class="input">
                    <option value="">Whole class</option>
                    <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.short || s.label }}</option>
                </select>
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Subject</span>
                <select v-model="subjectId" class="input" required>
                    <option value="">Select subject</option>
                    <option v-for="s in subjects" :key="s.id" :value="s.id">{{ s.label }}</option>
                </select>
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Marksheet exam</span>
                <select v-model="form.exam_id" class="input" required>
                    <option value="">Select exam</option>
                    <option v-for="e in papers" :key="e.id" :value="e.id">{{ e.label }}</option>
                </select>
                <p v-if="form.errors.exam_id" class="mt-1 text-xs text-rose-600">{{ form.errors.exam_id }}</p>
                <p v-if="form.errors.school_class_id" class="mt-1 text-xs text-rose-600">{{ form.errors.school_class_id }}</p>
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Duration (minutes)</span>
                <input v-model.number="form.duration_minutes" type="number" min="1" max="300" class="input" required />
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Opens</span>
                <input v-model="form.starts_at" type="datetime-local" class="input" required />
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Closes</span>
                <input v-model="form.ends_at" type="datetime-local" class="input" required />
                <p v-if="form.errors.ends_at" class="mt-1 text-xs text-rose-600">{{ form.errors.ends_at }}</p>
            </label>
            <label class="block text-sm sm:col-span-2">
                <span class="mb-1 block font-medium">Instructions</span>
                <textarea v-model="form.instructions" rows="3" class="input" maxlength="2000" />
            </label>
            <label class="inline-flex items-center gap-2 text-sm">
                <input v-model="form.is_published" type="checkbox" class="accent-brand-600" /> Publish for students
            </label>
            <label class="inline-flex items-center gap-2 text-sm">
                <input v-model="form.shuffle" type="checkbox" class="accent-brand-600" /> Shuffle questions
            </label>
        </div>

        <div class="card p-5">
            <div class="mb-3 flex items-center justify-between gap-3">
                <h2 class="font-semibold text-slate-900 dark:text-white">Questions</h2>
                <p class="text-sm text-slate-500">Selected {{ form.question_ids.length }} · {{ selectedMarks }} marks</p>
            </div>
            <p v-if="online?.locked" class="mb-3 rounded-xl bg-amber-500/10 px-3 py-2 text-sm text-amber-800">A student has already started, so the question paper is locked.</p>
            <p v-else-if="!classId || !subjectId" class="text-sm text-slate-500">Choose a class and subject to load MCQs.</p>
            <p v-else-if="!bank.length" class="text-sm text-slate-500">No MCQ questions for this class and subject. Add them in the question bank first.</p>
            <div v-else class="max-h-[28rem] space-y-2 overflow-y-auto">
                <label v-if="!online?.locked" class="flex items-center gap-2 px-1 text-sm font-medium">
                    <input type="checkbox" class="accent-brand-600" @change="toggleAll" /> Select all
                </label>
                <label v-for="q in bank" :key="q.id" class="flex cursor-pointer gap-3 rounded-xl px-3 py-2 text-sm hover:bg-slate-50 dark:hover:bg-white/5">
                    <input type="checkbox" class="mt-1 accent-brand-600" :checked="selected(q.id)" :disabled="online?.locked" @change="toggle(q.id)" />
                    <span class="min-w-0 flex-1">
                        <span class="line-clamp-2">{{ q.question }}</span>
                        <span class="mt-0.5 block text-xs text-slate-400">{{ q.type }} · {{ q.mark }} mark</span>
                    </span>
                </label>
            </div>
            <p v-if="form.errors.question_ids" class="mt-2 text-xs text-rose-600">{{ form.errors.question_ids }}</p>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary" :disabled="form.processing">Save exam</button>
        </div>
    </form>
</template>
