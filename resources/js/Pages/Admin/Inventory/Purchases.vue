<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { formatDate, formatMoney, titleCase } from '../../../Utils/format';

const props = defineProps({
    rows: { type: Array, required: true },
    lookups: { type: Object, required: true },
    methods: { type: Array, required: true },
});

const form = useForm({
    inventory_supplier_id: '',
    inventory_warehouse_id: '',
    purchased_on: new Date().toISOString().slice(0, 10),
    discount: 0,
    note: '',
    items: [{ inventory_item_id: '', quantity: 1, unit_cost: 0 }],
});

const tone = { unpaid: 'failed', partial: 'pending', paid: 'success' };

const subtotal = computed(() =>
    form.items.reduce((sum, line) => sum + (Number(line.quantity) || 0) * (Number(line.unit_cost) || 0), 0),
);
const total = computed(() => Math.max(0, subtotal.value - (Number(form.discount) || 0)));

function addLine() {
    form.items.push({ inventory_item_id: '', quantity: 1, unit_cost: 0 });
}
function removeLine(i) {
    if (form.items.length > 1) form.items.splice(i, 1);
}
function onItemPick(line) {
    const item = props.lookups.items.find((x) => String(x.id) === String(line.inventory_item_id));
    if (item) line.unit_cost = item.last_cost || 0;
}
function submit() {
    form.post('/inventory/purchases');
}
</script>

<template>
    <Head title="Purchases" />
    <PageHeader title="Purchases" subtitle="Buy stock into a warehouse. Pay now or later from a designated fund.">
        <template #actions>
            <Link href="/inventory" class="btn btn-secondary">Stock</Link>
            <Link href="/inventory/masters" class="btn btn-secondary">Masters</Link>
        </template>
    </PageHeader>

    <form class="card mb-5 space-y-4 p-5" @submit.prevent="submit">
        <h3 class="font-semibold text-slate-900 dark:text-white">New purchase</h3>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="label">Supplier</label>
                <select v-model="form.inventory_supplier_id" class="input" required>
                    <option value="">Select</option>
                    <option v-for="s in lookups.suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
                </select>
            </div>
            <div>
                <label class="label">Warehouse</label>
                <select v-model="form.inventory_warehouse_id" class="input" required>
                    <option value="">Select</option>
                    <option v-for="w in lookups.warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
                </select>
            </div>
            <div>
                <label class="label">Date</label>
                <input v-model="form.purchased_on" type="date" class="input" required />
            </div>
            <div>
                <label class="label">Discount</label>
                <input v-model="form.discount" type="number" min="0" step="0.01" class="input" />
            </div>
        </div>

        <div class="space-y-2">
            <div v-for="(line, i) in form.items" :key="i" class="grid gap-2 rounded-xl bg-slate-50 p-3 sm:grid-cols-[1.4fr_0.7fr_0.7fr_auto] dark:bg-white/[0.03]">
                <div>
                    <label class="label">Item</label>
                    <select v-model="line.inventory_item_id" class="input" required @change="onItemPick(line)">
                        <option value="">Select</option>
                        <option v-for="it in lookups.items" :key="it.id" :value="it.id">{{ it.name }}{{ it.sku ? ` (${it.sku})` : '' }}</option>
                    </select>
                </div>
                <div>
                    <label class="label">Qty</label>
                    <input v-model="line.quantity" type="number" min="0.01" step="0.01" class="input" required />
                </div>
                <div>
                    <label class="label">Unit cost</label>
                    <input v-model="line.unit_cost" type="number" min="0" step="0.01" class="input" required />
                </div>
                <div class="flex items-end">
                    <button type="button" class="btn-icon size-10 text-rose-600" @click="removeLine(i)"><Trash2 class="size-4" /></button>
                </div>
            </div>
            <button type="button" class="btn btn-ghost" @click="addLine"><Plus class="size-4" /> Add line</button>
        </div>

        <div><label class="label">Note</label><input v-model="form.note" class="input" /></div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600 dark:text-slate-300">
                Subtotal {{ formatMoney(subtotal, true) }} · Total <strong>{{ formatMoney(total, true) }}</strong>
            </p>
            <button class="btn btn-primary" :disabled="form.processing">Save purchase</button>
        </div>
        <p v-if="form.errors.items" class="field-error">{{ form.errors.items }}</p>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs uppercase text-slate-500 dark:border-white/5">
                <tr>
                    <th class="px-4 py-3">Bill</th>
                    <th class="px-4 py-3">Supplier</th>
                    <th class="px-4 py-3">Warehouse</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Due</th>
                    <th class="px-4 py-3">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in rows" :key="row.id">
                    <td class="px-4 py-3">
                        <Link :href="`/inventory/purchases/${row.id}`" class="font-medium text-brand-600">{{ row.bill_no }}</Link>
                        <p class="text-xs text-slate-400">{{ formatDate(row.purchased_on) }}</p>
                    </td>
                    <td class="px-4 py-3">{{ row.supplier }}</td>
                    <td class="px-4 py-3">{{ row.warehouse }}</td>
                    <td class="px-4 py-3">{{ formatMoney(row.total, true) }}</td>
                    <td class="px-4 py-3">{{ formatMoney(row.due, true) }}</td>
                    <td class="px-4 py-3"><StatusBadge :status="tone[row.status] ?? row.status" :label="titleCase(row.status)" /></td>
                </tr>
                <tr v-if="!rows.length"><td colspan="6" class="px-4 py-8 text-center text-slate-400">No purchases yet.</td></tr>
            </tbody>
        </table>
    </div>
</template>
