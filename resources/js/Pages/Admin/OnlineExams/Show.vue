<script setup>
import { Head, Link } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';

defineProps({
    exam: { type: Object, required: true },
    attempts: { type: Array, required: true },
});
</script>

<template>
    <Head :title="exam.title" />
    <PageHeader :title="exam.title" :subtitle="`${exam.paper} · ${exam.subject} · ${exam.class_name || ''}`">
        <template #actions>
            <Link :href="`/online-exams/${exam.id}/edit`" class="btn btn-secondary">Edit</Link>
            <Link :href="`/marks?exam_id=${exam.paper_id}`" class="btn btn-secondary">Marks</Link>
            <Link href="/print/marksheets" class="btn btn-secondary">Marksheet</Link>
        </template>
    </PageHeader>

    <div class="mb-5 grid gap-3 sm:grid-cols-4">
        <div class="card p-4"><p class="text-xs text-slate-500">Total marks</p><p class="text-xl font-bold">{{ exam.total_marks }}</p></div>
        <div class="card p-4"><p class="text-xs text-slate-500">Duration</p><p class="text-xl font-bold">{{ exam.duration_minutes }} min</p></div>
        <div class="card p-4"><p class="text-xs text-slate-500">Window</p><p class="text-sm font-semibold">{{ exam.starts_at }}</p><p class="text-sm text-slate-500">{{ exam.ends_at }}</p></div>
        <div class="card p-4">
            <p class="text-xs text-slate-500">Marksheet</p>
            <p class="text-sm font-semibold">{{ exam.paper_published ? 'Published to students' : 'Not published yet' }}</p>
            <p class="mt-1 text-xs text-slate-500">Scores are already stored as MCQ marks.</p>
        </div>
    </div>

    <div class="card mb-5 overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs text-slate-500 uppercase dark:border-white/5">
                <tr>
                    <th class="px-4 py-3">Roll</th>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">Score</th>
                    <th class="px-4 py-3">Submitted</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in attempts" :key="row.id">
                    <td class="px-4 py-3">{{ row.roll_no ?? '—' }}</td>
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ row.student }}</p>
                        <p class="text-xs text-slate-400">{{ row.uid }}</p>
                    </td>
                    <td class="px-4 py-3 font-semibold">{{ row.score ?? '—' }}<template v-if="row.total != null"> / {{ row.total }}</template></td>
                    <td class="px-4 py-3 text-slate-500">{{ row.submitted_at || 'In progress' }}</td>
                </tr>
                <tr v-if="!attempts.length">
                    <td colspan="4" class="px-4 py-8 text-center text-slate-500">No one has started yet.</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="card divide-y divide-slate-100 dark:divide-white/5">
        <div v-for="(q, i) in exam.questions" :key="q.id" class="p-4">
            <p class="font-medium text-slate-900 dark:text-white">{{ i + 1 }}. {{ q.question }} <span class="text-xs font-normal text-slate-400">{{ q.mark }} mark</span></p>
            <ul class="mt-2 space-y-1 text-sm">
                <li v-for="option in q.options" :key="option.n" :class="q.answer.includes(option.n) ? 'font-semibold text-emerald-700' : 'text-slate-600'">
                    {{ option.n }}. {{ option.text }}
                </li>
            </ul>
        </div>
    </div>
</template>
