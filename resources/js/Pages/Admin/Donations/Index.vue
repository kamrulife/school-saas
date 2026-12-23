<script setup>
import { Head } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import { useAdminLang } from '../../../Utils/adminLang';
import { formatMoney } from '../../../Utils/format';

defineProps({
    summary: { type: Object, required: true },
    rows: { type: Array, required: true },
});

const { t } = useAdminLang();
const statusLabel = {
    paid: 'Paid',
    pending: 'Pending',
    failed: 'Failed',
    cancelled: 'Cancelled',
};
</script>

<template>
    <Head :title="t('Donation')" />
    <PageHeader :title="t('Donation')" :subtitle="t('Public donations paid through the payment gateway. Paid amounts are added to the fund.')" />

    <div class="mb-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-4">
            <p class="text-xs font-medium text-slate-500 uppercase">{{ t('Received') }}</p>
            <p class="mt-1 text-xl font-bold">{{ formatMoney(summary.amount, true) }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-slate-500 uppercase">{{ t('Paid') }}</p>
            <p class="mt-1 text-xl font-bold">{{ summary.paid }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-slate-500 uppercase">{{ t('Pending') }}</p>
            <p class="mt-1 text-xl font-bold">{{ summary.pending }}</p>
        </div>
        <div class="card p-4">
            <p class="text-xs font-medium text-slate-500 uppercase">{{ t('Fund') }}</p>
            <p class="mt-1 text-xl font-bold">{{ summary.fund }}</p>
        </div>
    </div>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[980px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs text-slate-500 uppercase">
                <tr>
                    <th class="px-4 py-3">{{ t('Donor') }}</th>
                    <th class="px-4 py-3">{{ t('Phone') }}</th>
                    <th class="px-4 py-3">{{ t('Amount') }}</th>
                    <th class="px-4 py-3">{{ t('Gateway') }}</th>
                    <th class="px-4 py-3">{{ t('Status') }}</th>
                    <th class="px-4 py-3">{{ t('Fund') }}</th>
                    <th class="px-4 py-3">{{ t('Reference') }}</th>
                    <th class="px-4 py-3">{{ t('Note') }}</th>
                    <th class="px-4 py-3">{{ t('Paid at') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <tr v-for="row in rows" :key="row.id">
                    <td class="px-4 py-3 font-medium">{{ row.name }}</td>
                    <td class="px-4 py-3">{{ row.phone }}</td>
                    <td class="px-4 py-3 font-semibold">{{ formatMoney(row.amount, true) }}</td>
                    <td class="px-4 py-3">{{ row.gateway }}</td>
                    <td class="px-4 py-3">{{ t(statusLabel[row.status] || row.status) }}</td>
                    <td class="px-4 py-3">{{ row.fund }}</td>
                    <td class="px-4 py-3">
                        <div>{{ row.tran_id || '—' }}</div>
                        <div v-if="row.bank_tran_id" class="text-xs text-slate-500">{{ row.bank_tran_id }}</div>
                    </td>
                    <td class="px-4 py-3">{{ row.note || '—' }}</td>
                    <td class="px-4 py-3">
                        <div>{{ row.paid_at || '—' }}</div>
                        <div class="text-xs text-slate-500">{{ row.created_at }}</div>
                    </td>
                </tr>
                <tr v-if="!rows.length">
                    <td colspan="9" class="px-4 py-8 text-center text-slate-500">{{ t('No donations yet.') }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
