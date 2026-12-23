<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Gauge, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import Modal from '../../../Components/Modal.vue';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    grades: { type: Array, required: true },
    settings: { type: Object, required: true },
});

const rulesForm = useForm({
    pass_gpa: props.settings.pass_gpa,
    show_failed_as_zero: !!props.settings.show_failed_as_zero,
});

const showForm = ref(false);
const editing = ref(null);

const gradeForm = useForm({
    name: '',
    min_percent: '',
    point: '',
    remark: '',
});

const sortedGrades = computed(() =>
    [...props.grades].sort((a, b) => Number(b.min_percent) - Number(a.min_percent)),
);

function toneFor(grade) {
    const name = String(grade.name || '').toUpperCase();
    if (name === 'A+' || name === 'A') return 'bg-emerald-50 text-emerald-700 ring-emerald-100 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-500/20';
    if (name.startsWith('A') || name === 'B') return 'bg-sky-50 text-sky-700 ring-sky-100 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-sky-500/20';
    if (name === 'C' || name === 'D') return 'bg-amber-50 text-amber-800 ring-amber-100 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-500/20';
    if (name === 'F') return 'bg-rose-50 text-rose-700 ring-rose-100 dark:bg-rose-500/15 dark:text-rose-300 dark:ring-rose-500/20';
    return 'bg-slate-100 text-slate-700 ring-slate-200 dark:bg-white/5 dark:text-slate-300 dark:ring-white/10';
}

function openCreate() {
    editing.value = null;
    gradeForm.clearErrors();
    gradeForm.defaults({ name: '', min_percent: '', point: '', remark: '' });
    gradeForm.reset();
    showForm.value = true;
}

function openEdit(grade) {
    editing.value = grade;
    gradeForm.clearErrors();
    gradeForm.defaults({
        name: grade.name ?? '',
        min_percent: grade.min_percent ?? '',
        point: grade.point ?? '',
        remark: grade.remark ?? '',
    });
    gradeForm.reset();
    showForm.value = true;
}

function closeForm() {
    showForm.value = false;
    editing.value = null;
}

function saveGrade() {
    const opts = {
        preserveScroll: true,
        onSuccess: () => closeForm(),
    };
    if (editing.value) {
        gradeForm.put(`/r/grades/${editing.value.id}`, opts);
    } else {
        gradeForm.post('/r/grades', opts);
    }
}

