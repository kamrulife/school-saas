<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, CloudOff, ListChecks, LoaderCircle, Pencil, Plus, RefreshCw, RotateCcw, Save, Search, Trash2, X } from 'lucide-vue-next';
import EmptyState from '../../../Components/EmptyState.vue';
import FormField from '../../../Components/FormField.vue';
import Modal from '../../../Components/Modal.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { currencyState, formatDate, formatMoney, timeAgo, titleCase, today } from '../../../Utils/format';
import { useNetworkStore } from '../../../Stores/network';
import { useSyncStore } from '../../../Stores/sync';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    entries: { type: Array, required: true },
    pagination: { type: Object, required: true },
    filters: { type: Object, required: true },
    categories: { type: Array, required: true },
    statuses: { type: Array, required: true },
    openCreate: { type: Boolean, default: false },
});

const network = useNetworkStore();
const sync = useSyncStore();
const toast = useToastStore();

/* ------------------------------ filters ------------------------------ */
const q = ref(props.filters.q ?? '');
const status = ref(props.filters.status ?? '');

let debounce;
function applyFilters() {
    // Offline we filter the already-loaded rows client-side (see `rows`).
    if (!network.online) return;
    router.get('/entries', { q: q.value || undefined, status: status.value || undefined }, { preserveState: true, preserveScroll: true, replace: true, only: ['entries', 'pagination', 'filters'] });
}
watch(q, () => {
    clearTimeout(debounce);
    debounce = setTimeout(applyFilters, 350);
});
watch(status, applyFilters);
onBeforeUnmount(() => clearTimeout(debounce));

const matches = (row) => {
    const term = q.value.trim().toLowerCase();
    const textOk = !term || row.title.toLowerCase().includes(term) || (row.notes ?? '').toLowerCase().includes(term);
    const statusOk = !status.value || row.status === status.value;
    return textOk && statusOk;
};

/* --------------------- merge server rows + offline queue --------------------- */
const rows = computed(() => {
    // Entries created offline and not yet on the server.
    const queued = sync.queuedCreates
        .map((item) => ({ ...item.payload, key: `q-${item.id}`, queueItem: item, queuedCreate: true }))
        .filter(matches);

    // Server rows, overlaid with any queued (not yet synced) edits.
    const server = props.entries
        .map((entry) => {
            const update = sync.queuedUpdates.get(entry.id);
            return update ? { ...entry, ...update.payload, key: `s-${entry.id}`, entryId: entry.id, queueItem: update } : { ...entry, key: `s-${entry.id}`, entryId: entry.id, queueItem: null };
        })
        .filter(matches);

    return [...queued, ...server];
});

const rowState = (row) => {
    if (!row.queueItem) return null;
    return row.queueItem.status === 'failed' ? 'failed' : 'queued';
};

/* ------------------------------- form modal ------------------------------- */
const showForm = ref(false);
const editing = ref(null); // { kind: 'server', id } | { kind: 'queued', item }
const clientErrors = ref({});

const blank = () => ({ title: '', category: 'general', amount: '', status: 'pending', entry_date: today(), notes: '' });
const form = useForm(blank());

const errors = computed(() => ({ ...form.errors, ...clientErrors.value }));

function openNew() {
    editing.value = null;
    clientErrors.value = {};
    form.defaults(blank()).reset();
    form.clearErrors();
    showForm.value = true;
}

function openEdit(row) {
    clientErrors.value = {};
    form.clearErrors();

    const values = {
        title: row.title,
        category: row.category,
        amount: row.amount,
        status: row.status,
        entry_date: row.entry_date,
        notes: row.notes ?? '',
    };
    form.defaults(values).reset();

    editing.value = row.queuedCreate ? { kind: 'queued', item: row.queueItem } : { kind: 'server', id: row.entryId, queuedItem: row.queueItem };
    showForm.value = true;
}

function openQueueItem(item) {
    // Fix a failed / pending operation straight from the queue panel.
    const payload = item.payload;
    clientErrors.value = {};
    form.clearErrors();
    form.defaults({ ...blank(), ...payload, notes: payload.notes ?? '' }).reset();
    editing.value = { kind: 'queued', item };
    showForm.value = true;
}

function closeForm() {
    showForm.value = false;
}

function validate() {
    const e = {};
    if (!form.title.trim()) e.title = 'Title is required.';
    if (form.amount === '' || form.amount === null || Number.isNaN(Number(form.amount)) || Number(form.amount) < 0) e.amount = 'Enter a valid amount (0 or more).';
    if (!form.entry_date) e.entry_date = 'Date is required.';
    clientErrors.value = e;
    return Object.keys(e).length === 0;
}

