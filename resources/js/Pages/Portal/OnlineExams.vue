<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PortalShell from '../../Components/PortalShell.vue';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    exams: { type: Array, default: () => [] },
});

const label = {
    upcoming: 'এখনো শুরু হয়নি',
    open: 'পরীক্ষা দিন',
    submitted: 'জমা হয়েছে',
    closed: 'সময় শেষ',
};

function href(id) {
    return props.selected ? `/portal/online-exams/${id}?student_id=${props.selected}` : `/portal/online-exams/${id}`;
}
</script>

<template>
    <Head title="অনলাইন পরীক্ষা" />
    <PortalShell title="অনলাইন পরীক্ষা" subtitle="পোর্টাল থেকে MCQ পরীক্ষা দিন। নম্বর মার্কশিটে যোগ হবে।" :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="space-y-3">
            <Link
                v-for="exam in exams"
                :key="exam.id"
                :href="href(exam.id)"
                class="block rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="font-semibold text-slate-900 dark:text-white">{{ exam.title }}</p>
                        <p class="mt-0.5 text-sm text-slate-500">{{ exam.subject }} · {{ exam.paper }}</p>
                        <p class="mt-1 text-xs text-slate-400">{{ exam.starts_at }} – {{ exam.ends_at }} · {{ exam.duration_minutes }} মিনিট · {{ exam.total_marks }} নম্বর</p>
                    </div>
                    <span class="shrink-0 rounded-full bg-sky-500/10 px-2.5 py-1 text-xs font-semibold text-sky-700">{{ label[exam.status] }}</span>
                </div>
                <p v-if="exam.status === 'submitted'" class="mt-2 text-sm font-semibold text-emerald-700">নম্বর {{ exam.score }} / {{ exam.total }}</p>
            </Link>
            <p v-if="!exams.length" class="rounded-2xl bg-white p-8 text-center text-sm text-slate-400 shadow-sm ring-1 ring-slate-200/80">এই মুহূর্তে কোনো অনলাইন পরীক্ষা নেই।</p>
        </div>
    </PortalShell>
</template>
