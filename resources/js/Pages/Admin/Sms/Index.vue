<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Settings } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { formatDate, titleCase } from '../../../Utils/format';

defineProps({
    logs: { type: Array, required: true },
    lookups: { type: Object, required: true },
    types: { type: Array, default: () => [] },
    gatewayConnected: { type: Boolean, default: false },
});

const page = usePage();
const isAdmin = computed(() => page.props.auth?.user?.role === 'admin');
const form = useForm({ scope: 'number', phone: '', student_id: '', class_id: '', type: 'manual', message: '' });
</script>

<template>
    <Head title="SMS" />
    <PageHeader title="SMS" :subtitle="gatewayConnected ? 'Connected to Surokkhait — messages are sent right away.' : 'No gateway connected — messages are only saved in the outbox.'">
        <template v-if="isAdmin" #actions>
            <Link href="/sms/settings" class="btn btn-secondary"><Settings class="size-4" /> SMS gateway</Link>
        </template>
    </PageHeader>

    <form class="card mb-5 grid gap-3 p-5 sm:grid-cols-2" @submit.prevent="form.post('/sms', { preserveScroll: true, onSuccess: () => form.reset('message') })">
        <div>
            <label class="label">Type</label>
            <select v-model="form.type" class="input">
                <option v-for="t in types" :key="t.value" :value="t.value">{{ t.label }}</option>
                <option v-if="!types.length" value="manual">General</option>
            </select>
        </div>
        <div>
            <label class="label">Send to</label>
            <select v-model="form.scope" class="input">
                <option value="number">A phone number</option>
                <option value="student">A student's guardian</option>
                <option value="class">A whole class</option>
            </select>
        </div>
        <div v-if="form.scope === 'number'">
            <label class="label">Phone</label>
            <input v-model="form.phone" type="tel" class="input" />
            <p v-if="form.errors.phone" class="field-error">{{ form.errors.phone }}</p>
        </div>
        <div v-else-if="form.scope === 'student'">
            <label class="label">Student</label>
            <select v-model="form.student_id" class="input">
                <option value="">Select</option>
                <option v-for="s in lookups.students" :key="s.id" :value="s.id">{{ s.label }}</option>
            </select>
        </div>
        <div v-else>
            <label class="label">Class</label>
            <select v-model="form.class_id" class="input">
                <option value="">Select</option>
                <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
            </select>
        </div>
        <div class="sm:col-span-2">
            <label class="label">Message</label>
            <textarea v-model="form.message" rows="3" maxlength="480" class="input" />
        </div>
        <div class="flex justify-end sm:col-span-2"><button class="btn btn-primary" :disabled="form.processing">{{ gatewayConnected ? 'Send SMS' : 'Save to outbox' }}</button></div>
    </form>

    <ul class="card divide-y divide-slate-100 dark:divide-white/5">
        <li v-for="log in logs" :key="log.id" class="px-4 py-3">
            <div class="flex items-center justify-between gap-2">
                <p class="font-medium">{{ log.recipient }} <span v-if="log.student" class="text-slate-400">· {{ log.student }}</span></p>
                <StatusBadge :status="log.status === 'sent' ? 'success' : log.status === 'failed' ? 'failed' : 'queued'" :label="titleCase(log.status)" />
            </div>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ log.message }}</p>
            <p v-if="log.status === 'failed' && log.response" class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ log.response }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ titleCase(log.type) }} · {{ formatDate(log.created_at) }}</p>
        </li>
        <li v-if="!logs.length" class="px-4 py-8 text-center text-sm text-slate-400">No messages yet.</li>
    </ul>
</template>
