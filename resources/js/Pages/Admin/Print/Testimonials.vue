<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ExternalLink, FileBadge, GraduationCap, Printer, Settings2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({ lookups: { type: Object, required: true } });

const certStudent = ref('');
const certClassId = ref('');
const certExamId = ref('');
const certExamName = ref('');
const certExamKind = ref('school');
const certVillage = ref('');
const certDistrict = ref('');
const certBoard = ref('');
const certExamRoll = ref('');
const certRegistrationNo = ref('');
const certRegYear = ref('');
const certYear = ref('');
const certGpa = ref('');
const certGrade = ref('');

const filteredStudents = computed(() => {
    let list = props.lookups.students ?? [];
    if (certClassId.value) {
        list = list.filter((s) => String(s.class_id ?? '') === String(certClassId.value));
    }
    return list;
});

const selectedCertStudent = computed(() =>
    filteredStudents.value.find((s) => String(s.id) === String(certStudent.value)) || null,
);

const selectedCertExam = computed(() =>
    props.lookups.exams.find((e) => String(e.id) === String(certExamId.value)) || null,
);

const selectedClass = computed(() =>
    (props.lookups.classes ?? []).find((c) => String(c.id) === String(certClassId.value)) || null,
);

const effectiveExamKind = computed(() => {
    if (selectedCertExam.value?.kind === 'board') return 'board';
    if (selectedCertExam.value?.kind === 'school') return 'school';
    return certExamKind.value === 'board' ? 'board' : 'school';
});

const isBoardExam = computed(() => effectiveExamKind.value === 'board');

const studentShortName = computed(() => {
    const label = selectedCertStudent.value?.label || '';
    const parts = label.split(' · ');
    return parts.length > 1 ? parts.slice(1).join(' · ') : label;
});

const examStudentCount = computed(() => {
    let list = props.lookups.students ?? [];
    const sessionId = selectedCertExam.value?.session_id;
    if (sessionId) {
        list = list.filter((s) => String(s.session_id ?? '') === String(sessionId));
    }
    if (certClassId.value) {
        list = list.filter((s) => String(s.class_id ?? '') === String(certClassId.value));
    }
    return list.length;
});

const canPrintOne = computed(() => !!certStudent.value);
const canPrintAll = computed(() => !!certExamId.value && examStudentCount.value > 0);

const steps = computed(() => [
    { n: 1, label: 'Exam', done: !!(certExamId.value || certExamName.value.trim()) },
    { n: 2, label: 'Selection', done: canPrintOne.value || canPrintAll.value },
    { n: 3, label: 'Details', done: !!(certGpa.value || certExamRoll.value || certRegistrationNo.value || certVillage.value) },
    { n: 4, label: 'Print', done: canPrintOne.value || canPrintAll.value },
]);

function applyRollAndRegistration() {
    const student = selectedCertStudent.value;
    if (!student) return;

    if (isBoardExam.value) {
        certExamRoll.value = '';
        certRegistrationNo.value = '';
        return;
    }

    certExamRoll.value = String(student.roll_no ?? '').trim();
    certRegistrationNo.value = String(student.student_uid ?? '').trim();
}

watch(certExamId, (id) => {
    if (!id) return;
    const exam = props.lookups.exams.find((e) => String(e.id) === String(id));
    if (exam?.label) certExamName.value = exam.label;
    if (exam?.kind === 'board' || exam?.kind === 'school') {
        certExamKind.value = exam.kind;
    }
    applyRollAndRegistration();
});

watch(certClassId, () => {
    certStudent.value = '';
});

watch(certStudent, () => applyRollAndRegistration());
watch(certExamKind, () => {
    if (!certExamId.value) applyRollAndRegistration();
});

function sharedQuery(kind) {
    const q = new URLSearchParams({ kind });
    const fields = {
        exam_name: certExamName.value,
        village: certVillage.value,
        district: certDistrict.value,
        board: certBoard.value,
        exam_roll: certExamRoll.value,
        registration_no: certRegistrationNo.value,
        reg_year: certRegYear.value,
        year: certYear.value,
        gpa: certGpa.value,
        grade: certGrade.value,
    };
    Object.entries(fields).forEach(([key, value]) => {
        const v = String(value ?? '').trim();
        if (v) q.set(key, v);
    });
    return q;
}

function certHref(kind) {
    if (!certStudent.value) return '#';
    return `/print/certificates/${certStudent.value}?${sharedQuery(kind).toString()}`;
}

