<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, Download, FileUp, Library, Pencil, Plus, Tags, Trash2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import Modal from '../../../Components/Modal.vue';

const props = defineProps({
    questions: { type: Array, required: true },
    pagination: { type: Object, required: true },
    filters: { type: Object, required: true },
    stats: { type: Object, required: true },
    groups: { type: Array, required: true },
    lookups: { type: Object, required: true },
    bdBankSize: { type: Number, default: 0 },
});

const TYPES = { single: 'Single choice (MCQ)', multi: 'Multiple choice', true_false: 'True / False', descriptive: 'Descriptive' };
const LEVELS = { easy: 'Easy', medium: 'Medium', hard: 'Hard' };
const LETTERS = ['A', 'B', 'C', 'D'];

const filter = ref({ ...props.filters });
const selected = ref([]);
const allSelected = computed(() => props.questions.length > 0 && selected.value.length === props.questions.length);

watch(() => props.questions, () => (selected.value = selected.value.filter((id) => props.questions.some((q) => q.id === id))));

function applyFilters() {
    const params = Object.fromEntries(Object.entries(filter.value).filter(([, v]) => v !== '' && v !== null));
    router.get('/question-bank', params, { preserveState: true, preserveScroll: true });
}

function resetFilters() {
    filter.value = { q: '', class_id: '', subject_id: '', group_id: '', type: '', level: '' };
    applyFilters();
}

const filterSubjects = computed(() =>
    props.lookups.subjects.filter((s) => !filter.value.class_id || !s.parent || s.parent === Number(filter.value.class_id)),
);

function toggleAll() {
    selected.value = allSelected.value ? [] : props.questions.map((q) => q.id);
}

function bulkDelete() {
    if (!selected.value.length || !confirm(`Delete ${selected.value.length} question(s)?`)) return;
    router.post('/question-bank/bulk-delete', { ids: selected.value }, { preserveScroll: true, onSuccess: () => (selected.value = []) });
}

function destroy(q) {
    if (!confirm('Delete this question?')) return;
    router.delete(`/question-bank/${q.id}`, { preserveScroll: true });
}

const importing = ref(false);
function importBangladesh() {
    if (!confirm(`Import the Bangladesh (NCTB) question bank — about ${props.bdBankSize} questions for Class 5 to Class 12? Questions that already exist are skipped.`)) return;
    router.post('/question-bank/import/bangladesh', {}, {
        preserveScroll: true,
        onStart: () => (importing.value = true),
        onFinish: () => (importing.value = false),
    });
}

function exportCsv() {
    const params = new URLSearchParams(Object.entries(filter.value).filter(([, v]) => v !== '' && v !== null));
    window.location.href = `/question-bank/export?${params}`;
}

// Add / edit question
const editing = ref(null);
const showForm = ref(false);
const blank = () => ({
    type: 'single', level: 'medium', school_class_id: '', section_id: '', subject_id: '', question_group_id: '',
    question: '', option_1: '', option_2: '', option_3: '', option_4: '', answer: '', answers: [], mark: 1,
});
const form = useForm(blank());

const formSections = computed(() => props.lookups.sections.filter((s) => form.school_class_id && s.parent === Number(form.school_class_id)));
const formSubjects = computed(() =>
    props.lookups.subjects.filter((s) => !form.school_class_id || !s.parent || s.parent === Number(form.school_class_id)),
);
const isChoice = computed(() => ['single', 'multi'].includes(form.type));

function openCreate() {
    editing.value = null;
    form.defaults(blank());
    form.reset();
    form.clearErrors();
    if (filter.value.class_id) form.school_class_id = Number(filter.value.class_id);
    if (filter.value.subject_id) form.subject_id = Number(filter.value.subject_id);
    if (filter.value.group_id) form.question_group_id = Number(filter.value.group_id);
    showForm.value = true;
}

