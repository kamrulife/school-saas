<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { formatDate, formatMoney, titleCase } from '../../../Utils/format';

const props = defineProps({
    purchase: { type: Object, required: true },
    funds: { type: Array, required: true },
    methods: { type: Array, required: true },
});

const p = computed(() => props.purchase);
const tone = { unpaid: 'failed', partial: 'pending', paid: 'success' };

const pay = useForm({
    inventory_fund_id: props.funds[0]?.id || '',
    amount: props.purchase.due || '',
    method: 'cash',
    reference: '',
    paid_on: new Date().toISOString().slice(0, 10),
    note: '',
    pay_full: false,
});

function payFull() {
    pay.pay_full = true;
    pay.amount = p.value.due;
    pay.post(`/inventory/purchases/${p.value.id}/pay`, {
        preserveScroll: true,
        onSuccess: () => {
            pay.pay_full = false;
            pay.reference = '';
            pay.note = '';
        },
    });
}

function payAmount() {
    pay.pay_full = false;
    pay.post(`/inventory/purchases/${p.value.id}/pay`, {
        preserveScroll: true,
        onSuccess: () => {
            pay.reference = '';
            pay.note = '';
        },
    });
}
</script>

<template>
    <Head :title="p.bill_no" />
    <PageHeader :title="p.bill_no" :subtitle="`${p.supplier} · ${p.warehouse}`">
        <template #actions>
            <Link href="/inventory/purchases" class="btn btn-secondary"><ArrowLeft class="size-4" /> Purchases</Link>
        </template>
    </PageHeader>

    <div class="mx-auto grid max-w-4xl gap-4">
        <section class="card grid gap-3 p-5 sm:grid-cols-4">
            <div>
                <p class="text-xs text-slate-400 uppercase">Status</p>
                <StatusBadge :status="tone[p.status] ?? p.status" :label="titleCase(p.status)" />
            </div>
            <div>
                <p class="text-xs text-slate-400 uppercase">Total</p>
                <p class="font-semibold">{{ formatMoney(p.total, true) }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 uppercase">Paid</p>
                <p class="font-semibold">{{ formatMoney(p.paid, true) }}</p>
            </div>
            <div>
                <p class="text-xs text-slate-400 uppercase">Due</p>
                <p class="font-semibold text-rose-600">{{ formatMoney(p.due, true) }}</p>
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-3 font-semibold dark:border-white/5">Items received</div>
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-2">Item</th>
                        <th class="px-4 py-2">Qty</th>
                        <th class="px-4 py-2">Unit cost</th>
                        <th class="px-4 py-2">Line</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    <tr v-for="line in p.items" :key="line.id">
                        <td class="px-4 py-2">{{ line.item }} <span class="text-xs text-slate-400">{{ line.unit }}</span></td>
                        <td class="px-4 py-2">{{ line.quantity }}</td>
                        <td class="px-4 py-2">{{ formatMoney(line.unit_cost, true) }}</td>
                        <td class="px-4 py-2">{{ formatMoney(line.line_total, true) }}</td>
                    </tr>
                </tbody>
            </table>
            <div class="border-t border-slate-100 px-5 py-3 text-sm dark:border-white/5">
                Subtotal {{ formatMoney(p.subtotal, true) }} · Discount {{ formatMoney(p.discount, true) }} · Date {{ formatDate(p.purchased_on) }}
            </div>
        </section>

        <section v-if="p.due > 0" class="card space-y-3 p-5">
            <h3 class="font-semibold">Pay from fund</h3>
            <p class="text-sm text-slate-500">Pay the full due, or enter a partial amount. Remaining can be paid later. Methods: Cash, Bank, bKash, Nagad, Rocket.</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Fund</label>
                    <select v-model="pay.inventory_fund_id" class="input" required>
                        <option v-for="f in funds" :key="f.id" :value="f.id">{{ f.name }} ({{ formatMoney(f.balance, true) }})</option>
                    </select>
                    <p v-if="pay.errors.inventory_fund_id" class="field-error">{{ pay.errors.inventory_fund_id }}</p>
                </div>
                <div>
                    <label class="label">Method</label>
                    <select v-model="pay.method" class="input">
                        <option v-for="m in methods" :key="m" :value="m">{{ titleCase(m) }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Amount</label>
                    <input v-model="pay.amount" type="number" min="0.01" step="0.01" class="input" />
                    <p v-if="pay.errors.amount" class="field-error">{{ pay.errors.amount }}</p>
                </div>
                <div>
                    <label class="label">Paid on</label>
                    <input v-model="pay.paid_on" type="date" class="input" />
                </div>
                <div>
                    <label class="label">Reference (Txn ID)</label>
                    <input v-model="pay.reference" class="input" placeholder="Optional" />
                </div>
                <div>
                    <label class="label">Note</label>
                    <input v-model="pay.note" class="input" />
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary" :disabled="pay.processing" @click="payFull">Pay full due ({{ formatMoney(p.due, true) }})</button>
                <button type="button" class="btn btn-secondary" :disabled="pay.processing" @click="payAmount">Pay amount</button>
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-3 font-semibold dark:border-white/5">Payment history</div>
            <ul class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="payRow in p.payments" :key="payRow.id" class="flex flex-wrap items-center justify-between gap-2 px-5 py-3 text-sm">
                    <div>
                        <p class="font-medium">{{ formatMoney(payRow.amount, true) }} · {{ titleCase(payRow.method) }}</p>
                        <p class="text-xs text-slate-500">{{ formatDate(payRow.paid_on) }} · {{ payRow.fund }}<template v-if="payRow.reference"> · {{ payRow.reference }}</template></p>
                    </div>
                </li>
                <li v-if="!p.payments.length" class="px-5 py-8 text-center text-sm text-slate-400">No payments yet.</li>
            </ul>
        </section>
    </div>
</template>