function batchHref(kind) {
    if (!certExamId.value) return '#';
    const q = sharedQuery(kind);
    q.set('exam_id', certExamId.value);
    if (certClassId.value) q.set('class_id', certClassId.value);
    // Per-student roll/reg/gpa come from each student / marksheet in batch.
    q.delete('exam_roll');
    q.delete('registration_no');
    return `/print/certificates-batch?${q.toString()}`;
}

const scopeLabel = computed(() => {
    if (selectedCertStudent.value) return studentShortName.value;
    if (selectedCertExam.value) {
        const cls = selectedClass.value ? ` · ${selectedClass.value.label}` : ' · all classes';
        return `${selectedCertExam.value.label}${cls} (${examStudentCount.value})`;
    }
    return 'Select an exam or student';
});
</script>

<template>
    <Head title="Testimonials" />
    <PageHeader
        title="Generate testimonials"
        subtitle="Print one student, or all students in an exam across classes."
    >
        <template #actions>
            <Link href="/settings/testimonial" class="btn btn-secondary">
                <Settings2 class="size-4" />
                Settings
            </Link>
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
                                <GraduationCap class="size-5" />
                            </span>
                            <div>
                                <h2 class="font-semibold text-slate-900 dark:text-white">1. Exam & selection</h2>
                                <p class="text-sm text-slate-500">Exam → class → student</p>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-4 p-5">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="block text-sm">
                                <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-200">Exam <span class="text-rose-500">*</span></span>
                                <select v-model="certExamId" class="input">
                                    <option value="">Select exam</option>
                                    <option v-for="e in lookups.exams" :key="e.id" :value="e.id">
                                        {{ e.label }} · {{ e.kind === 'board' ? 'Board' : 'School' }}
                                    </option>
                                </select>
                            </label>
                            <label class="block text-sm">
                                <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-200">Exam name</span>
                                <input
                                    v-model="certExamName"
                                    type="text"
                                    class="input"
                                    placeholder="Type manually if missing"
                                >
                            </label>
                        </div>

                        <label v-if="!certExamId" class="block text-sm">
                            <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-200">Exam kind</span>
                            <div class="grid gap-2 sm:grid-cols-2">
                                <button
                                    type="button"
                                    class="rounded-xl border px-4 py-3 text-left text-sm transition"
                                    :class="certExamKind === 'school'
                                        ? 'border-brand-500 bg-brand-500/10 text-brand-900 ring-1 ring-brand-500/40 dark:text-brand-100'
                                        : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 dark:border-white/10 dark:bg-transparent dark:text-slate-300'"
                                    @click="certExamKind = 'school'"
                                >
                                    <span class="block font-semibold">School exam</span>
                                    <span class="mt-0.5 block text-xs opacity-80">Roll & registration auto</span>
                                </button>
                                <button
                                    type="button"
                                    class="rounded-xl border px-4 py-3 text-left text-sm transition"
                                    :class="certExamKind === 'board'
                                        ? 'border-brand-500 bg-brand-500/10 text-brand-900 ring-1 ring-brand-500/40 dark:text-brand-100'
                                        : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 dark:border-white/10 dark:bg-transparent dark:text-slate-300'"
                                    @click="certExamKind = 'board'"
                                >
                                    <span class="block font-semibold">Board exam</span>
                                    <span class="mt-0.5 block text-xs opacity-80">Roll & registration manual</span>
                                </button>
                            </div>
                        </label>
                        <p v-else class="rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 dark:bg-white/5 dark:text-slate-300">
                            Selected exam:
                            <strong>{{ selectedCertExam?.label }}</strong>
                            · {{ isBoardExam ? 'Board' : 'School' }}
                        </p>

                        <label class="block text-sm">
                            <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-200">Class</span>
                            <select v-model="certClassId" class="input">
                                <option value="">All classes</option>
                                <option v-for="c in lookups.classes || []" :key="c.id" :value="c.id">{{ c.label }}</option>
                            </select>
                        </label>

                        <label class="block text-sm">
                            <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-200">Student</span>
                            <select v-model="certStudent" class="input">
                                <option value="">Optional — for printing one</option>
                                <option v-for="s in filteredStudents" :key="s.id" :value="s.id">{{ s.label }}</option>
                            </select>
                        </label>
                    </div>
                </section>

                <section class="card overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex size-10 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-300">
                                <FileBadge class="size-5" />
                            </span>
                            <div>
                                <h2 class="font-semibold text-slate-900 dark:text-white">2. Certificate details</h2>
                                <p class="text-sm text-slate-500">Optional — batch GPA comes from marksheet</p>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-5 p-5">
                        <div>
                            <p class="mb-3 text-xs font-semibold tracking-wide text-slate-500 uppercase">Address & board</p>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <label class="block text-sm">
                                    <span class="mb-1 block text-slate-600">Village / town</span>
                                    <input v-model="certVillage" type="text" class="input" placeholder="Housing Estate">
                                </label>
                                <label class="block text-sm">
                                    <span class="mb-1 block text-slate-600">District</span>
                                    <input v-model="certDistrict" type="text" class="input" placeholder="Rajshahi">
                                </label>
                                <label class="block text-sm">
                                    <span class="mb-1 block text-slate-600">Board</span>
                                    <input v-model="certBoard" type="text" class="input" placeholder="Education Board">
                                </label>
                            </div>
                        </div>

                        <div>
                            <p class="mb-3 text-xs font-semibold tracking-wide text-slate-500 uppercase">Roll & registration</p>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <label class="block text-sm">
                                    <span class="mb-1 block text-slate-600">{{ isBoardExam ? 'Board Roll' : 'Roll No.' }}</span>
                                    <input
                                        v-model="certExamRoll"
                                        type="text"
                                        class="input"
                                        :placeholder="isBoardExam ? 'Board roll' : 'Auto / one'"
                                    >
                                </label>
                                <label class="block text-sm">
                                    <span class="mb-1 block text-slate-600">{{ isBoardExam ? 'Board Reg. No.' : 'Registration No.' }}</span>
                                    <input
                                        v-model="certRegistrationNo"
                                        type="text"
                                        class="input"
                                        :placeholder="isBoardExam ? 'Board reg.' : 'Auto / one'"
                                    >
                                </label>
                                <label class="block text-sm">
                                    <span class="mb-1 block text-slate-600">Reg. year</span>
                                    <input v-model="certRegYear" type="text" class="input" placeholder="2024">
                                </label>
                            </div>
                        </div>

                        <div>
                            <p class="mb-3 text-xs font-semibold tracking-wide text-slate-500 uppercase">Result</p>
                            <div class="grid gap-3 sm:grid-cols-3">
                                <label class="block text-sm">
                                    <span class="mb-1 block text-slate-600">Exam year</span>
                                    <input v-model="certYear" type="text" class="input" placeholder="2025">
                                </label>
                                <label class="block text-sm">
                                    <span class="mb-1 block text-slate-600">GPA</span>
                                    <input v-model="certGpa" type="text" class="input" placeholder="5.00 / auto batch">
                                </label>
                                <label class="block text-sm">
                                    <span class="mb-1 block text-slate-600">Letter grade</span>
                                    <input v-model="certGrade" type="text" class="input" placeholder="A+">
                                </label>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="space-y-5 lg:sticky lg:top-4 lg:self-start">
                <section class="card overflow-hidden">
                    <div class="bg-gradient-to-br from-brand-700 to-brand-900 px-5 py-6 text-white">
                        <p class="text-xs font-semibold tracking-wider text-brand-100 uppercase">Preview</p>
                        <h3 class="mt-1 text-lg font-bold">{{ scopeLabel }}</h3>
                        <p class="mt-1 text-sm text-brand-100/90">A4 Landscape · Print ready</p>
                    </div>
                    <div class="space-y-3 p-5">
                        <a
                            v-if="canPrintOne"
                            :href="certHref('character')"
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
                            :href="batchHref('character')"
                            target="_blank"
                            class="btn btn-secondary flex w-full items-center justify-center gap-2"
                        >
                            <Printer class="size-4" />
                            All in exam ({{ examStudentCount }})
                            <ExternalLink class="size-3.5 opacity-70" />
                        </a>
                        <button
                            v-else
                            type="button"
                            disabled
                            class="btn btn-secondary flex w-full cursor-not-allowed items-center justify-center gap-2 opacity-50"
                        >
                            <Printer class="size-4" />
                            All in exam
                        </button>

                        <a
                            v-if="canPrintOne"
                            :href="certHref('tc')"
                            target="_blank"
                            class="btn btn-ghost flex w-full items-center justify-center gap-2"
                        >
                            Transfer Certificate (one)
                        </a>

                        <p class="text-center text-xs text-slate-500">
                            One = select student · All = exam (+ optional class)
                        </p>
                    </div>
                </section>

                <section class="rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-600 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-300">
                    <p class="font-semibold text-slate-900 dark:text-white">Tips</p>
                    <ul class="mt-2 list-disc space-y-1 pl-4 text-xs leading-relaxed">
                        <li>In batch print, each student's roll/ID and GPA fill automatically.</li>
                        <li>Selecting a class limits to that class; leave empty for all classes.</li>
                        <li>Print opens in a new tab — use Ctrl+P to print.</li>
                    </ul>
                </section>
            </aside>
        </div>
    </div>
</template>
