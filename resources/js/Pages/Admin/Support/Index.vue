<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Send } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import PageHeader from '../../../Components/PageHeader.vue';

defineProps({
    licenseStatus: { type: Object, default: () => ({}) },
    tickets: { type: Array, default: () => [] },
    domain: { type: String, default: '' },
    remote: { type: String, default: '' },
});

const form = useForm({
    subject: '',
    message: '',
    priority: 'normal',
});

function submit() {
    form.post('/support', {
        preserveScroll: true,
        onSuccess: () => form.reset('subject', 'message'),
    });
}
</script>

<template>
    <Head title="Support desk" />

    <PageHeader title="Support desk" subtitle="Open tickets with the license provider for this domain." />

    <div class="mb-6 grid gap-3 text-sm text-slate-600 sm:grid-cols-3 dark:text-slate-300">
        <div class="rounded-2xl border border-slate-200/80 bg-white px-4 py-3 dark:border-white/10 dark:bg-white/5">
            <p class="text-xs uppercase tracking-wide text-slate-400">Domain</p>
            <p class="mt-1 font-medium text-slate-900 dark:text-white">{{ domain || '—' }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white px-4 py-3 dark:border-white/10 dark:bg-white/5">
            <p class="text-xs uppercase tracking-wide text-slate-400">License portal</p>
            <a v-if="remote" :href="remote" target="_blank" rel="noopener" class="mt-1 block truncate font-medium text-indigo-600 dark:text-indigo-300">{{ remote }}</a>
            <p v-else class="mt-1">—</p>
        </div>
        <div class="rounded-2xl border border-slate-200/80 bg-white px-4 py-3 dark:border-white/10 dark:bg-white/5">
            <p class="text-xs uppercase tracking-wide text-slate-400">API status</p>
            <p class="mt-1 font-medium text-slate-900 dark:text-white">{{ licenseStatus.status || licenseStatus.message || '—' }}</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 dark:border-white/10 dark:bg-white/5">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">New ticket</h2>
            <form class="mt-4 space-y-3" @submit.prevent="submit">
                <FormField label="Subject" :error="form.errors.subject">
                    <input v-model="form.subject" type="text" class="input" required maxlength="200" />
                </FormField>
                <FormField label="Priority" :error="form.errors.priority">
                    <select v-model="form.priority" class="input">
                        <option value="low">Low</option>
                        <option value="normal">Normal</option>
                        <option value="high">High</option>
                    </select>
                </FormField>
                <FormField label="Message" :error="form.errors.message">
                    <textarea v-model="form.message" class="input min-h-32" required maxlength="10000" />
                </FormField>
                <button type="submit" class="btn-primary inline-flex items-center gap-2" :disabled="form.processing">
                    <Send class="size-4" />
                    Submit ticket
                </button>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-5 dark:border-white/10 dark:bg-white/5">
            <h2 class="text-base font-semibold text-slate-900 dark:text-white">Your tickets</h2>
            <ul v-if="tickets?.length" class="mt-4 divide-y divide-slate-100 dark:divide-white/10">
                <li v-for="t in tickets" :key="t.id || t.ticket_id" class="py-3">
                    <Link :href="`/support/${t.id || t.ticket_id}`" class="block rounded-xl px-2 py-1.5 transition hover:bg-slate-50 dark:hover:bg-white/5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-900 dark:text-white">{{ t.subject || 'Ticket' }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ t.status || 'open' }} · {{ t.priority || 'normal' }}</p>
                            </div>
                            <span class="shrink-0 text-xs text-slate-400">#{{ t.id || t.ticket_id }}</span>
                        </div>
                    </Link>
                </li>
            </ul>
            <p v-else class="mt-4 text-sm text-slate-500">No tickets yet. Create one if you need help from the vendor.</p>
        </section>
    </div>
</template>
