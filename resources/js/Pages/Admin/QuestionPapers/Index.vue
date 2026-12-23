<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ExternalLink, FilePlus2, Printer, Trash2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';

defineProps({
    papers: { type: Array, required: true },
});

function destroy(id, title) {
    if (!confirm(`Delete "${title}"?`)) return;
    router.delete(`/question-papers/${id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Question papers" />
    <PageHeader
        title="Question papers"
        subtitle="Pick questions from the bank to build and print papers."
    >
        <template #actions>
            <Link href="/question-bank" class="btn btn-secondary">Question bank</Link>
            <Link href="/question-papers/create" class="btn btn-primary">
                <FilePlus2 class="size-4" />
                New question paper
            </Link>
        </template>
    </PageHeader>

    <div v-if="!papers.length" class="card p-8 text-center text-sm text-slate-500">
        No question papers yet.
        <Link href="/question-papers/create" class="mt-3 inline-flex font-semibold text-brand-700 hover:underline dark:text-brand-300">
            Create from question bank →
        </Link>
    </div>

    <div v-else class="card overflow-hidden">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase dark:bg-white/5">
                <tr>
                    <th class="px-4 py-3">Paper</th>
                    <th class="px-4 py-3">Class / subject</th>
                    <th class="px-4 py-3">Marks</th>
                    <th class="px-4 py-3">Questions</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="p in papers" :key="p.id">
                    <td class="px-4 py-3">
                        <p class="font-semibold text-slate-900 dark:text-white">{{ p.title }}</p>
                        <p class="text-xs text-slate-500">
                            <template v-if="p.exam">{{ p.exam }} · </template>{{ p.created_at }}
                        </p>
                    </td>
                    <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                        {{ p.class_name || '—' }}
                        <template v-if="p.subject"> / {{ p.subject }}</template>
                    </td>
                    <td class="px-4 py-3">{{ p.full_marks }}</td>
                    <td class="px-4 py-3">{{ p.question_count }}</td>
                    <td class="px-4 py-3">
                        <div class="flex flex-wrap justify-end gap-2">
                            <a :href="`/print/question-papers/${p.id}`" target="_blank" class="btn btn-primary btn-sm">
                                <Printer class="size-3.5" />
                                Print
                                <ExternalLink class="size-3 opacity-70" />
                            </a>
                            <a :href="`/print/question-papers/${p.id}?answers=1`" target="_blank" class="btn btn-secondary btn-sm">
                                With answers
                            </a>
                            <button type="button" class="btn btn-ghost btn-sm text-rose-600" @click="destroy(p.id, p.title)">
                                <Trash2 class="size-3.5" />
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
