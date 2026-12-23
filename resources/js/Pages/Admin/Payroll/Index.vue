<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { useAdminLang } from '../../../Utils/adminLang';
import { formatMoney } from '../../../Utils/format';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    month: { type: String, required: true },
    rows: { type: Array, required: true },
    funds: { type: Array, required: true },
    totals: { type: Object, required: true },
});

const { t } = useAdminLang();
const toast = useToastStore();
const month = ref(props.month);
const fundId = ref(props.funds[0]?.id ?? '');
const edits = ref({});
const generate = useForm({ month: props.month });

watch(month, () => router.get('/payroll', { month: month.value }, { preserveState: true, replace: true }));
watch(() => props.funds, (funds) => {
    if (!funds.some((fund) => fund.id === fundId.value)) fundId.value = funds[0]?.id ?? '';
});

function needFund() {
    if (!fundId.value) {
        toast.error(t('No fund yet. Add one under Inventory → Funds.'));
        return false;
    }
    return true;
}

function draft(row) {
    return edits.value[row.id] ?? { basic: row.basic, allowances: row.allowances, deductions: row.deductions };
}

function patch(row, field, value) {
    edits.value[row.id] = { ...draft(row), [field]: value };
}

function save(row) {
    router.put(`/payroll/${row.id}`, draft(row), { preserveScroll: true });
}

function runGenerate() {
    generate.month = month.value;
    generate.post('/payroll/generate', { preserveScroll: true });
}

function pay(row) {
    if (!needFund()) return;
    if (!window.confirm(`${row.employee}: ${formatMoney(row.net, true)}`)) return;
    router.post(`/payroll/${row.id}/pay`, { inventory_fund_id: fundId.value }, { preserveScroll: true });
}

function payAll() {
    if (!needFund()) return;
    if (!window.confirm(t('Pay all pending'))) return;
    router.post('/payroll/pay-all', { month: month.value, inventory_fund_id: fundId.value }, { preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Payroll')" />
    <PageHeader title="Payroll" :subtitle="t('Unpaid salaries stay due and show on every later sheet.')">
        <template #actions>
            <Link :href="`/payroll/sheet?month=${month}`" class="btn btn-secondary">{{ t('Salary sheet') }}</Link>
            <Link :href="`/payroll/slips?month=${month}`" class="btn btn-secondary">{{ t('Pay slips') }}</Link>
            <Link :href="`/payroll/sheet?month=${month}&print=1`" class="btn btn-primary">{{ t('Print salary sheet') }}</Link>
            <button type="button" class="btn btn-primary" :disabled="generate.processing" @click="runGenerate">{{ t('Generate month') }}</button>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <label class="text-sm">
            <span class="mb-1 block text-slate-500">{{ t('This month') }}</span>
            <input v-model="month" type="month" class="input w-auto" />
        </label>
        <label class="text-sm">
            <span class="mb-1 block text-slate-500">{{ t('Fund') }}</span>
            <select v-model="fundId" class="input w-auto min-w-56">
                <option v-if="!funds.length" value="">{{ t('No fund yet. Add one under Inventory → Funds.') }}</option>
                <option v-for="fund in funds" :key="fund.id" :value="fund.id">{{ fund.name }} · {{ formatMoney(fund.balance, true) }}</option>
            </select>
        </label>
        <button type="button" class="btn btn-primary" :disabled="!totals.pending" @click="payAll">{{ t('Pay all pending') }}</button>
        <Link :href="`/payroll/sheet?month=${month}`" class="btn btn-secondary">{{ t('Salary sheet') }}</Link>
        <Link :href="`/payroll/slips?month=${month}`" class="btn btn-secondary">{{ t('Pay slips') }}</Link>
    </div>

    <p class="mb-4 text-sm text-slate-500">{{ t('Paying deducts that month from the selected fund.') }}</p>

    <div class="card overflow-x-auto">
        <table v-if="rows.length" class="w-full min-w-[980px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs text-slate-500 uppercase dark:border-white/5">
                <tr>
                    <th class="px-4 py-3">{{ t('Employee') }}</th>
                    <th class="px-4 py-3">{{ t('Basic') }}</th>
                    <th class="px-4 py-3">{{ t('Allowances') }}</th>
                    <th class="px-4 py-3">{{ t('Deductions') }}</th>
                    <th class="px-4 py-3">{{ t('This month') }}</th>
                    <th class="px-4 py-3">{{ t('Previous due') }}</th>
                    <th class="px-4 py-3">{{ t('Payable') }}</th>
                    <th class="px-4 py-3">{{ t('Status') }}</th>
                    <th class="px-4 py-3" />
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in rows" :key="row.id">
                    <td class="px-4 py-3">
                        <p class="font-semibold">{{ row.employee }}</p>
                        <p class="text-xs text-slate-400">{{ row.designation }}</p>
                    </td>
                    <td class="px-4 py-3"><input :value="draft(row).basic" type="number" min="0" step="0.01" class="input w-28" :disabled="row.status === 'paid'" @input="patch(row, 'basic', $event.target.value)" /></td>
                    <td class="px-4 py-3"><input :value="draft(row).allowances" type="number" min="0" step="0.01" class="input w-28" :disabled="row.status === 'paid'" @input="patch(row, 'allowances', $event.target.value)" /></td>
                    <td class="px-4 py-3"><input :value="draft(row).deductions" type="number" min="0" step="0.01" class="input w-28" :disabled="row.status === 'paid'" @input="patch(row, 'deductions', $event.target.value)" /></td>
                    <td class="px-4 py-3 font-semibold">{{ formatMoney(row.net, true) }}</td>
                    <td class="px-4 py-3">{{ formatMoney(row.previous_due, true) }}</td>
                    <td class="px-4 py-3 font-semibold">{{ formatMoney(row.payable, true) }}</td>
                    <td class="px-4 py-3"><StatusBadge :status="row.status === 'paid' ? 'success' : 'pending'" :label="row.status === 'paid' ? t('Paid') : t('Due')" /></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <Link :href="`/payroll/slips?month=${month}&employee=${row.employee_id}`" class="btn btn-ghost">{{ t('Pay slip') }}</Link>
                        <button v-if="row.status !== 'paid'" type="button" class="btn btn-ghost" @click="save(row)">{{ t('Save') }}</button>
                        <button v-if="row.status !== 'paid'" type="button" class="btn btn-primary" @click="pay(row)">{{ t('Pay') }}</button>
                    </td>
                </tr>
            </tbody>
            <tfoot class="border-t border-slate-200 text-sm font-semibold dark:border-white/10">
                <tr>
                    <td class="px-4 py-3" colspan="4">{{ t('Net') }}</td>
                    <td class="px-4 py-3">{{ formatMoney(totals.net, true) }}</td>
                    <td class="px-4 py-3">{{ formatMoney(totals.previous_due, true) }}</td>
                    <td class="px-4 py-3">{{ formatMoney(totals.payable, true) }}</td>
                    <td colspan="2" />
                </tr>
            </tfoot>
        </table>
        <p v-else class="p-6 text-sm text-slate-500">{{ t('Generate month') }}</p>
    </div>
</template>