function destroyGrade(grade) {
    if (!confirm(`Delete grade "${grade.name}"?`)) return;
    router.delete(`/r/grades/${grade.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Point control" />

    <PageHeader title="Point control" subtitle="GPA scale and pass mark rules used on marksheets.">
        <template #actions>
            <button type="button" class="btn btn-primary" @click="openCreate">
                <Plus class="size-4" /> Add grade
            </button>
        </template>
    </PageHeader>

    <div class="grid gap-5 xl:grid-cols-[minmax(0,20rem)_1fr]">
        <form class="card h-fit space-y-4 p-5" @submit.prevent="rulesForm.put('/points')">
            <div class="flex items-start gap-3">
                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-teal-50 text-teal-700 ring-1 ring-teal-100 dark:bg-teal-500/15 dark:text-teal-300 dark:ring-teal-500/20">
                    <Gauge class="size-5" />
                </span>
                <div>
                    <h2 class="font-semibold text-slate-900 dark:text-white">Pass rules</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Minimum GPA and fail display</p>
                </div>
            </div>

            <div>
                <label class="label">Minimum pass GPA</label>
                <input v-model="rulesForm.pass_gpa" type="number" step="0.01" min="0" max="5" class="input" />
                <p v-if="rulesForm.errors.pass_gpa" class="mt-1 text-xs text-rose-600">{{ rulesForm.errors.pass_gpa }}</p>
            </div>

            <label class="flex items-start gap-2.5 text-sm text-slate-700 dark:text-slate-300">
                <input v-model="rulesForm.show_failed_as_zero" type="checkbox" class="mt-0.5 size-4 accent-brand-600" />
                <span>Show failed students as GPA 0.00</span>
            </label>

            <button class="btn btn-primary w-full" :disabled="rulesForm.processing">Save rules</button>
        </form>

        <section class="card overflow-hidden">
            <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 dark:border-white/5">
                <div>
                    <h2 class="font-semibold text-slate-900 dark:text-white">Grading scale</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Highest matching min % wins · {{ sortedGrades.length }} grade{{ sortedGrades.length === 1 ? '' : 's' }}
                    </p>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" @click="openCreate">
                    <Plus class="size-3.5" /> Add
                </button>
            </header>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-100 text-xs uppercase tracking-wide text-slate-500 dark:border-white/5">
                        <tr>
                            <th class="px-5 py-3 font-medium">Grade</th>
                            <th class="px-5 py-3 font-medium">Min %</th>
                            <th class="px-5 py-3 font-medium">Point</th>
                            <th class="px-5 py-3 font-medium">Remark</th>
                            <th class="px-5 py-3 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        <tr v-if="sortedGrades.length === 0">
                            <td colspan="5" class="px-5 py-10 text-center text-slate-500">No grades yet. Add your first grade.</td>
                        </tr>
                        <tr
                            v-for="g in sortedGrades"
                            :key="g.id"
                            class="transition hover:bg-slate-50/80 dark:hover:bg-white/[0.02]"
                        >
                            <td class="px-5 py-3">
                                <span class="inline-flex min-w-10 items-center justify-center rounded-lg px-2.5 py-1 text-sm font-bold ring-1" :class="toneFor(g)">
                                    {{ g.name }}
                                </span>
                            </td>
                            <td class="px-5 py-3 tabular-nums text-slate-700 dark:text-slate-300">{{ g.min_percent }}%</td>
                            <td class="px-5 py-3 font-semibold tabular-nums text-slate-900 dark:text-white">{{ g.point }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-400">{{ g.remark || '—' }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button type="button" class="btn-icon size-8 text-slate-600" title="Edit" @click="openEdit(g)">
                                        <Pencil class="size-4" />
                                    </button>
                                    <button type="button" class="btn-icon size-8 text-rose-600" title="Delete" @click="destroyGrade(g)">
                                        <Trash2 class="size-4" />
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <Modal :show="showForm" :title="editing ? 'Edit grade' : 'Add grade'" description="Students get the highest grade whose minimum percentage they reach." @close="closeForm">
        <form class="space-y-4" @submit.prevent="saveGrade">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label">Grade</label>
                    <input v-model="gradeForm.name" type="text" class="input" placeholder="A+" maxlength="10" required />
                    <p v-if="gradeForm.errors.name" class="mt-1 text-xs text-rose-600">{{ gradeForm.errors.name }}</p>
                </div>
                <div>
                    <label class="label">Minimum %</label>
                    <input v-model="gradeForm.min_percent" type="number" step="0.01" min="0" max="100" class="input" placeholder="80" required />
                    <p v-if="gradeForm.errors.min_percent" class="mt-1 text-xs text-rose-600">{{ gradeForm.errors.min_percent }}</p>
                </div>
                <div>
                    <label class="label">Grade point</label>
                    <input v-model="gradeForm.point" type="number" step="0.01" min="0" max="9.99" class="input" placeholder="5" required />
                    <p v-if="gradeForm.errors.point" class="mt-1 text-xs text-rose-600">{{ gradeForm.errors.point }}</p>
                </div>
                <div>
                    <label class="label">Remark</label>
                    <input v-model="gradeForm.remark" type="text" class="input" placeholder="Outstanding" maxlength="50" />
                    <p v-if="gradeForm.errors.remark" class="mt-1 text-xs text-rose-600">{{ gradeForm.errors.remark }}</p>
                </div>
            </div>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" class="btn btn-secondary" @click="closeForm">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="gradeForm.processing">
                    {{ editing ? 'Save changes' : 'Add grade' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
