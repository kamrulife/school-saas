<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatMoney } from '../../../Utils/format';

const props = defineProps({
    items: { type: Array, required: true },
    suppliers: { type: Array, required: true },
    warehouses: { type: Array, required: true },
    funds: { type: Array, required: true },
    fee_collection_fund_id: { type: [Number, String], default: null },
});

const page = usePage();
const tabKeys = ['items', 'suppliers', 'warehouses', 'funds'];

function tabFromUrl(url) {
    const qs = String(url || '').split('?')[1] || '';
    const value = new URLSearchParams(qs).get('tab') || 'items';
    return tabKeys.includes(value) ? value : 'items';
}

const tab = ref(tabFromUrl(page.url));
const tabs = [
    { key: 'items', label: 'Items' },
    { key: 'suppliers', label: 'Suppliers' },
    { key: 'warehouses', label: 'Warehouses' },
    { key: 'funds', label: 'Funds' },
];

watch(
    () => page.url,
    (url) => {
        tab.value = tabFromUrl(url);
        const qs = String(url || '').split('?')[1] || '';
        if (!new URLSearchParams(qs).get('tab')) {
            router.get('/inventory/masters', { tab: tab.value }, { preserveState: true, preserveScroll: true, replace: true });
        }
    },
    { immediate: true },
);

function setTab(key) {
    if (tab.value === key) return;
    tab.value = key;
    resetForms();
    router.get('/inventory/masters', { tab: key }, { preserveState: true, preserveScroll: true, replace: true });
}

const editing = ref(null);

const itemForm = useForm({ sku: '', name: '', category: '', unit: 'pcs', reorder_level: 0, note: '', photo: null, is_active: true });
const supplierForm = useForm({ name: '', company: '', phone: '', email: '', address: '', note: '', is_active: true });
const warehouseForm = useForm({ name: '', code: '', location: '', note: '', is_active: true });
const fundForm = useForm({ name: '', balance: 0, note: '', is_active: true });
const depositForm = useForm({ amount: '' });
const depositFundId = ref('');
const itemPhotoInput = ref(null);
const itemPhotoPreview = ref('');

const title = computed(() => ({
    items: 'Inventory items',
    suppliers: 'Suppliers',
    warehouses: 'Warehouses',
    funds: 'Purchase funds',
}[tab.value]));

function resetForms() {
    editing.value = null;
    itemForm.reset();
    itemForm.unit = 'pcs';
    itemForm.photo = null;
    itemForm.is_active = true;
    itemPhotoPreview.value = '';
    if (itemPhotoInput.value) itemPhotoInput.value.value = '';
    supplierForm.reset();
    supplierForm.is_active = true;
    warehouseForm.reset();
    warehouseForm.is_active = true;
    fundForm.reset();
    fundForm.is_active = true;
    depositForm.reset();
    depositFundId.value = '';
}

function onItemPhoto(event) {
    const file = event.target.files?.[0] ?? null;
    itemForm.photo = file;
    if (itemPhotoPreview.value?.startsWith('blob:')) URL.revokeObjectURL(itemPhotoPreview.value);
    itemPhotoPreview.value = file ? URL.createObjectURL(file) : '';
}

function editItem(row) {
    editing.value = row.id;
    Object.assign(itemForm, {
        sku: row.sku || '',
        name: row.name,
        category: row.category || '',
        unit: row.unit,
        reorder_level: row.reorder_level,
        note: row.note || '',
        photo: null,
        is_active: row.is_active,
    });
    itemPhotoPreview.value = row.photo_url || '';
    if (itemPhotoInput.value) itemPhotoInput.value.value = '';
}
function saveItem() {
    const options = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: resetForms,
    };
    if (editing.value) {
        itemForm.transform((data) => ({ ...data, _method: 'put' })).post(`/inventory/items/${editing.value}`, options);
    } else {
        itemForm.post('/inventory/items', options);
    }
}

function editSupplier(row) {
    editing.value = row.id;
    Object.assign(supplierForm, { name: row.name, company: row.company || '', phone: row.phone || '', email: row.email || '', address: row.address || '', note: row.note || '', is_active: row.is_active });
}
function saveSupplier() {
    if (editing.value) supplierForm.put(`/inventory/suppliers/${editing.value}`, { preserveScroll: true, onSuccess: resetForms });
    else supplierForm.post('/inventory/suppliers', { preserveScroll: true, onSuccess: resetForms });
}

