<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatDate, titleCase } from '../../../Utils/format';

const props = defineProps({
    rows: { type: Array, required: true },
    stocks: { type: Array, required: true },
    warehouses: { type: Array, required: true },
    items: { type: Array, required: true },
});

const form = useForm({
    inventory_warehouse_id: '',
    issued_on: new Date().toISOString().slice(0, 10),
    recipient_type: 'other',
    recipient_name: '',
    note: '',
    items: [{ inventory_item_id: '', quantity: 1 }],
});

const available = computed(() => {
    if (!form.inventory_warehouse_id) return props.stocks;
    return props.stocks.filter((s) => String(s.inventory_warehouse_id) === String(form.inventory_warehouse_id));
});

function stockHint(itemId) {
    const row = available.value.find((s) => String(s.inventory_item_id) === String(itemId));
    return row ? `Available: ${row.quantity} ${row.unit || ''}` : 'No stock in this warehouse';
}

function addLine() {
    form.items.push({ inventory_item_id: '', quantity: 1 });
}
function removeLine(i) {
    if (form.items.length > 1) form.items.splice(i, 1);
}
function submit() {
    form.post('/inventory/distributions', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('recipient_name', 'note');
            form.items = [{ inventory_item_id: '', quantity: 1 }];
        },
    });
}
</script>

<template>
    <Head title="Distribution" />
    <PageHeader title="Distribution" subtitle="Issue items from a warehouse. Stock is reduced immediately.">
        <template #actions>
            <Link href="/inventory" class="btn btn-secondary">Stock overview</Link>
            <Link href="/inventory/purchases" class="btn btn-secondary">Purchases</Link>
        </template>
    </PageHeader>

    <form class="card mb-5 space-y-4 p-5" @submit.prevent="submit">
        <h3 class="font-semibold">New distribution</h3>
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="label">Warehouse</label>
                <select v-model="form.inventory_warehouse_id" class="input" required>
                    <option value="">Select</option>
                    <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
                </select>
            </div>
            <div>
                <label class="label">Date</label>
                <input v-model="form.issued_on" type="date" class="input" required />
            </div>
            <div>
                <label class="label">Recipient type</label>
                <select v-model="form.recipient_type" class="input">
                    <option value="student">Student</option>
                    <option value="employee">Employee</option>
                    <option value="department">Department</option>
                    <option value="other">Other</option>
                </select>
            </div>
            <div>
                <label class="label">Recipient name</label>
                <input v-model="form.recipient_name" class="input" required placeholder="Who receives the items" />
            </div>
        </div>

        <div class="space-y-2">
            <div v-for="(line, i) in form.items" :key="i" class="grid gap-2 rounded-xl bg-slate-50 p-3 sm:grid-cols-[1.5fr_0.7fr_auto] dark:bg-white/[0.03]">
                <div>
                    <label class="label">Item</label>
                    <select v-model="line.inventory_item_id" class="input" required>
                        <option value="">Select</option>
                        <option v-for="it in items" :key="it.id" :value="it.id">{{ it.name }}</option>
                    </select>
                    <p v-if="line.inventory_item_id" class="mt-1 text-xs text-slate-500">{{ stockHint(line.inventory_item_id) }}</p>
                </div>
                <div>
                    <label class="label">Qty</label>
                    <input v-model="line.quantity" type="number" min="0.01" step="0.01" class="input" required />
                </div>
                <div class="flex items-end">
                    <button type="button" class="btn-icon size-10 text-rose-600" @click="removeLine(i)"><Trash2 class="size-4" /></button>
                </div>
            </div>
            <button type="button" class="btn btn-ghost" @click="addLine"><Plus class="size-4" /> Add line</button>
        </div>

        <div><label class="label">Note</label><input v-model="form.note" class="input" /></div>
        <p v-if="form.errors.items" class="field-error">{{ form.errors.items }}</p>
        <div class="flex justify-end">
            <button class="btn btn-primary" :disabled="form.processing">Distribute (reduce stock)</button>
        </div>
    </form>

    <div class="card overflow-x-auto">
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs uppercase text-slate-500 dark:border-white/5">
                <tr>
                    <th class="px-4 py-3">Issue no.</th>
                    <th class="px-4 py-3">Warehouse</th>
                    <th class="px-4 py-3">Recipient</th>
                    <th class="px-4 py-3">Lines</th>
                    <th class="px-4 py-3">Qty</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in rows" :key="row.id">
                    <td class="px-4 py-3">
                        <p class="font-medium">{{ row.issue_no }}</p>
                        <p class="text-xs text-slate-400">{{ formatDate(row.issued_on) }}</p>
                    </td>
                    <td class="px-4 py-3">{{ row.warehouse }}</td>
                    <td class="px-4 py-3">
                        {{ row.recipient_name }}
                        <span class="block text-xs text-slate-400">{{ titleCase(row.recipient_type) }}</span>
                    </td>
                    <td class="px-4 py-3">{{ row.lines }}</td>
                    <td class="px-4 py-3">{{ row.qty }}</td>
                </tr>
                <tr v-if="!rows.length"><td colspan="5" class="px-4 py-8 text-center text-slate-400">No distributions yet.</td></tr>
            </tbody>
        </table>
    </div>
</template>
