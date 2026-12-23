<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatDate, formatMoney, titleCase } from '../../../Utils/format';

const props = defineProps({
    rows: { type: Array, required: true },
    funds: { type: Array, required: true },
    methods: { type: Array, required: true },
});

const form = useForm({
    inventory_fund_id: '',
    title: '',
    category: '',
    amount: '',
    method: 'cash',
    reference: '',
    spent_on: new Date().toISOString().slice(0, 10),
    note: '',
});

const selectedFund = computed(() => props.funds.find((f) => String(f.id) === String(form.inventory_fund_id)));

function submit() {
    form.post('/inventory/expenses', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('title', 'category', 'amount', 'reference', 'note');
            form.method = 'cash';
            form.spent_on = new Date().toISOString().slice(0, 10);
        },
    });
}
</script>

<template>
    <Head title="Expenses" />
    <PageHeader title="Expenses" subtitle="Record an expense and deduct the amount from a selected fund.">
        <template #actions>
            <Link href="/inventory/masters?tab=funds" class="btn btn-secondary">Funds</Link>
            <Link href="/inventory" class="btn btn-secondary">Stock overview</Link>
        </template>
    </PageHeader>

    <form class="card mb-5 space-y-4 p-5" @submit.prevent="submit">
        <h3 class="font-semibold">New expense</h3>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <label class="label">Fund</label>
                <select v-model="form.inventory_fund_id" class="input" required>
                    <option value="">Select fund</option>
                    <option v-for="f in funds" :key="f.id" :value="f.id">
                        {{ f.name }} ({{ formatMoney(f.balance, true) }})
                    </option>
                </select>
                <p v-if="selectedFund" class="mt-1 text-xs text-slate-500">
                    Available balance: {{ formatMoney(selectedFund.balance, true) }}
                </p>
                <p v-if="form.errors.inventory_fund_id" class="field-error">{{ form.errors.inventory_fund_id }}</p>
            </div>
            <div>
                <label class="label">Title</label>
                <input v-model="form.title" class="input" required placeholder="e.g. Office supplies" />
                <p v-if="form.errors.title" class="field-error">{{ form.errors.title }}</p>
            </div>
            <div>
                <label class="label">Category</label>
                <input v-model="form.category" class="input" placeholder="Optional" />
            </div>
            <div>
                <label class="label">Amount</label>
                <input v-model="form.amount" type="number" min="0.01" step="0.01" class="input" required />
                <p v-if="form.errors.amount" class="field-error">{{ form.errors.amount }}</p>
            </div>
            <div>
                <label class="label">Payment method</label>
                <select v-model="form.method" class="input" required>
                    <option v-for="m in methods" :key="m" :value="m">{{ titleCase(m) }}</option>
                </select>
            </div>
            <div>
                <label class="label">Date</label>
                <input v-model="form.spent_on" type="date" class="input" required />
            </div>
            <div>
                <label class="label">Reference</label>
                <input v-model="form.reference" class="input" placeholder="Txn / cheque no." />
            </div>
            <div class="sm:col-span-2 lg:col-span-2">
                <label class="label">Note</label>
                <input v-model="form.note" class="input" />
            </div>
        </div>
        <div class="flex justify-end">
            <button class="btn btn-primary" :disabled="form.processing">Save expense (deduct fund)</button>
        </div>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[780px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs uppercase text-slate-500 dark:border-white/5">
                <tr>
                    <th class="px-4 py-3">No.</th>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Title</th>
                    <th class="px-4 py-3">Fund</th>
                    <th class="px-4 py-3">Method</th>
                    <th class="px-4 py-3 text-right">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="row in rows" :key="row.id" class="border-b border-slate-50 dark:border-white/5">
                    <td class="px-4 py-3 font-medium">{{ row.expense_no }}</td>
                    <td class="px-4 py-3">{{ formatDate(row.spent_on) }}</td>
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ row.title }}</p>
                        <p v-if="row.category || row.note" class="text-xs text-slate-500">
                            {{ [row.category, row.note].filter(Boolean).join(' · ') }}
                        </p>
                    </td>
                    <td class="px-4 py-3">{{ row.fund }}</td>
                    <td class="px-4 py-3">{{ titleCase(row.method) }}{{ row.reference ? ` · ${row.reference}` : '' }}</td>
                    <td class="px-4 py-3 text-right font-semibold text-rose-600">{{ formatMoney(row.amount, true) }}</td>
                </tr>
                <tr v-if="!rows.length">
                    <td colspan="6" class="px-4 py-8 text-center text-slate-500">No expenses yet.</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
