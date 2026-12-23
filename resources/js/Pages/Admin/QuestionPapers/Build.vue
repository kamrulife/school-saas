<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Printer, Shuffle } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    bank: { type: Array, required: true },
    filters: { type: Object, required: true },
    groups: { type: Array, required: true },
    lookups: { type: Object, required: true },
});

const TYPES = { single: 'MCQ', multi: 'Multi', true_false: 'T/F', descriptive: 'Descriptive' };
const LEVELS = { easy: 'Easy', medium: 'Medium', hard: 'Hard' };
const LETTERS = ['A', 'B', 'C', 'D'];

const filter = ref({ ...props.filters });
const selected = ref([]);
const randomCount = ref(10);

const form = useForm({
    title: '',
    exam_id: '',
    subject_id: '',
    school_class_id: '',
    duration_minutes: 60,
    instructions: '',
    is_published: false,
    question_ids: [],
});

const totalMarks = computed(() =>
    selected.value.reduce((sum, q) => sum + Number(q.mark || 0), 0),
);

const filterSubjects = computed(() =>
    props.lookups.subjects.filter((s) => !filter.value.class_id || !s.parent || s.parent === Number(filter.value.class_id)),
);

watch(selected, () => {
    form.question_ids = selected.value.map((q) => q.id);
}, { deep: true });

function applyFilters() {
    const params = Object.fromEntries(Object.entries(filter.value).filter(([, v]) => v !== '' && v !== null));
    router.get('/question-papers/create', params, { preserveState: true, preserveScroll: true });
}

function isSelected(id) {
    return selected.value.some((q) => q.id === id);
}

function toggle(q) {
    if (isSelected(q.id)) {
        selected.value = selected.value.filter((x) => x.id !== q.id);
        return;
    }
    selected.value = [...selected.value, q];
}

function move(index, dir) {
    const next = index + dir;
    if (next < 0 || next >= selected.value.length) return;
    const copy = [...selected.value];
    const [row] = copy.splice(index, 1);
    copy.splice(next, 0, row);
    selected.value = copy;
}

function pickRandom() {
    const n = Math.min(Math.max(1, Number(randomCount.value) || 1), props.bank.length);
    const pool = [...props.bank].sort(() => Math.random() - 0.5).slice(0, n);
    const map = new Map(selected.value.map((q) => [q.id, q]));
    pool.forEach((q) => map.set(q.id, q));
    selected.value = [...map.values()];
}

function submit() {
    if (!selected.value.length) return;
    if (!form.school_class_id && filter.value.class_id) form.school_class_id = filter.value.class_id;
    if (!form.subject_id && filter.value.subject_id) form.subject_id = filter.value.subject_id;
    form.post('/question-papers');
}
</script>

