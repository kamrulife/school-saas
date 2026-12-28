<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, Plus, Wallet } from 'lucide-vue-next';
import EmptyState from '../../../Components/EmptyState.vue';
import FormField from '../../../Components/FormField.vue';
import Modal from '../../../Components/Modal.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { useAdminLang } from '../../../Utils/adminLang';
import { formatDate, formatMoney, today } from '../../../Utils/format';
import { useNetworkStore } from '../../../Stores/network';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    invoices: { type: Array, required: true },
    pagination: { type: Object, required: true },
    filters: { type: Object, required: true },
    lookups: { type: Object, required: true },
    funds: { type: Array, default: () => [] },
    default_fund_id: { type: [Number, String], default: '' },
    stats: { type: Array, default: () => [] },
    monthly_heads: { type: Array, default: () => [] },
    exam_heads: { type: Array, default: () => [] },
    class_fees: { type: Array, default: () => [] },
    fee_items: { type: Array, default: () => [] },
    trashed_invoices: { type: Array, default: () => [] },
});

const { t } = useAdminLang();
const network = useNetworkStore();
const toast = useToastStore();
const q = ref(props.filters.q ?? '');
const status = ref(props.filters.status ?? '');
const classId = ref(props.filters.class_id ?? '');
const feeItem = ref(props.filters.fee_item ?? '');
const fromDate = ref(props.filters.from_date ?? '');
const toDate = ref(props.filters.to_date ?? '');
const draftFromDate = ref(fromDate.value);
const draftToDate = ref(toDate.value);
const showDateModal = ref(false);
const showTrashModal = ref(false);
const selectedIds = ref([]);
const allSelected = computed(() => props.invoices.length > 0 && props.invoices.every((row) => selectedIds.value.includes(row.id)));
const showActionsMenu = ref(false);
function restoreInvoice(id) {
    router.post(`/fees/${id}/restore`, {}, {
        preserveScroll: true,
    });
}
function toggleAll(event) {
    selectedIds.value = event.target.checked ? props.invoices.map((row) => row.id) : [];
}
function runBulkAction(action) {
    showActionsMenu.value = false;
    if (selectedIds.value.length === 0) {
        return toast.info('Select at least one invoice.');
    }
    if (action === 'receipt') {
        window.open(`/print/receipts/bulk?ids=${selectedIds.value.join(',')}`, '_blank');
        return;
    }
    if (action === 'collect') {
        if (!network.online) return toast.info('Needs an internet connection.');
        if (selectedIds.value.length === 1) {
            const row = props.invoices.find((item) => item.id === selectedIds.value[0]);
            if (!row || row.due <= 0) return toast.info('Selected invoice is already paid.');
            openPay(row);
            return;
        }
        if (!window.confirm(`Collect full due for ${selectedIds.value.length} selected invoices?`)) return;
        router.post('/fees/bulk-collect', {
            ids: selectedIds.value,
            inventory_fund_id: props.default_fund_id || props.funds[0]?.id || '',
            method: 'cash',
            paid_on: today(),
        }, {
            preserveScroll: true,
            onSuccess: () => { selectedIds.value = []; },
        });
        return;
    }
    if (action === 'delete') {
        if (!window.confirm(`Delete ${selectedIds.value.length} selected invoice(s)?`)) return;
        router.post('/fees/bulk-delete', { ids: selectedIds.value }, {
            preserveScroll: true,
            onSuccess: () => { selectedIds.value = []; },
        });
    }
}
const showCreate = ref(false);
const showMonthly = ref(false);
const showExam = ref(false);
const paying = ref(null);

function currentMonth() {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
}

function classRows(headId) {
    const head = props.monthly_heads.find((item) => item.id === Number(headId));
    return (props.lookups.classes ?? []).map((item) => {
        const saved = props.class_fees.find((fee) => fee.class_id === item.id && fee.fee_head_id === Number(headId));
        return {
            id: item.id,
            label: item.label,
            selected: true,
            amount: saved ? saved.amount : (head?.amount || ''),
            charge_day: saved?.charge_day || 10,
        };
    });
}

