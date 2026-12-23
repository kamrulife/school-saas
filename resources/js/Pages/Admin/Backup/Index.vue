<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatDate } from '../../../Utils/format';

defineProps({
    rows: { type: Array, required: true },
});

const form = useForm({});
</script>

<template>
    <Head title="Backup" />
    <PageHeader title="Database backup" subtitle="A copy is stored on this server. Download it and keep it off-site.">
        <template #actions>
            <button type="button" class="btn btn-primary" :disabled="form.processing" @click="form.post('/backup')">Create backup</button>
        </template>
    </PageHeader>

    <ul class="card divide-y divide-slate-100 dark:divide-white/5">
        <li v-for="row in rows" :key="row.id" class="flex items-center justify-between gap-3 px-4 py-3">
            <div>
                <p class="font-medium">{{ row.filename }}</p>
                <p class="text-xs text-slate-400">{{ formatDate(row.created_at) }} · {{ Math.round(row.size / 1024) }} KB</p>
            </div>
            <a :href="`/backup/${row.id}/download`" class="btn btn-secondary">Download</a>
        </li>
        <li v-if="!rows.length" class="px-4 py-8 text-center text-sm text-slate-400">No backups yet.</li>
    </ul>
</template>