function editWarehouse(row) {
    editing.value = row.id;
    Object.assign(warehouseForm, { name: row.name, code: row.code || '', location: row.location || '', note: row.note || '', is_active: row.is_active });
}
function saveWarehouse() {
    if (editing.value) warehouseForm.put(`/inventory/warehouses/${editing.value}`, { preserveScroll: true, onSuccess: resetForms });
    else warehouseForm.post('/inventory/warehouses', { preserveScroll: true, onSuccess: resetForms });
}

function editFund(row) {
    editing.value = row.id;
    Object.assign(fundForm, { name: row.name, note: row.note || '', is_active: row.is_active, balance: row.balance });
}
function saveFund() {
    if (editing.value) fundForm.transform((d) => ({ name: d.name, note: d.note, is_active: d.is_active })).put(`/inventory/funds/${editing.value}`, { preserveScroll: true, onSuccess: resetForms });
    else fundForm.post('/inventory/funds', { preserveScroll: true, onSuccess: resetForms });
}

function deposit(fundId) {
    depositForm.post(`/inventory/funds/${fundId}/deposit`, { preserveScroll: true, onSuccess: () => depositForm.reset() });
}

function destroy(url) {
    if (!confirm('Delete this record?')) return;
    router.delete(url, { preserveScroll: true });
}
</script>