const create = useForm({ student_id: '', class_id: '', fee_head_id: '', title: '', period: '', amount: '', discount: 0, due_on: '' });
const monthly = useForm({ month: currentMonth(), fee_head_id: '', classes: [] });
const examFees = useForm({ fee_head_id: '', classes: [] });
const pay = useForm({ amount: '', inventory_fund_id: '', method: 'cash', reference: '', paid_on: today(), note: '' });

const tone = { unpaid: 'pending', partial: 'queued', paid: 'success' };

function apply() {
    router.get('/fees', {
        q: q.value || undefined,
        status: status.value || undefined,
        class_id: classId.value || undefined,
        fee_item: feeItem.value || undefined,
        from_date: fromDate.value || undefined,
        to_date: toDate.value || undefined,
    }, { preserveState: true, replace: true });
}
function openDateModal() {
    draftFromDate.value = fromDate.value;
    draftToDate.value = toDate.value;
    showDateModal.value = true;
}
function applyDateFilter() {
    fromDate.value = draftFromDate.value;
    toDate.value = draftToDate.value;
    showDateModal.value = false;
    apply();
}
function clearDateFilter() {
    draftFromDate.value = '';
    draftToDate.value = '';
    fromDate.value = '';
    toDate.value = '';
    showDateModal.value = false;
    apply();
}
let debounce;
watch(q, () => { clearTimeout(debounce); debounce = setTimeout(apply, 350); });
watch([status, classId, feeItem], apply);

function openPay(row) {
    if (!network.online) return toast.info('Needs an internet connection.');
    paying.value = row;
    pay.defaults({
        amount: row.due,
        inventory_fund_id: props.default_fund_id || props.funds[0]?.id || '',
        method: 'cash',
        reference: '',
        paid_on: today(),
        note: '',
    });
    pay.reset();
}

function submitCreate() {
    create.post('/fees', { preserveScroll: true, onSuccess: () => (showCreate.value = false) });
}

const allClasses = computed(() => monthly.classes.length > 0 && monthly.classes.every((row) => row.selected));

function openMonthly() {
    const headId = monthly.fee_head_id || props.monthly_heads[0]?.id || '';
    monthly.fee_head_id = headId;
    monthly.month = monthly.month || currentMonth();
    monthly.classes = classRows(headId);
    monthly.clearErrors();
    showMonthly.value = true;
}

function onMonthlyHead(event) {
    monthly.fee_head_id = event.target.value;
    monthly.classes = classRows(event.target.value);
}

function toggleClasses(event) {
    monthly.classes.forEach((row) => { row.selected = event.target.checked; });
}

function submitMonthly() {
    monthly.classes.forEach((row) => {
        if (row.amount === '' || row.amount === null) row.amount = 0;
        if (!row.charge_day) row.charge_day = 10;
    });
    monthly.post('/fees/generate-monthly', { preserveScroll: true, onSuccess: () => (showMonthly.value = false) });
}

function examRows(headId) {
    const head = props.exam_heads.find((item) => item.id === Number(headId));
    return (props.lookups.classes ?? []).map((item) => {
        const saved = props.class_fees.find((fee) => fee.class_id === item.id && fee.fee_head_id === Number(headId));
        return {
            id: item.id,
            label: item.label,
            amount: saved ? saved.amount : (head?.amount || ''),
        };
    });
}

function openExam() {
    const headId = examFees.fee_head_id || props.exam_heads[0]?.id || '';
    examFees.fee_head_id = headId;
    examFees.classes = examRows(headId);
    examFees.clearErrors();
    showExam.value = true;
}

function onExamHead(event) {
    examFees.fee_head_id = event.target.value;
    examFees.classes = examRows(event.target.value);
}