function openEdit(q) {
    editing.value = q;
    form.clearErrors();
    Object.assign(form, {
        type: q.type, level: q.level,
        school_class_id: q.school_class_id ?? '', section_id: q.section_id ?? '', subject_id: q.subject_id ?? '',
        question_group_id: q.question_group_id ?? '', question: q.question,
        option_1: q.options[0] ?? '', option_2: q.options[1] ?? '', option_3: q.options[2] ?? '', option_4: q.options[3] ?? '',
        answer: q.type === 'single' ? String(q.correct[0] ?? '') : (q.type === 'true_false' ? q.answer : (q.type === 'descriptive' ? (q.answer ?? '') : '')),
        answers: q.type === 'multi' ? q.correct.map(String) : [],
        mark: q.mark,
    });
    showForm.value = true;
}

function save() {
    const options = { preserveScroll: true, onSuccess: () => (showForm.value = false) };
    form.transform((data) => {
        const payload = { ...data, answer: data.type === 'multi' ? data.answers : data.answer };
        delete payload.answers;
        return payload;
    });
    if (editing.value) form.put(`/question-bank/${editing.value.id}`, options);
    else form.post('/question-bank', options);
}

// CSV import
const showImport = ref(false);
const importForm = useForm({ file: null, school_class_id: '', section_id: '', subject_id: '' });
const importSections = computed(() => props.lookups.sections.filter((s) => importForm.school_class_id && s.parent === Number(importForm.school_class_id)));
const importSubjects = computed(() =>
    props.lookups.subjects.filter((s) => !importForm.school_class_id || !s.parent || s.parent === Number(importForm.school_class_id)),
);

function submitImport() {
    importForm.post('/question-bank/import/csv', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            showImport.value = false;
            importForm.reset();
        },
    });
}

// Groups
const showGroups = ref(false);
const groupForm = useForm({ name: '' });
function addGroup() {
    groupForm.post('/question-bank/groups', { preserveScroll: true, onSuccess: () => groupForm.reset() });
}
function deleteGroup(g) {
    if (!confirm(`Delete group "${g.label}"? Its ${g.count} question(s) are kept without a group.`)) return;
    router.delete(`/question-bank/groups/${g.id}`, { preserveScroll: true });
}

const levelClass = {
    easy: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300',
    medium: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
    hard: 'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
};
</script>

