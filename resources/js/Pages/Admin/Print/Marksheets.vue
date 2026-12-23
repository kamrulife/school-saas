<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ExternalLink, Printer, Settings2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({ lookups: { type: Object, required: true } });

const examId = ref('');
const classId = ref('');
const studentId = ref('');

const students = computed(() => {
    const list = props.lookups.students ?? [];
    if (!classId.value) return list;
    return list.filter((s) => String(s.class_id ?? '') === String(classId.value));
});

const marksheetHref = computed(() => {
    if (!examId.value || !studentId.value) return '';
    return `/results/${examId.value}/${studentId.value}`;
});
</script>

<template>
    <Head title="Marksheet Generate" />
    <PageHeader title="Marksheet Generate" subtitle="Choose exam and student to open and print marksheets.">
        <template #actions>
            <Link href="/settings/marksheet" class="btn btn-secondary">
                <Settings2 class="size-4" />
                Marksheet settings
            </Link>
        </template>
    </PageHeader>

    <section class="card mx-auto max-w-xl space-y-4 p-5 sm:p-6">
        <div class="space-y-1">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-200">Exam</label>
            <select v-model="examId" class="input">
                <option value="">Select exam</option>
                <option v-for="e in lookups.exams" :key="e.id" :value="e.id">{{ e.label }}</option>
            </select>
        </div>

        <div class="space-y-1">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-200">Class (optional)</label>
            <select v-model="classId" class="input" @change="studentId = ''">
                <option value="">All classes</option>
                <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
            </select>
        </div>

        <div class="space-y-1">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-200">Student</label>
            <select v-model="studentId" class="input">
                <option value="">Select student</option>
                <option v-for="s in students" :key="s.id" :value="s.id">{{ s.label }}</option>
            </select>
        </div>

        <div class="flex flex-wrap gap-2 pt-1">
            <a
                v-if="marksheetHref"
                :href="marksheetHref"
                target="_blank"
                class="btn btn-primary"
            >
                <Printer class="size-4" />
                Open marksheet
            </a>
            <span v-else class="btn btn-primary pointer-events-none opacity-50">
                <Printer class="size-4" />
                Open marksheet
            </span>
            <a
                v-if="marksheetHref"
                :href="marksheetHref"
                target="_blank"
                class="btn btn-secondary"
            >
                <ExternalLink class="size-4" />
                New tab
            </a>
        </div>

        <p class="text-xs text-slate-500 dark:text-slate-400">
            Marksheets open only for published exams.
        </p>
    </section>
</template>