<template>
    <Head title="Build question paper" />
    <PageHeader
        title="Build question paper"
        subtitle="Select questions from the bank to build a paper — print page opens after save."
    >
        <template #actions>
            <Link href="/question-papers" class="btn btn-secondary">All papers</Link>
            <Link href="/question-bank" class="btn btn-ghost">Question bank</Link>
        </template>
    </PageHeader>

    <div class="mx-auto max-w-6xl space-y-5">
        <section class="card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
            <label class="block text-sm sm:col-span-2 lg:col-span-3">
                <span class="mb-1 block font-medium">Paper title <span class="text-rose-500">*</span></span>
                <input v-model="form.title" type="text" class="input" placeholder="e.g. First term — Math">
                <p v-if="form.errors.title" class="mt-1 text-xs text-rose-600">{{ form.errors.title }}</p>
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Exam</span>
                <select v-model="form.exam_id" class="input">
                    <option value="">Optional</option>
                    <option v-for="e in lookups.exams" :key="e.id" :value="e.id">{{ e.label }}</option>
                </select>
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Class</span>
                <select v-model="form.school_class_id" class="input">
                    <option value="">Optional</option>
                    <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                </select>
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Subject</span>
                <select v-model="form.subject_id" class="input">
                    <option value="">Optional</option>
                    <option v-for="s in lookups.subjects" :key="s.id" :value="s.id">{{ s.label }}</option>
                </select>
            </label>
            <label class="block text-sm">
                <span class="mb-1 block font-medium">Time (minutes)</span>
                <input v-model="form.duration_minutes" type="number" min="5" max="600" class="input">
            </label>
            <label class="block text-sm sm:col-span-2">
                <span class="mb-1 block font-medium">Instructions</span>
                <input v-model="form.instructions" type="text" class="input" placeholder="Answer all questions…">
            </label>
        </section>

        <div class="grid gap-5 lg:grid-cols-[1.35fr_1fr]">
            <section class="card overflow-hidden">
                <div class="space-y-3 border-b border-slate-100 p-4 dark:border-white/5">
                    <div class="flex flex-wrap items-end gap-2">
                        <label class="min-w-[8rem] flex-1 text-sm">
                            <span class="mb-1 block text-xs text-slate-500">Class</span>
                            <select v-model="filter.class_id" class="input" @change="applyFilters">
                                <option value="">All</option>
                                <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                            </select>
                        </label>
                        <label class="min-w-[8rem] flex-1 text-sm">
                            <span class="mb-1 block text-xs text-slate-500">Subject</span>
                            <select v-model="filter.subject_id" class="input" @change="applyFilters">
                                <option value="">All</option>
                                <option v-for="s in filterSubjects" :key="s.id" :value="s.id">{{ s.label }}</option>
                            </select>
                        </label>
                        <label class="min-w-[7rem] flex-1 text-sm">
                            <span class="mb-1 block text-xs text-slate-500">Type</span>
                            <select v-model="filter.type" class="input" @change="applyFilters">
                                <option value="">All</option>
                                <option v-for="(label, key) in TYPES" :key="key" :value="key">{{ label }}</option>
                            </select>
                        </label>
                        <label class="min-w-[7rem] flex-1 text-sm">
                            <span class="mb-1 block text-xs text-slate-500">Level</span>
                            <select v-model="filter.level" class="input" @change="applyFilters">
                                <option value="">All</option>
                                <option v-for="(label, key) in LEVELS" :key="key" :value="key">{{ label }}</option>
                            </select>
                        </label>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <input v-model="filter.q" type="search" class="input min-w-[12rem] flex-1" placeholder="Search questions…" @keyup.enter="applyFilters">
                        <button type="button" class="btn btn-secondary" @click="applyFilters">Filter</button>
                        <div class="ml-auto flex items-center gap-2">
                            <input v-model.number="randomCount" type="number" min="1" max="100" class="input w-20">
                            <button type="button" class="btn btn-secondary" :disabled="!bank.length" @click="pickRandom">
                                <Shuffle class="size-4" />
                                Add random
                            </button>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500">Showing {{ bank.length }} from bank (max 200)</p>
                </div>

                <div class="max-h-[32rem] divide-y divide-slate-100 overflow-y-auto dark:divide-white/5">
                    <label
                        v-for="q in bank"
                        :key="q.id"
                        class="flex cursor-pointer gap-3 px-4 py-3 hover:bg-slate-50 dark:hover:bg-white/[0.03]"
                        :class="isSelected(q.id) ? 'bg-brand-500/5' : ''"
                    >
                        <input type="checkbox" class="mt-1" :checked="isSelected(q.id)" @change="toggle(q)">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-slate-900 dark:text-white">{{ q.question }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ TYPES[q.type] || q.type }} · {{ LEVELS[q.level] || q.level }} · {{ q.mark }} mark
                                <template v-if="q.subject_name"> · {{ q.subject_name }}</template>
                            </p>
                            <ul v-if="q.options?.length" class="mt-1 grid gap-0.5 text-xs text-slate-600 sm:grid-cols-2 dark:text-slate-300">
                                <li v-for="(opt, i) in q.options" :key="i">{{ LETTERS[i] }}) {{ opt }}</li>
                            </ul>
                        </div>
                    </label>
                    <p v-if="!bank.length" class="p-6 text-center text-sm text-slate-500">
                        No questions match this filter. Add questions in the <Link href="/question-bank" class="font-semibold text-brand-700">Question bank</Link> first.
                    </p>
                </div>
            </section>

            <aside class="space-y-4 lg:sticky lg:top-4 lg:self-start">
                <section class="card overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50/80 px-4 py-3 dark:border-white/5 dark:bg-white/[0.03]">
                        <h2 class="font-semibold text-slate-900 dark:text-white">Selected questions ({{ selected.length }})</h2>
                        <p class="text-xs text-slate-500">Total marks: {{ totalMarks.toFixed(2) }}</p>
                    </div>
                    <div class="max-h-80 divide-y divide-slate-100 overflow-y-auto dark:divide-white/5">
                        <div v-for="(q, i) in selected" :key="q.id" class="flex items-start gap-2 px-3 py-2.5">
                            <span class="mt-0.5 w-6 shrink-0 text-xs font-bold text-slate-400">{{ i + 1 }}.</span>
                            <p class="min-w-0 flex-1 text-sm">{{ q.question }}</p>
                            <div class="flex shrink-0 flex-col gap-0.5">
                                <button type="button" class="btn-icon size-7" :disabled="i === 0" @click="move(i, -1)"><ArrowUp class="size-3.5" /></button>
                                <button type="button" class="btn-icon size-7" :disabled="i === selected.length - 1" @click="move(i, 1)"><ArrowDown class="size-3.5" /></button>
                            </div>
                        </div>
                        <p v-if="!selected.length" class="p-4 text-center text-xs text-slate-500">Tick questions from the left.</p>
                    </div>
                    <div class="space-y-2 border-t border-slate-100 p-4 dark:border-white/5">
                        <p v-if="form.errors.question_ids" class="text-xs text-rose-600">{{ form.errors.question_ids }}</p>
                        <button
                            type="button"
                            class="btn btn-primary flex w-full items-center justify-center gap-2"
                            :disabled="form.processing || !selected.length || !form.title.trim()"
                            @click="submit"
                        >
                            <Printer class="size-4" />
                            Save & print
                        </button>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</template>
