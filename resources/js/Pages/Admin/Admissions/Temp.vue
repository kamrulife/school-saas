<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Pencil, Trash2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { titleCase } from '../../../Utils/format';

defineProps({ rows: { type: Array, required: true } });

function destroy(row) {
    if (row.status === 'approved' || row.student_id) return;
    if (!confirm(`Delete temporary admission "${row.name}" (${row.ref_no})?\n\nThe temporary login will also be removed.`)) return;
    router.delete(`/admissions/${row.id}`, { data: { redirect: 'temp' }, preserveScroll: true });
}
</script>

<template>
    <Head title="Temporary admission" />
    <PageHeader title="Temporary admission" subtitle="Applicants who received a temporary student login. Edit or delete from here.">
        <template #actions>
            <Link href="/admissions" class="btn btn-secondary">All applications</Link>
        </template>
    </PageHeader>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[780px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs uppercase text-slate-500 dark:border-white/5">
                <tr>
                    <th class="px-4 py-3">Applicant</th>
                    <th class="px-4 py-3">Login</th>
                    <th class="px-4 py-3">Exam roll</th>
                    <th class="px-4 py-3">Fee</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in rows" :key="row.id">
                    <td class="px-4 py-3">
                        <Link :href="`/admissions/${row.id}`" class="font-medium text-brand-600">{{ row.name }}</Link>
                        <p class="text-xs text-slate-400">{{ row.ref_no }} · {{ row.class_name }}</p>
                    </td>
                    <td class="px-4 py-3">{{ row.email || '—' }}</td>
                    <td class="px-4 py-3">{{ row.exam_roll || '—' }}</td>
                    <td class="px-4 py-3">{{ row.fee_paid }} / {{ row.fee_amount }}</td>
                    <td class="px-4 py-3">
                        <StatusBadge :status="row.status === 'approved' ? 'success' : row.status === 'rejected' ? 'failed' : 'pending'" :label="titleCase(row.list_status || row.status)" />
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-1">
                            <Link :href="`/admissions/${row.id}`" class="btn-icon size-9" title="View"><Eye class="size-4" /></Link>
                            <Link
                                v-if="row.status !== 'approved' && !row.student_id"
                                :href="`/admissions/${row.id}/edit`"
                                class="btn-icon size-9"
                                title="Edit"
                            >
                                <Pencil class="size-4" />
                            </Link>
                            <button
                                v-if="row.status !== 'approved' && !row.student_id"
                                type="button"
                                class="btn-icon size-9 text-rose-600"
                                title="Delete"
                                @click="destroy(row)"
                            >
                                <Trash2 class="size-4" />
                            </button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!rows.length"><td colspan="6" class="px-4 py-8 text-center text-slate-400">No temporary logins yet.</td></tr>
            </tbody>
        </table>
    </div>
</template>
