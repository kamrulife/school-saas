<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Award, ExternalLink, ImageIcon, LoaderCircle, Printer, Save, Settings2 } from 'lucide-vue-next';
import ImageUpload from '../../../Components/ImageUpload.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import { useNetworkStore } from '../../../Stores/network';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    lookups: { type: Object, required: true },
    filters: { type: Object, required: true },
    passers: { type: Array, required: true },
    background: { type: Object, required: true },
});

const network = useNetworkStore();
const toast = useToastStore();

const examId = ref(props.filters.exam_id ? String(props.filters.exam_id) : '');
const classId = ref(props.filters.class_id ? String(props.filters.class_id) : '');
const studentId = ref('');
const village = ref('');
const district = ref('');
const board = ref('');
const year = ref('');
const regYear = ref('');

const bgForm = useForm({
    certificate_background: null,
    remove_certificate_background: false,
});

const selectedExam = computed(() =>
    props.lookups.exams.find((e) => String(e.id) === String(examId.value)) || null,
);

const selectedPasser = computed(() =>
    props.passers.find((p) => String(p.student_id) === String(studentId.value)) || null,
);

const canPrintOne = computed(() => !!selectedPasser.value);
const canPrintAll = computed(() => props.passers.length > 0);
const canSaveBackground = computed(() =>
    !!bgForm.certificate_background || bgForm.remove_certificate_background,
);

const steps = computed(() => [
    { n: 1, label: 'Exam', done: !!examId.value },
    { n: 2, label: 'Pass list', done: props.passers.length > 0 },
    { n: 3, label: 'Print', done: canPrintOne.value || canPrintAll.value },
]);

function reloadPassers() {
    router.get('/print/pass-certificates', {
        exam_id: examId.value || undefined,
        class_id: classId.value || undefined,
    }, { preserveState: true, replace: true, preserveScroll: true });
}

watch(examId, () => {
    studentId.value = '';
    reloadPassers();
});

watch(classId, () => {
    studentId.value = '';
    reloadPassers();
});

function sharedQuery() {
    const q = new URLSearchParams({
        kind: 'certificate',
        exam_id: examId.value,
        require_pass: '1',
        passed_only: '1',
    });
    if (selectedExam.value?.label) q.set('exam_name', selectedExam.value.label);
    const fields = { village: village.value, district: district.value, board: board.value, year: year.value, reg_year: regYear.value };
    Object.entries(fields).forEach(([key, value]) => {
        const v = String(value ?? '').trim();
        if (v) q.set(key, v);
    });
    return q;
}

function oneHref() {
    if (!selectedPasser.value) return '#';
    return `/print/certificates/${selectedPasser.value.student_id}?${sharedQuery().toString()}`;
}

function allHref() {
    if (!examId.value) return '#';
    const q = sharedQuery();
    if (classId.value) q.set('class_id', classId.value);
    return `/print/certificates-batch?${q.toString()}`;
}

function formatGpa(gpa) {
    if (gpa === null || gpa === undefined || gpa === '') return '—';
    return Number(gpa).toFixed(2);
}

function saveBackground() {
    if (!network.online) return toast.info('Saving needs an internet connection.');
    if (!canSaveBackground.value) return toast.info('Select a new background or remove it.');

    bgForm.post('/settings/certificate', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            bgForm.reset('certificate_background', 'remove_certificate_background');
            toast.success('Background saved.');
        },
    });
}
</script>