<template>
    <Head title="Inventory masters" />
    <PageHeader :title="title" subtitle="Maintain items, suppliers, warehouses and payment funds.">
        <template #actions>
            <Link href="/inventory" class="btn btn-secondary">Stock overview</Link>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-2">
        <button
            v-for="t in tabs"
            :key="t.key"
            type="button"
            class="rounded-xl border px-3 py-2 text-sm font-medium"
            :class="tab === t.key ? 'border-slate-900 bg-slate-900 text-white dark:border-white dark:bg-white dark:text-slate-900' : 'border-slate-200 bg-white dark:border-white/10 dark:bg-white/[0.03]'"
            @click="setTab(t.key)"
        >
            {{ t.label }}
        </button>
    </div>

    <div class="grid gap-4 lg:grid-cols-[1fr_1.2fr]">
        <!-- Forms -->
        <form v-if="tab === 'items'" class="card h-fit space-y-3 p-5" enctype="multipart/form-data" @submit.prevent="saveItem">
            <h3 class="font-semibold">{{ editing ? 'Edit item' : 'Add item' }}</h3>
            <div><label class="label">Name</label><input v-model="itemForm.name" class="input" required /></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">SKU</label><input v-model="itemForm.sku" class="input" /></div>
                <div><label class="label">Unit</label><input v-model="itemForm.unit" class="input" required /></div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Category</label><input v-model="itemForm.category" class="input" /></div>
                <div><label class="label">Reorder level</label><input v-model="itemForm.reorder_level" type="number" min="0" step="0.01" class="input" /></div>
            </div>
            <div>
                <label class="label">Image</label>
                <div class="flex flex-wrap items-center gap-3">
                    <img v-if="itemPhotoPreview" :src="itemPhotoPreview" alt="" class="size-16 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10" />
                    <input
                        ref="itemPhotoInput"
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        class="input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-500/10 file:px-3 file:py-1.5 file:text-sm file:font-semibold"
                        @change="onItemPhoto"
                    />
                </div>
                <p class="mt-1 text-xs text-slate-500">PNG, JPG or WebP, up to 5 MB.{{ editing ? ' Leave blank to keep the current image.' : '' }}</p>
                <p v-if="itemForm.errors.photo" class="field-error">{{ itemForm.errors.photo }}</p>
            </div>
            <div><label class="label">Note</label><textarea v-model="itemForm.note" rows="2" class="input" /></div>
            <label class="flex items-center gap-2 text-sm"><input v-model="itemForm.is_active" type="checkbox" class="rounded" /> Active</label>
            <div class="flex gap-2">
                <button class="btn btn-primary" :disabled="itemForm.processing"><Plus class="size-4" /> {{ editing ? 'Update' : 'Save' }}</button>
                <button v-if="editing" type="button" class="btn btn-ghost" @click="resetForms">Cancel</button>
            </div>
        </form>

        <form v-else-if="tab === 'suppliers'" class="card h-fit space-y-3 p-5" @submit.prevent="saveSupplier">
            <h3 class="font-semibold">{{ editing ? 'Edit supplier' : 'Add supplier' }}</h3>
            <div><label class="label">Name</label><input v-model="supplierForm.name" class="input" required /></div>
            <div><label class="label">Company</label><input v-model="supplierForm.company" class="input" /></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Phone</label><input v-model="supplierForm.phone" class="input" /></div>
                <div><label class="label">Email</label><input v-model="supplierForm.email" type="email" class="input" /></div>
            </div>
            <div><label class="label">Address</label><input v-model="supplierForm.address" class="input" /></div>
            <div><label class="label">Note</label><textarea v-model="supplierForm.note" rows="2" class="input" /></div>
            <label class="flex items-center gap-2 text-sm"><input v-model="supplierForm.is_active" type="checkbox" class="rounded" /> Active</label>
            <div class="flex gap-2">
                <button class="btn btn-primary" :disabled="supplierForm.processing">{{ editing ? 'Update' : 'Save' }}</button>
                <button v-if="editing" type="button" class="btn btn-ghost" @click="resetForms">Cancel</button>
            </div>
        </form>

        <form v-else-if="tab === 'warehouses'" class="card h-fit space-y-3 p-5" @submit.prevent="saveWarehouse">
            <h3 class="font-semibold">{{ editing ? 'Edit warehouse' : 'Add warehouse' }}</h3>
            <div><label class="label">Name</label><input v-model="warehouseForm.name" class="input" required /></div>
            <div class="grid grid-cols-2 gap-3">
                <div><label class="label">Code</label><input v-model="warehouseForm.code" class="input" /></div>
                <div><label class="label">Location</label><input v-model="warehouseForm.location" class="input" /></div>
            </div>
            <div><label class="label">Note</label><textarea v-model="warehouseForm.note" rows="2" class="input" /></div>
            <label class="flex items-center gap-2 text-sm"><input v-model="warehouseForm.is_active" type="checkbox" class="rounded" /> Active</label>
            <div class="flex gap-2">
                <button class="btn btn-primary" :disabled="warehouseForm.processing">{{ editing ? 'Update' : 'Save' }}</button>
                <button v-if="editing" type="button" class="btn btn-ghost" @click="resetForms">Cancel</button>
            </div>
        </form>

        <div v-else class="space-y-4">
            <form class="card space-y-3 p-5" @submit.prevent="saveFund">
                <h3 class="font-semibold">{{ editing ? 'Edit fund' : 'Add fund' }}</h3>
                <div><label class="label">Name</label><input v-model="fundForm.name" class="input" required placeholder="e.g. Main store fund" /></div>
                <div v-if="!editing"><label class="label">Opening balance</label><input v-model="fundForm.balance" type="number" min="0" step="0.01" class="input" /></div>
                <div><label class="label">Note</label><textarea v-model="fundForm.note" rows="2" class="input" /></div>
                <label class="flex items-center gap-2 text-sm"><input v-model="fundForm.is_active" type="checkbox" class="rounded" /> Active</label>
                <div class="flex gap-2">
                    <button class="btn btn-primary" :disabled="fundForm.processing">{{ editing ? 'Update' : 'Save' }}</button>
                    <button v-if="editing" type="button" class="btn btn-ghost" @click="resetForms">Cancel</button>
                </div>
            </form>
            <form class="card space-y-3 p-5" @submit.prevent="depositFundId && deposit(depositFundId)">
                <h3 class="font-semibold">Top up a fund</h3>
                <div>
                    <label class="label">Fund</label>
                    <select v-model="depositFundId" class="input">
                        <option disabled value="">Select</option>
                        <option v-for="f in funds" :key="f.id" :value="f.id">{{ f.name }} ({{ formatMoney(f.balance, true) }})</option>
                    </select>
                </div>
                <div><label class="label">Amount</label><input v-model="depositForm.amount" type="number" min="0.01" step="0.01" class="input" required /></div>
                <button type="submit" class="btn btn-secondary" :disabled="depositForm.processing || !depositFundId">Deposit</button>
            </form>
        </div>

        <!-- Lists -->
        <section class="card overflow-hidden">
            <ul v-if="tab === 'items'" class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="row in items" :key="row.id" class="flex items-start justify-between gap-3 px-4 py-3 text-sm">
                    <div class="flex min-w-0 items-center gap-3">
                        <img
                            v-if="row.photo_url"
                            :src="row.photo_url"
                            :alt="row.name"
                            class="size-11 shrink-0 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10"
                        />
                        <div v-else class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-xs font-semibold text-slate-400 dark:bg-white/5">IMG</div>
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ row.name }}</p>
                            <p class="text-xs text-slate-500">{{ row.sku || 'No SKU' }} · {{ row.unit }} · stock {{ row.stock_qty }} · cost {{ formatMoney(row.last_cost, true) }}</p>
                        </div>
                    </div>
                    <div class="flex gap-1">
                        <button type="button" class="btn-icon size-8" @click="editItem(row)"><Pencil class="size-4" /></button>
                        <button type="button" class="btn-icon size-8 text-rose-600" @click="destroy(`/inventory/items/${row.id}`)"><Trash2 class="size-4" /></button>
                    </div>
                </li>
                <li v-if="!items.length" class="px-4 py-8 text-center text-slate-400">No items yet.</li>
            </ul>
            <ul v-else-if="tab === 'suppliers'" class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="row in suppliers" :key="row.id" class="flex items-start justify-between gap-3 px-4 py-3 text-sm">
                    <div>
                        <p class="font-medium">{{ row.name }}</p>
                        <p class="text-xs text-slate-500">{{ row.company || '—' }} · {{ row.phone || 'No phone' }}</p>
                    </div>
                    <div class="flex gap-1">
                        <button type="button" class="btn-icon size-8" @click="editSupplier(row)"><Pencil class="size-4" /></button>
                        <button type="button" class="btn-icon size-8 text-rose-600" @click="destroy(`/inventory/suppliers/${row.id}`)"><Trash2 class="size-4" /></button>
                    </div>
                </li>
                <li v-if="!suppliers.length" class="px-4 py-8 text-center text-slate-400">No suppliers yet.</li>
            </ul>
            <ul v-else-if="tab === 'warehouses'" class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="row in warehouses" :key="row.id" class="flex items-start justify-between gap-3 px-4 py-3 text-sm">
                    <div>
                        <p class="font-medium">{{ row.name }}</p>
                        <p class="text-xs text-slate-500">{{ row.code || '—' }} · {{ row.location || 'No location' }}</p>
                    </div>
                    <div class="flex gap-1">
                        <button type="button" class="btn-icon size-8" @click="editWarehouse(row)"><Pencil class="size-4" /></button>
                        <button type="button" class="btn-icon size-8 text-rose-600" @click="destroy(`/inventory/warehouses/${row.id}`)"><Trash2 class="size-4" /></button>
                    </div>
                </li>
                <li v-if="!warehouses.length" class="px-4 py-8 text-center text-slate-400">No warehouses yet.</li>
            </ul>
            <ul v-else class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="row in funds" :key="row.id" class="flex items-start justify-between gap-3 px-4 py-3 text-sm">
                    <div>
                        <p class="font-medium">
                            {{ row.name }}
                            <span
                                v-if="String(fee_collection_fund_id) === String(row.id)"
                                class="ml-2 rounded-full bg-emerald-100 px-2 py-0.5 text-[10px] font-semibold uppercase text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-200"
                            >Fee default</span>
                        </p>
                        <p class="text-xs text-slate-500">Balance {{ formatMoney(row.balance, true) }}</p>
                    </div>
                    <div class="flex gap-1">
                        <button
                            v-if="String(fee_collection_fund_id) !== String(row.id)"
                            type="button"
                            class="btn btn-ghost text-xs"
                            @click="router.post(`/inventory/funds/${row.id}/fee-default`, {}, { preserveScroll: true })"
                        >Use for fees</button>
                        <button type="button" class="btn-icon size-8" @click="editFund(row)"><Pencil class="size-4" /></button>
                    </div>
                </li>
                <li v-if="!funds.length" class="px-4 py-8 text-center text-slate-400">No funds yet.</li>
            </ul>
        </section>
    </div>
</template>
