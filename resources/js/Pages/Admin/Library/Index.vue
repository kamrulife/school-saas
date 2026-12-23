<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { BookMarked, BookOpen, RotateCcw } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatDate, formatMoney } from '../../../Utils/format';

defineProps({
    stats: { type: Array, required: true },
    overdue: { type: Array, required: true },
    recent: { type: Array, required: true },
    fine_per_day: { type: Number, required: true },
});
</script>

<template>
    <Head title="Library" />
    <PageHeader title="Library" subtitle="Catalogue, issue, return and overdue tracking for the school library.">
        <template #actions>
            <Link href="/library/books" class="btn btn-secondary"><BookOpen class="size-4" /> Books</Link>
            <Link href="/library/issues" class="btn btn-primary"><BookMarked class="size-4" /> Issue & return</Link>
        </template>
    </PageHeader>

    <section class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
        <div v-for="s in stats" :key="s.label" class="card p-4">
            <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">{{ s.label }}</p>
            <p class="mt-1 text-xl font-bold text-slate-900 dark:text-white">
                {{ s.money ? formatMoney(s.value, true) : s.value }}
            </p>
        </div>
    </section>

    <p class="mb-4 text-xs text-slate-500">Default late fine: {{ formatMoney(fine_per_day, true) }} per overdue day (editable when returning).</p>

    <div class="grid gap-4 lg:grid-cols-2">
        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/5">
                <div>
                    <h2 class="font-semibold text-slate-900 dark:text-white">Overdue</h2>
                    <p class="text-xs text-slate-500">Open issues past due date.</p>
                </div>
                <Link href="/library/issues?status=overdue" class="text-sm font-medium text-brand-600">View all</Link>
            </div>
            <ul class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="row in overdue" :key="row.id" class="px-5 py-3 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="font-medium">{{ row.book }}</p>
                            <p class="text-xs text-slate-500">{{ row.student }} · {{ row.student_uid }}</p>
                        </div>
                        <p class="shrink-0 text-xs font-semibold text-rose-600">Due {{ formatDate(row.due_on) }}</p>
                    </div>
                </li>
                <li v-if="!overdue.length" class="px-5 py-10 text-center text-sm text-slate-400">No overdue books.</li>
            </ul>
        </section>

        <section class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/5">
                <div>
                    <h2 class="font-semibold text-slate-900 dark:text-white">Recent activity</h2>
                    <p class="text-xs text-slate-500">Latest issues and returns.</p>
                </div>
                <Link href="/library/issues?status=all" class="text-sm font-medium text-brand-600"><RotateCcw class="mr-1 inline size-3.5" />History</Link>
            </div>
            <ul class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="row in recent" :key="row.id" class="flex items-center justify-between gap-3 px-5 py-3 text-sm">
                    <div>
                        <p class="font-medium">{{ row.book }}</p>
                        <p class="text-xs text-slate-500">{{ row.student }} · {{ formatDate(row.issued_on) }}</p>
                    </div>
                    <span
                        class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase"
                        :class="{
                            'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-200': row.status === 'open',
                            'bg-rose-100 text-rose-700 dark:bg-rose-500/15 dark:text-rose-200': row.status === 'overdue',
                            'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-200': row.status === 'returned',
                        }"
                    >{{ row.status }}</span>
                </li>
                <li v-if="!recent.length" class="px-5 py-10 text-center text-sm text-slate-400">No issues yet.</li>
            </ul>
        </section>
    </div>
</template>