<template>
    <Head title="Certificate Generate" />
    <PageHeader
        title="Certificate Generate"
        subtitle="Passed students only — GPA and result auto from marksheet."
    >
        <template #actions>
            <Link href="/settings/certificate" class="btn btn-secondary">
                <Settings2 class="size-4" />
                Settings
            </Link>
            <Link href="/print/testimonials" class="btn btn-ghost">Testimonials</Link>
        </template>
    </PageHeader>

    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex flex-wrap items-center gap-2">
            <template v-for="(step, i) in steps" :key="step.n">
                <div
                    class="inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold"
                    :class="step.done
                        ? 'bg-brand-500/15 text-brand-800 dark:text-brand-200'
                        : 'bg-slate-100 text-slate-500 dark:bg-white/5 dark:text-slate-400'"
                >
                    <span
                        class="inline-flex size-5 items-center justify-center rounded-full text-[11px]"
                        :class="step.done ? 'bg-brand-600 text-white' : 'bg-slate-300 text-slate-700 dark:bg-white/20 dark:text-white'"
                    >{{ step.n }}</span>
                    {{ step.label }}
                </div>
                <span v-if="i < steps.length - 1" class="hidden text-slate-300 sm:inline dark:text-white/20">—</span>
            </template>
        </div>

        <div class="grid gap-5 lg:grid-cols-[1.4fr_1fr]">
            <div class="space-y-5">
                <section class="card overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex size-10 items-center justify-center rounded-xl bg-brand-500/15 text-brand-700 dark:text-brand-300">
                                <Award class="size-5" />
                            </span>
                            <div>
                                <h2 class="font-semibold text-slate-900 dark:text-white">1. Exam & filter</h2>
                                <p class="text-sm text-slate-500">Failed students are excluded from the list</p>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-4 p-5">
                        <label class="block text-sm">
                            <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-200">Exam <span class="text-rose-500">*</span></span>
                            <select v-model="examId" class="input">
                                <option value="">Select exam</option>
                                <option v-for="e in lookups.exams" :key="e.id" :value="e.id">{{ e.label }}</option>
                            </select>
                        </label>

                        <label class="block text-sm">
                            <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-200">Class</span>
                            <select v-model="classId" class="input" :disabled="!examId">
                                <option value="">All classes</option>
                                <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                            </select>
                        </label>

                        <label class="block text-sm">
                            <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-200">Passed students</span>
                            <select v-model="studentId" class="input" :disabled="!passers.length">
                                <option value="">Optional — for printing one</option>
                                <option v-for="p in passers" :key="p.student_id" :value="p.student_id">
                                    {{ p.student_uid }} · {{ p.name }}
                                    <template v-if="p.class_name"> ({{ p.class_name }})</template>
                                    · GPA {{ formatGpa(p.gpa) }}
                                </option>
                            </select>
                        </label>

                        <p v-if="examId && !passers.length" class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800 dark:bg-amber-500/10 dark:text-amber-200">
                            No passed students found for this exam (check marks entry / publish).
                        </p>
                        <p v-else-if="passers.length" class="text-xs text-slate-500">
                            Passed: <strong>{{ passers.length }}</strong> — result auto
                        </p>
                    </div>
                </section>

                <section class="card overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex size-10 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-300">
                                <ImageIcon class="size-5" />
                            </span>
                            <div>
                                <h2 class="font-semibold text-slate-900 dark:text-white">Change background</h2>
                                <p class="text-sm text-slate-500">A4 landscape image — leave empty to use the default design.</p>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-4 p-5">
                        <ImageUpload
                            id="pass_certificate_background"
                            v-model="bgForm.certificate_background"
                            v-model:removed="bgForm.remove_certificate_background"
                            label="Certificate background"
                            hint="PNG / JPG / WebP, max 10 MB. A new upload replaces the previous one."
                            :current-url="background.url"
                            :current-label="background.has_custom ? 'Uploaded background' : 'Default background'"
                            :removable="!!background.has_custom"
                            :error="bgForm.errors.certificate_background"
                            :max-mb="10"
                            landscape
                        />
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-xs text-slate-500">Testimonials use the same background.</p>
                            <button
                                type="button"
                                class="btn btn-primary"
                                :disabled="bgForm.processing || !canSaveBackground"
                                @click="saveBackground"
                            >
                                <LoaderCircle v-if="bgForm.processing" class="size-4 animate-spin" />
                                <Save v-else class="size-4" />
                                Save background
                            </button>
                        </div>
                    </div>
                </section>

                <section class="card overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                        <h2 class="font-semibold text-slate-900 dark:text-white">2. Optional details</h2>
                        <p class="text-sm text-slate-500">GPA auto from marksheet — address/board only here</p>
                    </div>
                    <div class="grid gap-3 p-5 sm:grid-cols-2">
                        <label class="block text-sm">
                            <span class="mb-1 block text-slate-600">Village / town</span>
                            <input v-model="village" type="text" class="input" placeholder="Housing Estate">
                        </label>
                        <label class="block text-sm">
                            <span class="mb-1 block text-slate-600">District</span>
                            <input v-model="district" type="text" class="input" placeholder="Rajshahi">
                        </label>
                        <label class="block text-sm">
                            <span class="mb-1 block text-slate-600">Board</span>
                            <input v-model="board" type="text" class="input" placeholder="Education Board">
                        </label>
                        <label class="block text-sm">
                            <span class="mb-1 block text-slate-600">Exam year</span>
                            <input v-model="year" type="text" class="input" placeholder="2026">
                        </label>
                        <label class="block text-sm sm:col-span-2">
                            <span class="mb-1 block text-slate-600">Reg. year</span>
                            <input v-model="regYear" type="text" class="input" placeholder="2025">
                        </label>
                    </div>
                </section>

                <section v-if="passers.length" class="card overflow-hidden">
                    <div class="border-b border-slate-100 px-5 py-3 dark:border-white/5">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Passed list</h2>
                    </div>
                    <div class="max-h-72 overflow-y-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="sticky top-0 bg-slate-50 text-xs text-slate-500 uppercase dark:bg-white/5">
                                <tr>
                                    <th class="px-4 py-2">Student</th>
                                    <th class="px-4 py-2">Class</th>
                                    <th class="px-4 py-2">GPA</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                                <tr v-for="p in passers" :key="p.student_id">
                                    <td class="px-4 py-2 font-medium">{{ p.name }} <span class="text-slate-400">· {{ p.roll_no ?? '—' }}</span></td>
                                    <td class="px-4 py-2 text-slate-600 dark:text-slate-300">{{ p.class_name || '—' }}</td>
                                    <td class="px-4 py-2 font-semibold text-emerald-700 dark:text-emerald-300">{{ formatGpa(p.gpa) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <aside class="space-y-5 lg:sticky lg:top-4 lg:self-start">
                <section class="card overflow-hidden">
                    <div class="bg-gradient-to-br from-emerald-700 to-brand-900 px-5 py-6 text-white">
                        <p class="text-xs font-semibold tracking-wider text-emerald-100 uppercase">Pass certificates</p>
                        <h3 class="mt-1 text-lg font-bold">{{ selectedExam?.label || 'Select exam' }}</h3>
                        <p class="mt-1 text-sm text-emerald-100/90">
                            {{ passers.length }} passed · Failed excluded
                        </p>
                    </div>
                    <div class="space-y-3 p-5">
                        <div v-if="selectedPasser" class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm dark:border-white/10 dark:bg-white/5">
                            <p class="text-xs font-semibold text-slate-500 uppercase">Selected</p>
                            <p class="mt-1 font-semibold text-slate-900 dark:text-white">{{ selectedPasser.name }}</p>
                            <p class="mt-1 text-slate-600 dark:text-slate-300">GPA {{ formatGpa(selectedPasser.gpa) }} · Passed</p>
                        </div>

                        <a
                            v-if="canPrintOne"
                            :href="oneHref()"
                            target="_blank"
                            class="btn btn-primary flex w-full items-center justify-center gap-2"
                        >
                            <Printer class="size-4" />
                            Print one
                            <ExternalLink class="size-3.5 opacity-70" />
                        </a>
                        <button
                            v-else
                            type="button"
                            disabled
                            class="btn btn-primary flex w-full cursor-not-allowed items-center justify-center gap-2 opacity-50"
                        >
                            <Printer class="size-4" />
                            Print one
                        </button>

                        <a
                            v-if="canPrintAll"
                            :href="allHref()"
                            target="_blank"
                            class="btn btn-secondary flex w-full items-center justify-center gap-2"
                        >
                            <Printer class="size-4" />
                            Print all passed ({{ passers.length }})
                            <ExternalLink class="size-3.5 opacity-70" />
                        </a>
                        <button
                            v-else
                            type="button"
                            disabled
                            class="btn btn-secondary flex w-full cursor-not-allowed items-center justify-center gap-2 opacity-50"
                        >
                            <Printer class="size-4" />
                            Print all passed
                        </button>

                        <p class="text-center text-xs text-slate-500">
                            Roll, registration, GPA, and Passed status fill automatically.
                        </p>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</template>