const payload = () => ({
    title: form.title.trim(),
    category: form.category,
    amount: Number(form.amount),
    status: form.status,
    entry_date: form.entry_date,
    notes: form.notes?.trim() || null,
});

async function submit() {
    if (!validate()) return;
    const data = payload();

    // 1) editing something that only exists in the local queue
    if (editing.value?.kind === 'queued') {
        await sync.updateQueued(editing.value.item.id, data);
        closeForm();
        if (network.online) sync.sync();
        return;
    }

    // 2) offline → save to IndexedDB, sync later
    if (!network.online) {
        if (editing.value?.kind === 'server') await sync.queueEntryUpdate(editing.value.id, data);
        else await sync.queueEntryCreate(data);
        closeForm();
        return;
    }

    // 3) online → normal Inertia submission
    // Remember what we're sending: if the request dies with a network error (Wi-Fi dropped
    // mid-submit, server down) we fall back to the offline queue instead of losing the data.
    inflight = { data, serverId: editing.value?.kind === 'server' ? editing.value.id : null };

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            closeForm();
            // A queued edit for this same record is now obsolete (server has the newer data).
            if (editing.value?.kind === 'server' && editing.value.queuedItem) sync.discard(editing.value.queuedItem.id);
        },
        onFinish: () => {
            inflight = null;
        },
    };

    if (editing.value?.kind === 'server') form.put(`/entries/${editing.value.id}`, options);
    else form.post('/entries', options);
}

let inflight = null;
let offException;

onMounted(() => {
    offException = router.on('exception', async () => {
        if (!inflight) return;
        const { data, serverId } = inflight;
        inflight = null;

        if (serverId != null) await sync.queueEntryUpdate(serverId, data);
        else await sync.queueEntryCreate(data);
        closeForm();
    });
});
onBeforeUnmount(() => offException?.());

/* ------------------------------ delete / discard ------------------------------ */
function remove(row) {
    if (row.queuedCreate) {
        if (window.confirm('Discard this unsynced entry?')) sync.discard(row.queueItem.id);
        return;
    }
    if (!network.online) return toast.info('Deleting needs an internet connection.');
    if (window.confirm(`Delete “${row.title}”? This cannot be undone.`)) {
        router.delete(`/entries/${row.entryId}`, { preserveScroll: true });
    }
}

/* --------------------------------- misc --------------------------------- */
const hasFilters = computed(() => !!q.value || !!status.value);

const flattenErrors = (errs) => Object.values(errs ?? {}).flat();

onMounted(() => {
    if (props.openCreate) {
        openNew();
        // Drop ?new=1 so a refresh doesn't pop the form again.
        window.history.replaceState(window.history.state, '', '/entries');
    }
});

const queueOpen = computed(() => sync.items.length > 0);
</script>

