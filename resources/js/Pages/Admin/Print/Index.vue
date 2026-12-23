<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { CreditCard, GraduationCap, IdCard, Printer, Users } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({ lookups: { type: Object, required: true } });

const mode = ref('student');
const classId = ref('');
const sectionId = ref('');
const studentId = ref('');

const sections = computed(() =>
    (props.lookups.sections ?? []).filter((s) => !classId.value || Number(s.parent) === Number(classId.value)),
);

const filteredStudents = computed(() => {
    let list = props.lookups.students ?? [];
    if (classId.value) {
        list = list.filter((s) => String(s.class_id ?? '') === String(classId.value));
    }
    if (sectionId.value) {
        list = list.filter((s) => String(s.section_id ?? '') === String(sectionId.value));
    }
    return list;
});

const selectedStudent = computed(() =>
    filteredStudents.value.find((s) => String(s.id) === String(studentId.value)) || null,
);

const selectedClass = computed(() =>
    (props.lookups.classes ?? []).find((c) => String(c.id) === String(classId.value)) || null,
);

const selectedSection = computed(() =>
    sections.value.find((s) => String(s.id) === String(sectionId.value)) || null,
);

const scopeLabel = computed(() => {
    if (mode.value === 'staff') return 'All staff / teachers';
    if (selectedStudent.value) {
        const parts = selectedStudent.value.label.split(' · ');
        return parts.length > 1 ? parts.slice(1).join(' · ') : selectedStudent.value.label;
    }
    if (selectedClass.value) {
        const section = selectedSection.value?.short ? ` · ${selectedSection.value.short}` : '';
        const count = filteredStudents.value.length;
        return `${selectedClass.value.label}${section} · all (${count})`;
    }
    return 'Select class';
});

const canPrintOne = computed(() =>
    mode.value === 'student' && !!studentId.value && studentId.value !== 'all',
);

const canPrintAll = computed(() =>
    mode.value === 'student' && !!classId.value && filteredStudents.value.length > 0,
);

const ready = computed(() => {
    if (mode.value === 'staff') return true;
    return canPrintOne.value || canPrintAll.value;
});

const steps = computed(() => [
    { n: 1, label: 'Type', done: !!mode.value },
    { n: 2, label: 'Selection', done: mode.value === 'staff' || !!classId.value },
    { n: 3, label: 'Print', done: ready.value },
]);

function studentHref(oneId = null) {
    const q = new URLSearchParams();
    if (oneId) {
        q.set('student_id', oneId);
    } else {
        if (classId.value) q.set('class_id', classId.value);
        if (sectionId.value) q.set('section_id', sectionId.value);
    }
    const qs = q.toString();
    return `/print/id-cards${qs ? `?${qs}` : ''}`;
}

const staffHref = '/print/teacher-cards';

watch(classId, () => {
    sectionId.value = '';
    studentId.value = '';
});

watch(sectionId, () => {
    studentId.value = '';
});

watch(mode, () => {
    studentId.value = '';
    classId.value = '';
    sectionId.value = '';
});
</script>