function submitExam() {
    examFees.classes.forEach((row) => {
        if (row.amount === '' || row.amount === null) row.amount = 0;
    });
    examFees.post('/fees/exam-fees', { preserveScroll: true, onSuccess: () => (showExam.value = false) });
}

function submitPay() {
    pay.post(`/fees/${paying.value.id}/pay`, { preserveScroll: true, onSuccess: () => (paying.value = null) });
}

function onRowClick(row, event) {
    if (window.innerWidth >= 768) return;
    if (event.target.closest('input, button, a, label')) return;
    if (row.due > 0) openPay(row);
}

const selectedHead = computed(() => props.lookups.fee_heads?.find((h) => h.id === Number(create.fee_head_id)));
watch(selectedHead, (h) => { if (h && !create.amount) create.amount = h.amount; });
</script>

<template>
    <Head title="Fees" />
    <div class="flex h-[calc(100dvh-4.5rem)] flex-col md:block md:h-auto">
    <div class="shrink-0 pb-2 md:pb-0">
    <div class="mb-2 flex w-full items-center gap-1 sm:hidden">
        <Link href="/dues" class="btn btn-secondary flex-1 justify-center truncate !px-1.5 !py-1.5 !text-[11px]">Due</Link>
        <Link href="/r/fee-heads" class="btn btn-secondary flex-1 justify-center truncate !px-1.5 !py-1.5 !text-[11px]">Fee heads</Link>
        <button type="button" class="btn btn-secondary flex-1 justify-center truncate !px-1.5 !py-1.5 !text-[11px]" @click="openMonthly">{{ t('Generate monthly') }}</button>
        <button type="button" class="btn btn-secondary flex-1 justify-center truncate !px-1.5 !py-1.5 !text-[11px]" @click="openExam">{{ t('Exam fees') }}</button>
        <button type="button" class="btn btn-primary flex-1 justify-center truncate !px-1.5 !py-1.5 !text-[11px]" @click="showCreate = true"><Plus class="size-3 shrink-0" /> Invoice</button>
    </div>

    <PageHeader class="hidden sm:flex" title="Fees" subtitle="Create invoices and record cash, bKash, Nagad or bank payments.">
        <template #actions>
            <Link href="/dues" class="btn btn-secondary">Due list</Link>
            <Link href="/r/fee-heads" class="btn btn-secondary">Fee heads</Link>
            <button type="button" class="btn btn-secondary" @click="openMonthly">{{ t('Generate monthly') }}</button>
            <button type="button" class="btn btn-secondary" @click="openExam">{{ t('Exam fees') }}</button>
            <button type="button" class="btn btn-primary" @click="showCreate = true"><Plus class="size-[18px]" /> New invoice</button>
        </template>
    </PageHeader>

    <div class="mb-2 grid grid-cols-2 gap-1.5 sm:mb-4 sm:gap-3">
        <div v-for="s in stats" :key="s.label" class="card flex items-center justify-between gap-2 px-3 py-2 sm:block sm:p-4">
            <p class="text-[11px] font-medium text-slate-500 uppercase sm:text-xs">{{ s.label }}</p>
            <p class="text-sm font-bold sm:mt-1 sm:text-xl">{{ formatMoney(s.value, true) }}</p>
        </div>
    </div>

    <div class="mb-2 grid grid-cols-3 gap-1.5 sm:mb-4 sm:flex sm:flex-wrap sm:items-center sm:gap-2">
        <input v-model="q" type="search" placeholder="Invoice, student or ID" class="input w-full !px-2.5 !py-1.5 !text-xs sm:w-auto sm:max-w-xs sm:!px-3 sm:!py-2 sm:!text-sm" />
        <select v-model="status" class="input w-full appearance-none bg-none !px-2.5 !py-1.5 !text-xs sm:w-auto sm:!px-3 sm:!py-2 sm:!text-sm">
            <option value="">Status</option>
            <option value="unpaid">Unpaid</option>
            <option value="partial">Partial</option>
            <option value="paid">Paid</option>
        </select>
        <select v-model="classId" class="input w-full appearance-none bg-none !px-2.5 !py-1.5 !text-xs sm:w-auto sm:!px-3 sm:!py-2 sm:!text-sm">
            <option value="">Classes</option>
            <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
        </select>
        <select v-model="feeItem" class="input w-full appearance-none bg-none !px-2.5 !py-1.5 !text-xs sm:w-auto sm:!px-3 sm:!py-2 sm:!text-sm">
            <option value="">Fee items</option>
            <option v-for="item in fee_items" :key="item" :value="item">{{ item }}</option>
        </select>
        <button
            type="button"
            class="btn w-full justify-center whitespace-nowrap !px-2.5 !py-1.5 !text-xs sm:w-auto sm:!px-3.5 sm:!py-2 sm:!text-sm"
            :class="fromDate || toDate ? 'btn-primary' : 'btn-secondary'"
            @click="openDateModal"
        >
            Date
        </button>
        <button
            type="button"
            class="btn btn-secondary w-full justify-center whitespace-nowrap !px-2.5 !py-1.5 !text-xs sm:w-auto sm:!px-3.5 sm:!py-2 sm:!text-sm"
            @click="showTrashModal = true"
        >
            Trash <span v-if="trashed_invoices.length">({{ trashed_invoices.length }})</span>
        </button>
    </div>

    <div class="flex items-center justify-between">
        <div class="relative">
            <button type="button" class="btn btn-secondary !px-3 !py-1.5 !text-xs sm:!text-sm" @click="showActionsMenu = !showActionsMenu">
                Actions <span v-if="selectedIds.length">({{ selectedIds.length }})</span>
            </button>
            <div v-if="showActionsMenu" class="absolute left-0 z-30 mt-1 w-36 rounded-md border border-slate-200 bg-white py-1 shadow-lg dark:border-white/10 dark:bg-surface-dark">
                <button type="button" class="block w-full px-3 py-1.5 text-left text-sm hover:bg-slate-100 dark:hover:bg-white/5" @click="runBulkAction('receipt')">Receipt</button>
                <button type="button" class="block w-full px-3 py-1.5 text-left text-sm hover:bg-slate-100 dark:hover:bg-white/5" @click="runBulkAction('collect')">Collect</button>
                <button type="button" class="block w-full px-3 py-1.5 text-left text-sm text-rose-600 hover:bg-slate-100 dark:hover:bg-white/5" @click="runBulkAction('delete')">Delete</button>
            </div>
        </div>
    </div>
    </div>

    <div class="card flex min-h-0 flex-1 flex-col overflow-hidden md:block md:overflow-x-auto">
        <EmptyState v-if="invoices.length === 0" :icon="Wallet" title="No invoices" description="Create one for a student, or generate for a whole class." />
        <div v-else class="min-h-0 flex-1 overflow-x-hidden overflow-y-auto pb-24 md:overflow-visible md:pb-0">
        <table class="w-full text-left text-sm md:min-w-[720px]">
            <thead class="sticky top-0 z-10 border-b border-slate-100 bg-white text-xs text-slate-500 uppercase dark:border-white/5 dark:bg-surface-dark md:static">
                <tr>
                    <th class="w-8 px-2 py-2.5 md:px-4 md:py-3">
                        <input type="checkbox" class="size-4 accent-brand-600" :checked="allSelected" aria-label="Select all" @change="toggleAll" />
                    </th>
                    <th class="px-2.5 py-2.5 md:px-4 md:py-3">Invoice</th>
                    <th class="px-2.5 py-2.5 md:px-4 md:py-3">Student</th>
                    <th class="px-2.5 py-2.5 md:px-4 md:py-3">Amount</th>
                    <th class="px-2.5 py-2.5 md:px-4 md:py-3">Due</th>
                    <th class="hidden px-4 py-3 md:table-cell">Status</th>
                    <th class="hidden px-4 py-3 md:table-cell" />
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in invoices" :key="row.id" class="cursor-pointer md:cursor-default" @click="onRowClick(row, $event)">
                    <td class="px-2 py-2.5 md:px-4 md:py-3">
                        <div class="flex items-center gap-1.5">
                            <input v-model="selectedIds" type="checkbox" :value="row.id" class="size-4 shrink-0 accent-brand-600" />
                            <div class="text-[11px] leading-tight text-slate-500 md:hidden">
                                <p class="font-medium text-slate-700 dark:text-slate-200">{{ row.class_name || '-' }}</p>
                                <p v-if="row.roll">Roll {{ row.roll }}</p>
                            </div>
                        </div>
                    </td>
                    <td class="px-2.5 py-2.5 md:px-4 md:py-3">
                        <p class="hidden font-semibold md:block">{{ row.invoice_no }}</p>
                        <p class="text-xs font-medium text-slate-700 md:font-normal md:text-slate-500 dark:text-slate-300 md:dark:text-slate-400">{{ row.title }}{{ row.period ? ` · ${row.period}` : '' }}</p>
                    </td>
                    <td class="px-2.5 py-2.5 md:px-4 md:py-3">{{ row.student_name }} <span class="hidden text-xs text-slate-400 md:ml-1 md:inline">{{ row.student_uid }}</span></td>
                    <td class="px-2.5 py-2.5 whitespace-nowrap md:px-4 md:py-3">{{ formatMoney(row.amount, true) }}</td>
                    <td class="px-2.5 py-2.5 whitespace-nowrap md:px-4 md:py-3">{{ formatMoney(row.due, true) }}<p v-if="row.due_on" class="text-xs text-slate-400">{{ formatDate(row.due_on) }}</p></td>
                    <td class="hidden px-4 py-3 md:table-cell"><StatusBadge :status="tone[row.status]" :label="row.status" /></td>
                    <td class="hidden px-4 py-3 text-right whitespace-nowrap md:table-cell">
                        <a v-if="row.last_payment_id" :href="`/print/receipts/${row.id}`" target="_blank" class="btn btn-ghost">Receipt</a>
                        <button v-if="row.due > 0" type="button" class="btn btn-primary" @click="openPay(row)">Collect</button>
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>
    </div>
    <div v-if="pagination.last > 1" class="mt-4 flex justify-between">
        <Link v-if="pagination.prev" :href="pagination.prev" class="btn btn-ghost"><ChevronLeft class="size-4" /> Prev</Link>
        <span v-else />
        <Link v-if="pagination.next" :href="pagination.next" class="btn btn-ghost">Next <ChevronRight class="size-4" /></Link>
    </div>

    <Modal :show="showTrashModal" title="Deleted invoices" @close="showTrashModal = false">
        <p v-if="trashed_invoices.length === 0" class="text-sm text-slate-500">No deleted invoices found.</p>
        <div v-else class="max-h-80 space-y-2 overflow-y-auto">
            <div v-for="row in trashed_invoices" :key="row.id" class="flex items-center justify-between gap-3 rounded-md border border-slate-200 p-2.5 dark:border-white/10">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ row.student_name }} <span class="text-xs font-normal text-slate-500">({{ row.class_name || '-' }}{{ row.roll ? ` · Roll ${row.roll}` : '' }})</span></p>
                    <p class="truncate text-xs text-slate-500">{{ row.title }} · {{ formatMoney(row.amount, true) }}</p>
                </div>
                <button type="button" class="btn btn-primary shrink-0 !px-2.5 !py-1 !text-xs" @click="restoreInvoice(row.id)">Restore</button>
            </div>
        </div>
    </Modal>

    <Modal :show="showDateModal" title="Date range" @close="showDateModal = false">
        <form class="grid gap-3 sm:grid-cols-2" @submit.prevent="applyDateFilter">
            <FormField label="From Date">
                <input v-model="draftFromDate" type="date" class="input" />
            </FormField>
            <FormField label="To Date">
                <input v-model="draftToDate" type="date" class="input" />
            </FormField>
            <div class="flex justify-end gap-2 sm:col-span-2">
                <button type="button" class="btn btn-secondary" @click="clearDateFilter">Clear</button>
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </form>
    </Modal>

    <Modal :show="showCreate" title="New invoice" @close="showCreate = false">
        <form class="grid grid-cols-2 gap-3" @submit.prevent="submitCreate">
            <FormField label="Student" class="min-w-0">
                <select v-model="create.student_id" class="input w-full min-w-0">
                    <option value="">One class…</option>
                    <option v-for="s in lookups.students" :key="s.id" :value="s.id">{{ s.label }}</option>
                </select>
                <p class="mt-1 text-[11px] leading-tight text-slate-500">Leave empty to bill a whole class.</p>
            </FormField>
            <FormField label="Or class" class="min-w-0">
                <select v-model="create.class_id" class="input w-full min-w-0" :disabled="!!create.student_id">
                    <option value="">Select class</option>
                    <option v-for="c in lookups.classes" :key="c.id" :value="c.id">{{ c.label }}</option>
                </select>
            </FormField>
            <FormField label="Fee head" class="min-w-0">
                <select v-model="create.fee_head_id" class="input w-full min-w-0">
                    <option value="">Custom</option>
                    <option v-for="h in lookups.fee_heads" :key="h.id" :value="h.id">{{ h.label }}</option>
                </select>
            </FormField>
            <FormField label="Title" class="min-w-0"><input v-model="create.title" type="text" class="input w-full min-w-0" /></FormField>
            <FormField label="Amount" class="min-w-0" :error="create.errors.amount"><input v-model="create.amount" type="number" step="0.01" class="input w-full min-w-0" /></FormField>
            <FormField label="Discount" class="min-w-0"><input v-model="create.discount" type="number" step="0.01" class="input w-full min-w-0" /></FormField>
            <FormField label="Period" class="min-w-0"><input v-model="create.period" type="text" placeholder="2026-10" class="input w-full min-w-0" /></FormField>
            <FormField label="Due on" class="min-w-0"><input v-model="create.due_on" type="date" class="input w-full min-w-0" /></FormField>
            <p v-if="create.errors.student_id" class="field-error col-span-2">{{ create.errors.student_id }}</p>
            <div class="col-span-2 flex justify-end"><button class="btn btn-primary" :disabled="create.processing">Create</button></div>
        </form>
    </Modal>

    <Modal :show="showMonthly" wide :title="t('Generate monthly')" :description="t('Monthly tuition')" @close="showMonthly = false">
        <form class="space-y-4" @submit.prevent="submitMonthly">
            <div class="grid gap-3 sm:grid-cols-2">
                <FormField label="Month" :error="monthly.errors.month">
                    <input v-model="monthly.month" type="month" class="input" required />
                </FormField>
                <FormField label="Fee head" :error="monthly.errors.fee_head_id">
                    <select class="input" :value="monthly.fee_head_id" required @change="onMonthlyHead">
                        <option value="" disabled>Select</option>
                        <option v-for="head in monthly_heads" :key="head.id" :value="head.id">{{ head.label }}</option>
                    </select>
                </FormField>
            </div>
            <p v-if="!monthly_heads.length" class="text-sm text-slate-500">Add a fee head with frequency Monthly first.</p>
            <div v-else class="overflow-hidden rounded-md border border-[#d7e3db] dark:border-white/10">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th class="w-12 px-3 py-2">
                                <input type="checkbox" class="size-4 accent-white" :checked="allClasses" aria-label="Select all" @change="toggleClasses" />
                            </th>
                            <th class="px-3 py-2">Class</th>
                            <th class="px-3 py-2">{{ t('Monthly tuition') }}</th>
                            <th class="w-28 px-3 py-2">{{ t('Charge day') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        <tr v-for="row in monthly.classes" :key="row.id">
                            <td class="px-3 py-2">
                                <input v-model="row.selected" type="checkbox" class="size-4 accent-brand-600" />
                            </td>
                            <td class="px-3 py-2 font-medium">{{ row.label }}</td>
                            <td class="px-3 py-2">
                                <input v-model="row.amount" type="number" min="0" step="0.01" class="input" />
                            </td>
                            <td class="px-3 py-2">
                                <input v-model="row.charge_day" type="number" min="1" max="28" class="input" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-slate-500">Only monthly fee heads are billed here, on that day of the selected month. Exam fees are added when an exam is created.</p>
            <p v-if="monthly.errors.classes" class="field-error">{{ monthly.errors.classes }}</p>
            <div class="flex justify-end">
                <button class="btn btn-primary" :disabled="monthly.processing || !monthly_heads.length">{{ t('Generate monthly') }}</button>
            </div>
        </form>
    </Modal>

    <Modal :show="showExam" wide :title="t('Exam fees')" description="Different amount for each class. Saved here, added only when a school or board exam is created." @close="showExam = false">
        <form class="space-y-4" @submit.prevent="submitExam">
            <FormField label="Fee head" :error="examFees.errors.fee_head_id">
                <select class="input" :value="examFees.fee_head_id" required @change="onExamHead">
                    <option value="" disabled>Select</option>
                    <option v-for="head in exam_heads" :key="head.id" :value="head.id">{{ head.label }}</option>
                </select>
            </FormField>
            <p v-if="!exam_heads.length" class="text-sm text-slate-500">Add a fee head and set its frequency to Exam.</p>
            <div v-else class="overflow-hidden rounded-md border border-[#d7e3db] dark:border-white/10">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th class="px-3 py-2">Class</th>
                            <th class="px-3 py-2">{{ t('Exam fees') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        <tr v-for="row in examFees.classes" :key="row.id">
                            <td class="px-3 py-2 font-medium">{{ row.label }}</td>
                            <td class="px-3 py-2"><input v-model="row.amount" type="number" min="0" step="0.01" class="input" /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="text-xs text-slate-500">This is not billed every month. Creating a school or board exam adds it for that class. Class tests and online exams do not.</p>
            <p v-if="examFees.errors.classes" class="field-error">{{ examFees.errors.classes }}</p>
            <div class="flex justify-end">
                <button class="btn btn-primary" :disabled="examFees.processing || !exam_heads.length">Save</button>
            </div>
        </form>
    </Modal>

    <Modal :show="!!paying" title="Collect payment" @close="paying = null">
        <form v-if="paying" class="space-y-3" @submit.prevent="submitPay">
            <p class="text-sm text-slate-500">{{ paying.invoice_no }} · due {{ formatMoney(paying.due, true) }}</p>
            <FormField label="Deposit to fund" :error="pay.errors.inventory_fund_id" hint="Collected amount is added to this fund balance.">
                <select v-model="pay.inventory_fund_id" class="input" required>
                    <option disabled value="">Select fund</option>
                    <option v-for="f in funds" :key="f.id" :value="f.id">
                        {{ f.name }} ({{ formatMoney(f.balance, true) }})
                    </option>
                </select>
            </FormField>
            <FormField label="Amount" :error="pay.errors.amount"><input v-model="pay.amount" type="number" step="0.01" class="input" /></FormField>
            <FormField label="Method">
                <select v-model="pay.method" class="input">
                    <option value="cash">Cash</option>
                    <option value="bkash">bKash</option>
                    <option value="nagad">Nagad</option>
                    <option value="bank">Bank</option>
                    <option value="card">Card</option>
                    <option value="other">Other</option>
                </select>
            </FormField>
            <FormField label="Reference / Txn ID"><input v-model="pay.reference" type="text" class="input" /></FormField>
            <FormField label="Date"><input v-model="pay.paid_on" type="date" class="input" /></FormField>
            <div class="flex justify-end"><button class="btn btn-primary" :disabled="pay.processing || !pay.inventory_fund_id">Save & deposit to fund</button></div>
        </form>
    </Modal>
</template>