<template>
    <Head title="Question bank" />
    <PageHeader title="Question bank" subtitle="MCQ, true/false and descriptive questions by class, subject and group.">
        <template #actions>
            <Link href="/question-papers/create" class="btn btn-secondary">Build question paper</Link>
            <button type="button" class="btn btn-secondary" @click="showGroups = true"><Tags class="size-4" /> Groups</button>
            <button type="button" class="btn btn-secondary" @click="showImport = true"><FileUp class="size-4" /> Import CSV</button>
            <button type="button" class="btn btn-primary" @click="openCreate"><Plus class="size-4" /> Add question</button>
        </template>
    </PageHeader>

    <div class="card mb-4 flex flex-col gap-3 border-l-4 border-l-emerald-500 p-4 sm:flex-row sm:items-center">
        <Library class="size-8 shrink-0 text-emerald-600 dark:text-emerald-400" />
        <div class="mr-auto">
            <p class="font-semibold text-slate-900 dark:text-white">Bangladesh question bank (all classes)</p>
            <p class="text-sm text-slate-500 dark:text-slate-400">
                Play–Class 12: Bangla, English, Math, Science, BGS, ICT, Religion, Physics, Chemistry, Biology, Agriculture, Accounting, History, and more
                (about {{ bdBankSize }} questions). Already imported questions are skipped.
            </p>
        </div>
        <button type="button" class="btn btn-primary shrink-0" :disabled="importing" @click="importBangladesh">
            <Download class="size-4" /> {{ importing ? 'Importing…' : 'Import Bangladesh question bank' }}
        </button>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-5">
        <div class="card p-3">
            <p class="text-xs text-slate-500 dark:text-slate-400">Total questions</p>
            <p class="text-xl font-bold text-slate-900 dark:text-white">{{ stats.total }}</p>
        </div>
        <div v-for="(label, key) in TYPES" :key="key" class="card p-3">
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ label }}</p>
            <p class="text-xl font-bold text-slate-900 dark:text-white">{{ stats.by_type[key] ?? 0 }}</p>
        </div>
    </div>

    <div class="card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6">
        <div>
            <label class="label">Class</label>
            <select v-model="filter.class_id" class="input" @change="filter.subject_id = ''; applyFilters()">
                <option value="">All classes</option>
                <option v-for="c in lookups.classes" :key="c.id" :value="String(c.id)">{{ c.label }}</option>
            </select>
        </div>
        <div>
            <label class="label">Subject</label>
            <select v-model="filter.subject_id" class="input" @change="applyFilters">
                <option value="">All subjects</option>
                <option v-for="s in filterSubjects" :key="s.id" :value="String(s.id)">{{ s.label }}</option>
            </select>
        </div>
        <div>
            <label class="label">Group</label>
            <select v-model="filter.group_id" class="input" @change="applyFilters">
                <option value="">All groups</option>
                <option v-for="g in groups" :key="g.id" :value="String(g.id)">{{ g.label }} ({{ g.count }})</option>
            </select>
        </div>
        <div>
            <label class="label">Type</label>
            <select v-model="filter.type" class="input" @change="applyFilters">
                <option value="">All types</option>
                <option v-for="(label, key) in TYPES" :key="key" :value="key">{{ label }}</option>
            </select>
        </div>
        <div>
            <label class="label">Level</label>
            <select v-model="filter.level" class="input" @change="applyFilters">
                <option value="">All levels</option>
                <option v-for="(label, key) in LEVELS" :key="key" :value="key">{{ label }}</option>
            </select>
        </div>
        <div>
            <label class="label">Search</label>
            <input v-model="filter.q" type="search" class="input" placeholder="Question text" @keyup.enter="applyFilters" />
        </div>
    </div>

    <div class="card mb-4 flex flex-wrap items-center gap-2 p-3">
        <label class="mr-2 inline-flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
            <input type="checkbox" :checked="allSelected" class="size-4 accent-brand-600" @change="toggleAll" /> Select page
        </label>
        <p class="mr-auto text-sm text-slate-600 dark:text-slate-300">
            {{ selected.length ? `${selected.length} selected · ` : '' }}{{ pagination.total }} question(s) found
        </p>
        <button type="button" class="btn btn-secondary" @click="resetFilters">Clear filters</button>
        <button type="button" class="btn btn-secondary" @click="exportCsv"><Download class="size-4" /> Export CSV</button>
        <button type="button" class="btn btn-danger" :disabled="!selected.length" @click="bulkDelete"><Trash2 class="size-4" /> Delete selected</button>
    </div>

    <div class="space-y-3">
        <div v-for="(q, i) in questions" :key="q.id" class="card p-4">
            <div class="flex items-start gap-3">
                <input v-model="selected" type="checkbox" :value="q.id" class="mt-1 size-4 shrink-0 accent-brand-600" />
                <div class="min-w-0 flex-1">
                    <div class="mb-1.5 flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="rounded-full bg-brand-100 px-2 py-0.5 font-medium text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">{{ TYPES[q.type] }}</span>
                        <span class="rounded-full px-2 py-0.5 font-medium" :class="levelClass[q.level]">{{ LEVELS[q.level] }}</span>
                        <span v-if="q.class_name" class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-600 dark:bg-white/5 dark:text-slate-300">{{ q.class_name }}{{ q.section_name ? ` - ${q.section_name}` : '' }}</span>
                        <span v-if="q.subject_name" class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-600 dark:bg-white/5 dark:text-slate-300">{{ q.subject_name }}</span>
                        <span v-if="q.group_name" class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-600 dark:bg-white/5 dark:text-slate-300">{{ q.group_name }}</span>
                        <span class="text-slate-500 dark:text-slate-400">Mark {{ q.mark }}</span>
                    </div>
                    <p class="font-medium whitespace-pre-line text-slate-900 dark:text-white">
                        {{ (pagination.current - 1) * 25 + i + 1 }}. {{ q.question }}
                    </p>
                    <div v-if="['single', 'multi'].includes(q.type)" class="mt-2 grid gap-1.5 sm:grid-cols-2">
                        <template v-for="(opt, n) in q.options" :key="n">
                            <div
                                v-if="opt"
                                class="flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-sm"
                                :class="q.correct.includes(n + 1)
                                    ? 'bg-emerald-50 font-semibold text-emerald-800 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/30'
                                    : 'bg-slate-50 text-slate-700 dark:bg-white/5 dark:text-slate-300'"
                            >
                                <span>({{ LETTERS[n] }})</span> {{ opt }}
                                <CheckCircle2 v-if="q.correct.includes(n + 1)" class="ml-auto size-4" />
                            </div>
                        </template>
                    </div>
                    <p v-else-if="q.type === 'true_false'" class="mt-2 text-sm">
                        Answer: <span class="font-semibold text-emerald-700 dark:text-emerald-400">{{ q.answer === 'true' ? 'True' : 'False' }}</span>
                    </p>
                    <p v-else-if="q.answer" class="mt-2 text-sm whitespace-pre-line text-slate-600 dark:text-slate-300">
                        <span class="font-semibold">Answer:</span> {{ q.answer }}
                    </p>
                </div>
                <div class="flex shrink-0 gap-1">
                    <button type="button" class="btn-icon size-8" title="Edit" @click="openEdit(q)"><Pencil class="size-4" /></button>
                    <button type="button" class="btn-icon size-8 text-rose-600" title="Delete" @click="destroy(q)"><Trash2 class="size-4" /></button>
                </div>
            </div>
        </div>

        <div v-if="!questions.length" class="card px-4 py-12 text-center text-slate-500 dark:text-slate-400">
            No questions yet. Use <span class="font-semibold">Import Bangladesh question bank</span>, import a CSV, or add questions one by one.
        </div>
    </div>

    <div v-if="pagination.last > 1" class="mt-4 flex items-center justify-between">
        <button type="button" class="btn btn-secondary" :disabled="!pagination.prev" @click="router.visit(pagination.prev, { preserveScroll: true })">Previous</button>
        <span class="text-sm text-slate-600 dark:text-slate-300">Page {{ pagination.current }} of {{ pagination.last }}</span>
        <button type="button" class="btn btn-secondary" :disabled="!pagination.next" @click="router.visit(pagination.next, { preserveScroll: true })">Next</button>
    </div>

    <!-- Add / edit -->
    <Modal :show="showForm" :title="editing ? 'Edit question' : 'Add question'" @close="showForm = false">
        <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="save">
            <div>
                <label class="label">Question type</label>
                <select v-model="form.type" class="input" @change="form.answer = ''; form.answers = []">
                    <option v-for="(label, key) in TYPES" :key="key" :value="key">{{ label }}</option>
                </select>
            </div>
            <div>
                <label class="label">Level</label>
                <select v-model="form.level" class="input">
                    <option v-for="(label, key) in LEVELS" :key="key" :value="key">{{ label }}</option>
                </select>
            </div>
            <div>
                <label class="label">Class</label>
                <select v-model="form.school_class_id" class="input" @change="form.section_id = ''">
                    <option value="">Any class</option>
                    <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                </select>
            </div>
            <div>
                <label class="label">Section</label>
                <select v-model="form.section_id" class="input" :disabled="!formSections.length">
                    <option value="">All sections</option>
                    <option v-for="s in formSections" :key="s.id" :value="s.id">{{ s.short }}</option>
                </select>
            </div>
            <div>
                <label class="label">Subject</label>
                <select v-model="form.subject_id" class="input">
                    <option value="">—</option>
                    <option v-for="s in formSubjects" :key="s.id" :value="s.id">{{ s.label }}</option>
                </select>
            </div>
            <div>
                <label class="label">Question group</label>
                <select v-model="form.question_group_id" class="input">
                    <option value="">—</option>
                    <option v-for="g in groups" :key="g.id" :value="g.id">{{ g.label }}</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="label">Question</label>
                <textarea v-model="form.question" rows="3" class="input" required />
                <p v-if="form.errors.question" class="mt-1 text-xs text-rose-600">{{ form.errors.question }}</p>
            </div>

            <template v-if="isChoice">
                <div v-for="n in 4" :key="n">
                    <label class="label flex items-center justify-between">
                        <span>Option {{ LETTERS[n - 1] }}</span>
                        <span class="inline-flex items-center gap-1 text-xs font-normal">
                            <input v-if="form.type === 'single'" v-model="form.answer" type="radio" :value="String(n)" class="accent-emerald-600" />
                            <input v-else v-model="form.answers" type="checkbox" :value="String(n)" class="accent-emerald-600" />
                            Correct
                        </span>
                    </label>
                    <input v-model="form[`option_${n}`]" type="text" class="input" />
                    <p v-if="form.errors[`option_${n}`]" class="mt-1 text-xs text-rose-600">{{ form.errors[`option_${n}`] }}</p>
                </div>
            </template>
            <div v-else-if="form.type === 'true_false'" class="sm:col-span-2">
                <label class="label">Correct answer</label>
                <div class="flex gap-4 text-sm">
                    <label class="inline-flex items-center gap-2"><input v-model="form.answer" type="radio" value="true" class="accent-emerald-600" /> True</label>
                    <label class="inline-flex items-center gap-2"><input v-model="form.answer" type="radio" value="false" class="accent-emerald-600" /> False</label>
                </div>
            </div>
            <div v-else class="sm:col-span-2">
                <label class="label">Model answer (optional)</label>
                <textarea v-model="form.answer" rows="3" class="input" />
            </div>
            <p v-if="form.errors.answer" class="text-xs text-rose-600 sm:col-span-2">{{ form.errors.answer }}</p>

            <div>
                <label class="label">Mark</label>
                <input v-model="form.mark" type="number" step="0.5" min="0" class="input" />
            </div>
            <div class="flex items-end justify-end gap-2">
                <button type="button" class="btn btn-secondary" @click="showForm = false">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="form.processing">{{ editing ? 'Save' : 'Add' }}</button>
            </div>
        </form>
    </Modal>

    <!-- CSV import -->
    <Modal :show="showImport" title="Import questions from CSV" description="Columns: question type, question group, question level, question, mark, option_1–4, answer." @close="showImport = false">
        <form class="grid gap-3" @submit.prevent="submitImport">
            <a href="/question-bank/sample" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-400">Download sample CSV</a>
            <div class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label class="label">Class</label>
                    <select v-model="importForm.school_class_id" class="input" @change="importForm.section_id = ''">
                        <option value="">Any</option>
                        <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Section</label>
                    <select v-model="importForm.section_id" class="input" :disabled="!importSections.length">
                        <option value="">All</option>
                        <option v-for="s in importSections" :key="s.id" :value="s.id">{{ s.short }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Subject</label>
                    <select v-model="importForm.subject_id" class="input">
                        <option value="">—</option>
                        <option v-for="s in importSubjects" :key="s.id" :value="s.id">{{ s.label }}</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="label">CSV file</label>
                <input type="file" accept=".csv,text/csv" class="input" required @change="importForm.file = $event.target.files[0]" />
                <p v-if="importForm.errors.file" class="mt-1 text-xs text-rose-600">{{ importForm.errors.file }}</p>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Types: single_choice, multi_choice, true_false, descriptive. Answer: <code>option_2</code>, <code>["option_1","option_3"]</code>, TRUE / FALSE, or text.
            </p>
            <div class="flex justify-end gap-2">
                <button type="button" class="btn btn-secondary" @click="showImport = false">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="importForm.processing || !importForm.file"><FileUp class="size-4" /> Import</button>
            </div>
        </form>
    </Modal>

    <!-- Groups -->
    <Modal :show="showGroups" title="Question groups" description="Chapters or topics used to organise questions." @close="showGroups = false">
        <form class="mb-4 flex gap-2" @submit.prevent="addGroup">
            <input v-model="groupForm.name" type="text" class="input" placeholder="New group name" required />
            <button type="submit" class="btn btn-primary shrink-0" :disabled="groupForm.processing"><Plus class="size-4" /> Add</button>
        </form>
        <p v-if="groupForm.errors.name" class="-mt-2 mb-3 text-xs text-rose-600">{{ groupForm.errors.name }}</p>
        <ul class="divide-y divide-slate-100 dark:divide-white/5">
            <li v-for="g in groups" :key="g.id" class="flex items-center justify-between py-2 text-sm">
                <span class="text-slate-800 dark:text-slate-200">{{ g.label }} <span class="text-slate-500">({{ g.count }})</span></span>
                <button type="button" class="btn-icon size-8 text-rose-600" title="Delete" @click="deleteGroup(g)"><Trash2 class="size-4" /></button>
            </li>
            <li v-if="!groups.length" class="py-4 text-center text-sm text-slate-500">No groups yet.</li>
        </ul>
    </Modal>
</template>