<template>
    <Head title="Entries" />

    <PageHeader title="Entries" :subtitle="`${pagination.total} total${hasFilters ? ' · filtered' : ''}`">
        <template #actions>
            <button type="button" class="btn btn-primary" @click="openNew"><Plus class="size-[18px]" /> New entry</button>
        </template>
    </PageHeader>

    <!-- Offline queue -->
    <Transition name="fade">
        <section v-if="queueOpen" class="card mb-4 overflow-hidden border-violet-500/30 sm:mb-5 dark:border-violet-400/20" aria-label="Offline sync queue">
            <header class="flex flex-wrap items-center justify-between gap-3 bg-violet-500/5 px-4 py-3.5 sm:px-5">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex size-9 items-center justify-center rounded-xl bg-violet-500/15 text-violet-600 dark:text-violet-300"><CloudOff class="size-[18px]" /></span>
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Offline queue</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ network.online ? 'Ready to sync' : 'Will sync automatically when you are back online' }}</p>
                    </div>
                </div>
                <button type="button" class="btn btn-secondary px-3.5 py-2" :disabled="sync.syncing || !network.online || sync.pendingCount === 0" @click="sync.sync({ manual: true })">
                    <RefreshCw class="size-4" :class="sync.syncing ? 'animate-spin' : ''" /> Sync now
                </button>
            </header>

            <ul class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="item in sync.items" :key="item.id" class="flex flex-wrap items-start gap-x-3 gap-y-2 px-4 py-3 sm:px-5">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium text-slate-900 dark:text-slate-100">{{ item.label }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Saved {{ timeAgo(item.queuedAt) }}<span v-if="item.attempts"> · {{ item.attempts }} retries</span></p>
                        <ul v-if="item.status === 'failed'" class="mt-1.5 space-y-0.5 text-xs text-rose-600 dark:text-rose-400">
                            <li v-for="(msg, i) in flattenErrors(item.errors)" :key="i">{{ msg }}</li>
                            <li v-if="!item.errors">{{ item.message }}</li>
                        </ul>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <StatusBadge :status="item.status === 'failed' ? 'failed' : 'queued'" :label="item.status === 'failed' ? 'Needs attention' : 'Queued'" />
                        <button type="button" class="btn-icon size-8" title="Edit" @click="openQueueItem(item)"><Pencil class="size-4" /></button>
                        <button v-if="item.status === 'failed'" type="button" class="btn-icon size-8" title="Retry" :disabled="!network.online" @click="sync.retry(item.id)"><RotateCcw class="size-4" /></button>
                        <button type="button" class="btn-icon size-8 hover:text-rose-600" title="Discard" @click="sync.discard(item.id)"><X class="size-4" /></button>
                    </div>
                </li>
            </ul>
        </section>
    </Transition>

    <!-- Filters -->
    <div class="mb-4 flex flex-col gap-3 sm:mb-5 sm:flex-row sm:items-center">
        <div class="relative flex-1 sm:max-w-sm">
            <Search class="pointer-events-none absolute top-1/2 left-3.5 size-[18px] -translate-y-1/2 text-slate-400" />
            <input v-model="q" type="search" placeholder="Search entries…" class="input pl-10" aria-label="Search entries" />
        </div>
        <div class="no-scrollbar -mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0" role="group" aria-label="Filter by status">
            <button
                v-for="option in ['', ...statuses]"
                :key="option || 'all'"
                type="button"
                class="shrink-0 cursor-pointer rounded-full border px-4 py-2 text-sm font-semibold transition active:scale-95"
                :class="status === option ? 'border-transparent bg-brand-600 text-white shadow-md shadow-brand-500/25' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-300 dark:hover:bg-white/10'"
                @click="status = option"
            >
                {{ option ? titleCase(option) : 'All' }}
            </button>
        </div>
    </div>

    <!-- List -->
    <div class="card overflow-hidden">
        <EmptyState v-if="rows.length === 0" :icon="ListChecks" :title="hasFilters ? 'No matching entries' : 'No entries yet'" :description="hasFilters ? 'Try a different search or filter.' : 'Create your first entry. It works even without internet.'">
            <button v-if="!hasFilters" type="button" class="btn btn-primary" @click="openNew"><Plus class="size-[18px]" /> New entry</button>
        </EmptyState>

        <template v-else>
            <!-- Desktop table -->
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 bg-slate-50/70 text-xs tracking-wide text-slate-500 uppercase dark:border-white/5 dark:bg-white/[0.02] dark:text-slate-400">
                            <th class="px-5 py-3 font-semibold">Entry</th>
                            <th class="px-5 py-3 font-semibold">Category</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3 text-right font-semibold">Amount</th>
                            <th class="px-5 py-3 text-right font-semibold"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        <tr v-for="row in rows" :key="row.key" class="transition hover:bg-slate-50/70 dark:hover:bg-white/[0.02]" :class="rowState(row) ? 'bg-violet-500/[0.04]' : ''">
                            <td class="px-5 py-3.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-medium text-slate-900 dark:text-slate-100">{{ row.title }}</span>
                                    <StatusBadge v-if="rowState(row)" :status="rowState(row) === 'failed' ? 'failed' : 'queued'" :label="rowState(row) === 'failed' ? 'Needs attention' : 'Queued'" />
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ formatDate(row.entry_date) }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-300">{{ titleCase(row.category) }}</td>
                            <td class="px-5 py-3.5"><StatusBadge :status="row.status" /></td>
                            <td class="px-5 py-3.5 text-right font-medium text-slate-900 tabular-nums dark:text-slate-100">{{ formatMoney(row.amount, true) }}</td>
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end gap-1">
                                    <button type="button" class="btn-icon size-9" aria-label="Edit" @click="openEdit(row)"><Pencil class="size-4" /></button>
                                    <button type="button" class="btn-icon size-9 hover:text-rose-600" :aria-label="row.queuedCreate ? 'Discard' : 'Delete'" @click="remove(row)"><Trash2 class="size-4" /></button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Mobile cards -->
            <ul class="divide-y divide-slate-100 md:hidden dark:divide-white/5">
                <li v-for="row in rows" :key="row.key" class="px-4 py-3.5" :class="rowState(row) ? 'bg-violet-500/[0.04]' : ''">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[15px] leading-snug font-semibold text-slate-900 dark:text-slate-100">{{ row.title }}</p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ titleCase(row.category) }} · {{ formatDate(row.entry_date) }}</p>
                        </div>
                        <p class="shrink-0 text-[15px] font-bold text-slate-900 tabular-nums dark:text-white">{{ formatMoney(row.amount) }}</p>
                    </div>
                    <div class="mt-2.5 flex items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <StatusBadge :status="row.status" />
                            <StatusBadge v-if="rowState(row)" :status="rowState(row) === 'failed' ? 'failed' : 'queued'" :label="rowState(row) === 'failed' ? 'Needs attention' : 'Queued'" />
                        </div>
                        <div class="flex gap-1">
                            <button type="button" class="btn-icon size-9" aria-label="Edit" @click="openEdit(row)"><Pencil class="size-[18px]" /></button>
                            <button type="button" class="btn-icon size-9 hover:text-rose-600" :aria-label="row.queuedCreate ? 'Discard' : 'Delete'" @click="remove(row)"><Trash2 class="size-[18px]" /></button>
                        </div>
                    </div>
                </li>
            </ul>
        </template>

        <!-- Pagination -->
        <footer v-if="pagination.last > 1" class="flex items-center justify-between border-t border-slate-100 px-4 py-3 text-sm sm:px-5 dark:border-white/5">
            <span class="text-slate-500 dark:text-slate-400">Page {{ pagination.current }} of {{ pagination.last }}</span>
            <div class="flex gap-2">
                <Link v-if="pagination.prev" :href="pagination.prev" preserve-scroll class="btn btn-secondary px-3 py-2"><ChevronLeft class="size-4" /> Prev</Link>
                <Link v-if="pagination.next" :href="pagination.next" preserve-scroll class="btn btn-secondary px-3 py-2">Next <ChevronRight class="size-4" /></Link>
            </div>
        </footer>
    </div>

    <!-- Create / edit -->
    <Modal :show="showForm" :title="editing ? 'Edit entry' : 'New entry'" :description="!network.online ? 'You are offline — this will be saved on your device and synced later.' : editing?.kind === 'queued' ? 'Updating a change that has not synced yet.' : ''" @close="closeForm">
        <form class="space-y-4" novalidate @submit.prevent="submit">
            <FormField label="Title" for="title" :error="errors.title">
                <input id="title" v-model="form.title" type="text" maxlength="160" placeholder="e.g. Wholesale order" class="input" :class="{ 'input-error': errors.title }" autofocus />
            </FormField>

            <div class="grid grid-cols-2 gap-4">
                <FormField :label="`Amount (${currencyState.code})`" for="amount" :error="errors.amount">
                    <input id="amount" v-model="form.amount" type="number" inputmode="decimal" min="0" step="0.01" placeholder="0.00" class="input" :class="{ 'input-error': errors.amount }" />
                </FormField>
                <FormField label="Date" for="entry_date" :error="errors.entry_date">
                    <input id="entry_date" v-model="form.entry_date" type="date" class="input" :class="{ 'input-error': errors.entry_date }" />
                </FormField>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <FormField label="Category" for="category" :error="errors.category">
                    <select id="category" v-model="form.category" class="input">
                        <option v-for="c in categories" :key="c" :value="c">{{ titleCase(c) }}</option>
                    </select>
                </FormField>
                <FormField label="Status" for="status" :error="errors.status">
                    <select id="status" v-model="form.status" class="input">
                        <option v-for="s in statuses" :key="s" :value="s">{{ titleCase(s) }}</option>
                    </select>
                </FormField>
            </div>

            <FormField label="Notes" for="notes" :error="errors.notes">
                <textarea id="notes" v-model="form.notes" rows="3" maxlength="2000" placeholder="Optional details…" class="input resize-none" />
            </FormField>

            <div class="flex flex-col-reverse gap-2.5 pt-2 sm:flex-row sm:justify-end">
                <button type="button" class="btn btn-secondary" @click="closeForm">Cancel</button>
                <button type="submit" class="btn btn-primary" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" />
                    <component :is="network.online ? Save : CloudOff" v-else class="size-[18px]" />
                    {{ form.processing ? 'Saving…' : network.online ? 'Save entry' : 'Save offline' }}
                </button>
            </div>
        </form>
    </Modal>
</template>
