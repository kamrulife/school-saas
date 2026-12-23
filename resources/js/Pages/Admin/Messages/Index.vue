<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatDate } from '../../../Utils/format';

const props = defineProps({
    inbox: { type: Array, required: true },
    sent: { type: Array, required: true },
    people: { type: Array, required: true },
});

const tab = ref('inbox');
const form = useForm({ recipient_id: '', subject: '', body: '' });
const open = ref(null);

function openMsg(m) {
    open.value = m;
    if (m.dir === 'in' && !m.read_at) router.post(`/messages/${m.id}/read`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Messages" />
    <PageHeader title="Messages" subtitle="Internal messages between staff, students and parents." />

    <div class="grid gap-4 lg:grid-cols-3">
        <form class="card space-y-3 p-5" @submit.prevent="form.post('/messages', { preserveScroll: true, onSuccess: () => form.reset() })">
            <h3 class="font-semibold">New message</h3>
            <select v-model="form.recipient_id" class="input">
                <option value="">To…</option>
                <option v-for="p in people" :key="p.id" :value="p.id">{{ p.label }}</option>
            </select>
            <input v-model="form.subject" type="text" placeholder="Subject" class="input" />
            <textarea v-model="form.body" rows="5" placeholder="Message" class="input" />
            <button class="btn btn-primary" :disabled="form.processing">Send</button>
        </form>

        <div class="card overflow-hidden lg:col-span-2">
            <div class="flex gap-2 border-b border-slate-100 p-3 dark:border-white/5">
                <button type="button" class="btn" :class="tab === 'inbox' ? 'btn-primary' : 'btn-ghost'" @click="tab = 'inbox'">Inbox</button>
                <button type="button" class="btn" :class="tab === 'sent' ? 'btn-primary' : 'btn-ghost'" @click="tab = 'sent'">Sent</button>
            </div>
            <ul class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="m in tab === 'inbox' ? inbox : sent" :key="m.id">
                    <button type="button" class="flex w-full flex-col items-start px-4 py-3 text-left hover:bg-slate-50 dark:hover:bg-white/5" @click="openMsg(m)">
                        <span class="flex w-full justify-between gap-2">
                            <span class="font-semibold" :class="!m.read_at && m.dir === 'in' ? 'text-slate-900 dark:text-white' : ''">{{ m.subject }}</span>
                            <span class="text-xs text-slate-400">{{ formatDate(m.created_at) }}</span>
                        </span>
                        <span class="text-xs text-slate-500">{{ m.dir === 'in' ? m.from : m.to }}</span>
                    </button>
                </li>
            </ul>
            <div v-if="open" class="border-t border-slate-100 p-4 dark:border-white/5">
                <p class="font-semibold">{{ open.subject }}</p>
                <p class="mt-2 whitespace-pre-wrap text-sm text-slate-600 dark:text-slate-300">{{ open.body }}</p>
            </div>
        </div>
    </div>
</template>
