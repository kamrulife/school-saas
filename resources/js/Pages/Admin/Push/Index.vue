<script setup>
import { watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({ notes: { type: Array, required: true } });
const form = useForm({ title: '', body: '', audience: 'staff', note_id: '' });

watch(
    () => form.note_id,
    (id) => {
        const note = props.notes.find((n) => n.id === Number(id));
        if (note) {
            form.title = note.title;
            form.body = note.body;
            form.audience = note.audience;
        }
    },
);
</script>

<template>
    <Head title="Push notification" />
    <PageHeader title="Send push notification" subtitle="Saved to each login. Recipients see it in the bell icon on the next visit.">
        <template #actions>
            <Link href="/r/notification-notes" class="btn btn-secondary">Note templates</Link>
        </template>
    </PageHeader>

    <form class="card mx-auto max-w-2xl space-y-3 p-5" @submit.prevent="form.post('/push', { preserveScroll: true, onSuccess: () => form.reset('title', 'body', 'note_id') })">
        <div>
            <label class="label">Use a template</label>
            <select v-model="form.note_id" class="input">
                <option value="">Write a new note</option>
                <option v-for="n in notes" :key="n.id" :value="n.id">{{ n.title }}</option>
            </select>
        </div>
        <div>
            <label class="label">Audience</label>
            <select v-model="form.audience" class="input">
                <option value="staff">Staff</option>
                <option value="students">Students</option>
                <option value="parents">Parents</option>
                <option value="all">Everyone</option>
            </select>
        </div>
        <div>
            <label class="label">Title</label>
            <input v-model="form.title" type="text" class="input" />
        </div>
        <div>
            <label class="label">Message</label>
            <textarea v-model="form.body" rows="4" class="input" />
        </div>
        <div class="flex justify-end"><button class="btn btn-primary" :disabled="form.processing">Send</button></div>
    </form>
</template>
