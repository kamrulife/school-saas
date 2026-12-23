<script setup>
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ArrowLeft, Send } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    ticket: { type: Object, default: () => ({}) },
    domain: { type: String, default: '' },
});

const id = props.ticket?.id || props.ticket?.ticket_id;
const messages = props.ticket?.messages || props.ticket?.replies || [];

const form = useForm({ message: '' });

function reply() {
    form.post(`/support/${id}/reply`, {
        preserveScroll: true,
        onSuccess: () => form.reset('message'),
    });
}

function closeTicket() {
    router.post(`/support/${id}/close`);
}
</script>

<template>
    <Head :title="ticket.subject || 'Support ticket'" />

    <PageHeader :title="ticket.subject || 'Support ticket'" :subtitle="`Domain ${domain}`">
        <template #actions>
            <Link href="/support" class="btn-secondary inline-flex items-center gap-2">
                <ArrowLeft class="size-4" /> Back
            </Link>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ ticket.status || 'open' }}</span>
        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-slate-700 dark:bg-white/10 dark:text-slate-200">{{ ticket.priority || 'normal' }}</span>
        <button
            v-if="(ticket.status || 'open') !== 'closed'"
            type="button"
            class="btn-secondary ml-auto"
            @click="closeTicket"
        >
            Close ticket
        </button>
    </div>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 dark:border-white/10 dark:bg-white/5">
        <div v-if="messages?.length" class="space-y-3">
            <article
                v-for="(m, i) in messages"
                :key="m.id || i"
                class="rounded-xl border border-slate-100 px-4 py-3 dark:border-white/10"
            >
                <p class="text-xs text-slate-400">{{ m.author || m.name || m.from || 'Message' }} · {{ m.created_at || m.date || '' }}</p>
                <p class="mt-1 whitespace-pre-wrap text-sm text-slate-800 dark:text-slate-100">{{ m.message || m.body || m.content }}</p>
            </article>
        </div>
        <p v-else class="whitespace-pre-wrap text-sm text-slate-700 dark:text-slate-200">{{ ticket.message || ticket.body || 'No messages.' }}</p>

        <form v-if="(ticket.status || 'open') !== 'closed'" class="mt-5 space-y-3 border-t border-slate-100 pt-5 dark:border-white/10" @submit.prevent="reply">
            <FormField label="Reply" :error="form.errors.message">
                <textarea v-model="form.message" class="input min-h-28" required />
            </FormField>
            <button type="submit" class="btn-primary inline-flex items-center gap-2" :disabled="form.processing">
                <Send class="size-4" /> Send reply
            </button>
        </form>
    </section>
</template>
