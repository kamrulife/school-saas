<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatDate } from '../../../Utils/format';

const props = defineProps({
    rows: { type: Array, required: true },
    lookups: { type: Object, required: true },
    filters: { type: Object, required: true },
});

const classId = ref(props.filters.class_id ?? '');
watch(classId, () => router.get('/cards', { class_id: classId.value || undefined }, { preserveState: true, replace: true }));
</script>

<template>
    <Head title="Card information" />
    <PageHeader title="Card information" subtitle="Student ID, roll and card expiry.">
        <template #actions>
            <Link href="/cards/validity" class="btn btn-secondary">Card validity</Link>
            <Link href="/print" class="btn btn-primary">Print cards</Link>
        </template>
    </PageHeader>

    <select v-model="classId" class="input mb-4 w-auto">
        <option value="">All classes</option>
        <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
    </select>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs uppercase text-slate-500 dark:border-white/5">
                <tr>
                    <th class="px-4 py-3">Student</th>
                    <th class="px-4 py-3">ID</th>
                    <th class="px-4 py-3">Roll</th>
                    <th class="px-4 py-3">Class</th>
                    <th class="px-4 py-3">Expires</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in rows" :key="row.id">
                    <td class="px-4 py-3 font-medium">{{ row.name }}</td>
                    <td class="px-4 py-3">{{ row.student_uid }}</td>
                    <td class="px-4 py-3">{{ row.roll_no ?? '—' }}</td>
                    <td class="px-4 py-3">{{ row.class_name }}{{ row.section_name ? ` - ${row.section_name}` : '' }}</td>
                    <td class="px-4 py-3">{{ row.card_expires_on ? formatDate(row.card_expires_on) : '—' }}</td>
                </tr>
                <tr v-if="!rows.length"><td colspan="5" class="px-4 py-8 text-center text-slate-400">No students.</td></tr>
            </tbody>
        </table>
    </div>
</template>
