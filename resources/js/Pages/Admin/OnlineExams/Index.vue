<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';

defineProps({
    exams: { type: Array, required: true },
});

function remove(id) {
    if (confirm('Delete this online exam? Marks already saved on the marksheet will stay.')) {
        router.delete(`/online-exams/${id}`);
    }
}
</script>

<template>
    <Head title="Online MCQ exam" />
    <PageHeader title="Online MCQ exam" subtitle="Students sit this from their portal. The score is saved as the MCQ mark on the marksheet.">
        <template #actions>
            <Link href="/online-exams/create" class="btn btn-primary">New exam</Link>
            <Link href="/question-bank" class="btn btn-secondary">Question bank</Link>
        </template>
    </PageHeader>

    <div v-if="!exams.length" class="card p-8 text-center text-sm text-slate-500">No online exams yet.</div>

    <div v-else class="card overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs text-slate-500 uppercase dark:border-white/5">
                <tr>
                    <th class="px-4 py-3">Exam</th>
                    <th class="px-4 py-3">Class</th>
                    <th class="px-4 py-3">Window</th>
                    <th class="px-4 py-3">Marks</th>
                    <th class="px-4 py-3">Sat</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="exam in exams" :key="exam.id">
                    <td class="px-4 py-3">
                        <p class="font-semibold text-slate-900 dark:text-white">{{ exam.title }}</p>
                        <p class="text-xs text-slate-500">{{ exam.paper }} · {{ exam.subject }}</p>
                    </td>
                    <td class="px-4 py-3">{{ exam.class_name }}<template v-if="exam.section_name"> · {{ exam.section_name }}</template></td>
                    <td class="px-4 py-3 text-xs text-slate-500">{{ exam.starts_at }}<br>{{ exam.ends_at }}<br>{{ exam.duration_minutes }} min</td>
                    <td class="px-4 py-3">{{ exam.total_marks }} <span class="text-xs text-slate-400">({{ exam.questions_count }})</span></td>
                    <td class="px-4 py-3">{{ exam.attempts_count }}</td>
                    <td class="px-4 py-3">
                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold" :class="exam.is_published ? 'bg-emerald-500/15 text-emerald-700' : 'bg-slate-100 text-slate-500'">
                            {{ exam.is_published ? 'Published' : 'Draft' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <Link :href="`/online-exams/${exam.id}`" class="text-sm font-semibold text-brand-600">Results</Link>
                        <Link :href="`/online-exams/${exam.id}/edit`" class="ml-3 text-sm font-semibold text-slate-600">Edit</Link>
                        <button type="button" class="ml-3 text-sm font-semibold text-rose-600" @click="remove(exam.id)">Delete</button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