<template>
    <Head title="ID Card" />
    <PageHeader title="ID Card Generate" subtitle="Pick class → section → student, then open one or all ID cards.">
        <template #actions>
            <Link href="/cards/validity" class="btn btn-secondary">Card validity</Link>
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

        <div class="grid gap-5 lg:grid-cols-[1.45fr_1fr]">
            <div class="space-y-5">
                <section class="card overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex size-10 items-center justify-center rounded-xl bg-brand-500/15 text-brand-700 dark:text-brand-300">
                                <IdCard class="size-5" />
                            </span>
                            <div>
                                <h2 class="font-semibold text-slate-900 dark:text-white">1. Card type</h2>
                                <p class="text-sm text-slate-500">Choose student or staff ID</p>
                            </div>
                        </div>
                    </div>
                    <div class="grid gap-3 p-5 sm:grid-cols-2">
                        <button
                            type="button"
                            class="rounded-2xl border px-4 py-4 text-left transition"
                            :class="mode === 'student'
                                ? 'border-brand-500 bg-brand-500/10 text-brand-900 ring-1 ring-brand-500/40 dark:text-brand-100'
                                : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 dark:border-white/10 dark:bg-transparent dark:text-slate-300'"
                            @click="mode = 'student'"
                        >
                            <span class="mb-2 inline-flex size-9 items-center justify-center rounded-xl bg-white/80 dark:bg-white/10">
                                <GraduationCap class="size-4" />
                            </span>
                            <span class="block font-semibold">Student ID</span>
                            <span class="mt-0.5 block text-xs opacity-80">One student or whole class</span>
                        </button>
                        <button
                            type="button"
                            class="rounded-2xl border px-4 py-4 text-left transition"
                            :class="mode === 'staff'
                                ? 'border-brand-500 bg-brand-500/10 text-brand-900 ring-1 ring-brand-500/40 dark:text-brand-100'
                                : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 dark:border-white/10 dark:bg-transparent dark:text-slate-300'"
                            @click="mode = 'staff'"
                        >
                            <span class="mb-2 inline-flex size-9 items-center justify-center rounded-xl bg-white/80 dark:bg-white/10">
                                <Users class="size-4" />
                            </span>
                            <span class="block font-semibold">Staff ID</span>
                            <span class="mt-0.5 block text-xs opacity-80">Teachers and employees</span>
                        </button>
                    </div>
                </section>

                <section v-if="mode === 'student'" class="card overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex size-10 items-center justify-center rounded-xl bg-brand-500/15 text-brand-700 dark:text-brand-300">
                                <CreditCard class="size-5" />
                            </span>
                            <div>
                                <h2 class="font-semibold text-slate-900 dark:text-white">2. Selection</h2>
                                <p class="text-sm text-slate-500">Class first, then section, then student</p>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-4 p-5">
                        <label class="block text-sm">
                            <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-200">Class <span class="text-rose-500">*</span></span>
                            <select v-model="classId" class="input">
                                <option value="">Select class</option>
                                <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                            </select>
                        </label>

                        <label class="block text-sm">
                            <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-200">Section</span>
                            <select v-model="sectionId" class="input" :disabled="!classId">
                                <option value="">All sections</option>
                                <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.short }}</option>
                            </select>
                        </label>

                        <label class="block text-sm">
                            <span class="mb-1.5 block font-medium text-slate-700 dark:text-slate-200">Student</span>
                            <select v-model="studentId" class="input" :disabled="!classId">
                                <option value="">Optional — select for one student</option>
                                <option v-for="s in filteredStudents" :key="s.id" :value="s.id">{{ s.label }}</option>
                            </select>
                        </label>

                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Select one student for <strong>Print one</strong>, or pick class/section for <strong>Print all</strong>.
                        </p>
                    </div>
                </section>

                <section v-else class="card overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                        <div class="flex items-center gap-3">
                            <span class="inline-flex size-10 items-center justify-center rounded-xl bg-brand-500/15 text-brand-700 dark:text-brand-300">
                                <Users class="size-5" />
                            </span>
                            <div>
                                <h2 class="font-semibold text-slate-900 dark:text-white">2. Staff cards</h2>
                                <p class="text-sm text-slate-500">Cards for active teachers and staff</p>
                            </div>
                        </div>
                    </div>
                    <div class="p-5">
                        <p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                            All staff cards open together in the same design as student ID cards.
                        </p>
                    </div>
                </section>
            </div>

            <aside class="space-y-5">
                <section class="card overflow-hidden lg:sticky lg:top-24">
                    <div class="border-b border-slate-100 bg-linear-to-br from-brand-500/15 via-violet-500/5 to-transparent px-5 py-5 dark:border-white/5">
                        <p class="text-xs font-semibold tracking-wider text-brand-700 uppercase dark:text-brand-300">Preview scope</p>
                        <h3 class="mt-2 text-lg font-semibold text-slate-900 dark:text-white">{{ scopeLabel }}</h3>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ mode === 'staff' ? 'Teacher / Staff ID cards' : 'Student ID cards' }}
                        </p>
                    </div>
                    <div class="space-y-3 p-5">
                        <template v-if="mode === 'student'">
                            <a
                                v-if="canPrintOne"
                                :href="studentHref(studentId)"
                                target="_blank"
                                class="btn btn-primary flex w-full items-center justify-center gap-2"
                            >
                                <Printer class="size-4" />
                                Print one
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
                                :href="studentHref()"
                                target="_blank"
                                class="btn btn-secondary flex w-full items-center justify-center gap-2"
                            >
                                <Printer class="size-4" />
                                Print all ({{ filteredStudents.length }})
                            </a>
                            <button
                                v-else
                                type="button"
                                disabled
                                class="btn btn-secondary flex w-full cursor-not-allowed items-center justify-center gap-2 opacity-50"
                            >
                                <Printer class="size-4" />
                                Print all
                            </button>
                        </template>
                        <a
                            v-else
                            :href="staffHref"
                            target="_blank"
                            class="btn btn-primary flex w-full items-center justify-center gap-2"
                        >
                            <Printer class="size-4" />
                            Print staff
                        </a>
                    </div>
                </section>
            </aside>
        </div>
    </div>
</template>
