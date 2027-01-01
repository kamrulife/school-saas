<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { ChevronDown, ChevronLeft, ChevronRight, LoaderCircle, Pencil, Plus, Save, Trash2 } from 'lucide-vue-next';
import EmptyState from '../../../Components/EmptyState.vue';
import FormField from '../../../Components/FormField.vue';
import Modal from '../../../Components/Modal.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import StatusBadge from '../../../Components/StatusBadge.vue';
import { useNetworkStore } from '../../../Stores/network';
import { useToastStore } from '../../../Stores/toast';
import { useAdminLang } from '../../../Utils/adminLang';
import { formatDate, formatMoney, titleCase, today } from '../../../Utils/format';

const { t } = useAdminLang();

const props = defineProps({
    resource: { type: String, required: true },
    schema: { type: Object, required: true },
    rows: { type: Array, required: true },
    pagination: { type: Object, required: true },
    query: { type: Object, required: true },
    lookups: { type: Object, default: () => ({}) },
    canManage: { type: Boolean, default: false },
    stats: { type: Array, default: () => [] },
});

const network = useNetworkStore();
const toast = useToastStore();
const q = ref(props.query.q ?? '');
const filters = ref({ ...props.query });

const showForm = ref(false);
const editing = ref(null);

function isTickerText(field) {
    return props.resource === 'web-links' && field.key === 'title' && form.group === 'ticker';
}

function fieldLabel(field) {
    return isTickerText(field) ? 'Scrolling text' : field.label;
}

function defaultValue(field) {
    if (field.default === '@today') return today();
    if (field.default === '@plus14') {
        const d = new Date();
        d.setDate(d.getDate() + 14);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    }
    if (field.default === '@current') {
        return props.lookups.sessions?.find((s) => s.current)?.id ?? '';
    }
    if (field.type === 'checkbox') return !!field.default;
    if (isUpload(field)) return null;
    return field.default ?? '';
}

const isUpload = (field) => field.type === 'image' || field.type === 'file';
const uploadFields = computed(() => props.schema.fields.filter(isUpload));

function blank() {
    return {
        ...Object.fromEntries(props.schema.fields.map((f) => [f.key, defaultValue(f)])),
        ...Object.fromEntries(uploadFields.value.map((f) => [`remove_${f.key}`, false])),
    };
}

const fileInputs = ref({});

function pickFile(field, event) {
    form[field.key] = event.target.files?.[0] ?? null;
    if (form[field.key]) form[`remove_${field.key}`] = false;
}

function previewOf(field) {
    const picked = form[field.key];
    if (picked instanceof File) return field.type === 'image' ? URL.createObjectURL(picked) : null;
    if (form[`remove_${field.key}`]) return null;
    return editing.value?.[`${field.key}_url`] ?? null;
}

const form = useForm(blank());

function optionsFor(field) {
    if (field.options) return field.options;
    let list = props.lookups[field.source] ?? [];
    if (field.dependsOn && form[field.dependsOn]) {
        list = list.filter((o) => o.parent === Number(form[field.dependsOn]) || o.parent == null);
    } else if (field.dependsOn && !form[field.dependsOn]) {
        list = [];
    }
    return list.map((o) => ({ value: o.id, label: o.label }));
}

// When a parent select changes, clear dependent fields so stale IDs are not saved.
watch(
    () => props.schema.fields.filter((f) => f.dependsOn).map((f) => form[f.dependsOn]),
    () => {
        for (const field of props.schema.fields) {
            if (!field.dependsOn) continue;
            const parent = form[field.dependsOn];
            if (!parent) {
                form[field.key] = '';
                continue;
            }
            const ok = (props.lookups[field.source] ?? []).some(
                (o) => o.id === Number(form[field.key]) && (o.parent === Number(parent) || o.parent == null),
            );
            if (form[field.key] && !ok) form[field.key] = '';
        }
    },
);

function lookupLabel(source, id, empty) {
    if (id == null || id === '') return empty ?? '—';
    return props.lookups[source]?.find((o) => o.id === id)?.label ?? id;
}

function cell(row, col) {
    const value = row[col.key];
    if (col.type === 'money') return formatMoney(value, true);
    if (col.type === 'date') return formatDate(value) || (col.empty ?? '—');
    if (col.type === 'time') return value ? String(value).slice(0, 5) : '—';
    if (col.type === 'bool') return value ? 'Yes' : 'No';
    if (col.type === 'lookup') return lookupLabel(col.source, value, col.empty);
    if (col.type === 'badge') return value;
    return value ?? (col.empty ?? '—');
}

function badgeStatus(col, value) {
    const map = { pending: 'pending', approved: 'success', rejected: 'failed', paid: 'success', unpaid: 'pending', partial: 'queued', active: 'success', inactive: 'pending', present: 'success', absent: 'failed', late: 'queued', leave: 'pending', income: 'success', expense: 'failed' };
    return map[value] ?? value;
}

function apply() {
    if (!network.online) return;
    const payload = { q: q.value || undefined };
    for (const f of props.schema.filters ?? []) payload[f.key] = filters.value[f.key] || undefined;
    router.get(`/r/${props.resource}`, payload, { preserveState: true, replace: true });
}

let debounce;
watch(q, () => {
    clearTimeout(debounce);
    debounce = setTimeout(apply, 350);
});

function guard() {
    if (network.online) return true;
    toast.info('This action needs an internet connection.');
    return false;
}

function clearFileInputs() {
    Object.values(fileInputs.value).forEach((el) => el && (el.value = ''));
}

function openNew() {
    if (!guard()) return;
    clearFileInputs();
    editing.value = null;
    form.defaults(blank());
    form.reset();
    showForm.value = true;
}

function openEdit(row) {
    if (!guard()) return;
    clearFileInputs();
    editing.value = row;
    const values = blank();
    for (const f of props.schema.fields) {
        if (isUpload(f)) continue;
        values[f.key] = f.type === 'checkbox' ? !!row[f.key] : (row[f.key] ?? '');
        if (f.type === 'time' && values[f.key]) values[f.key] = String(values[f.key]).slice(0, 5);
    }
    form.defaults(values);
    form.reset();
    showForm.value = true;
}

function normalizeForm(data) {
    const next = { ...data };
    // FormData turns booleans into "true"/"false", which Laravel's boolean rule rejects — send 1/0.
    for (const f of props.schema.fields) {
        if (f.type === 'checkbox') next[f.key] = next[f.key] ? 1 : 0;
    }
    if (editing.value) next._method = 'put';
    return next;
}

function submit() {
    const options = { preserveScroll: true, onSuccess: () => (showForm.value = false) };
    if (uploadFields.value.length) {
        // Browsers cannot send files with PUT; Laravel reads `_method` from a multipart POST instead.
        const url = editing.value ? `/r/${props.resource}/${editing.value.id}` : `/r/${props.resource}`;
        form.transform(normalizeForm).post(url, { ...options, forceFormData: true });
        return;
    }
    form.transform(normalizeForm).post(editing.value ? `/r/${props.resource}/${editing.value.id}` : `/r/${props.resource}`, options);
}

function remove(row) {
    if (!guard()) return;
    if (window.confirm(`Delete this ${props.schema.one}?`)) router.delete(`/r/${props.resource}/${row.id}`, { preserveScroll: true });
}

function actionHref(tpl, row) {
    return tpl.replaceAll('{id}', row.id);
}

const isExamRoutine = computed(() => props.resource === 'exam-routines');
const selectedIds = ref([]);
const showActionMenu = ref(false);

watch(
    () => props.rows,
    () => {
        selectedIds.value = [];
        showActionMenu.value = false;
    },
);

const selectedRows = computed(() => props.rows.filter((r) => selectedIds.value.includes(r.id)));
const allSelected = computed(() => props.rows.length > 0 && props.rows.every((r) => selectedIds.value.includes(r.id)));

function toggleSelectAll() {
    selectedIds.value = allSelected.value ? [] : props.rows.map((r) => r.id);
}

function toggleSelect(id) {
    selectedIds.value = selectedIds.value.includes(id)
        ? selectedIds.value.filter((x) => x !== id)
        : [...selectedIds.value, id];
}

function editSelected() {
    if (selectedRows.value.length !== 1) return;
    showActionMenu.value = false;
    openEdit(selectedRows.value[0]);
}

function deleteSelected() {
    if (!guard() || selectedRows.value.length === 0) return;
    showActionMenu.value = false;
    const count = selectedRows.value.length;
    if (!window.confirm(`Delete ${count} selected ${props.schema.one}${count > 1 ? 's' : ''}?`)) return;
    const ids = [...selectedIds.value];
    selectedIds.value = [];
    ids.forEach((id) => {
        router.delete(`/r/${props.resource}/${id}`, { preserveScroll: true });
    });
}

const title = computed(() => props.schema.title);
</script>

<template>
    <Head :title="title" />
    <PageHeader :title="title" :subtitle="schema.description">
        <template #actions>
            <Link v-for="link in schema.links ?? []" :key="link.href" :href="link.href" class="btn btn-secondary">{{ link.label }}</Link>
            <button v-if="canManage" type="button" class="btn btn-primary" @click="openNew"><Plus class="size-[18px]" /> Add {{ schema.one }}</button>
        </template>
    </PageHeader>

    <div v-if="stats.length" class="mb-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div v-for="s in stats" :key="s.label" class="rounded-md border border-[#d7e3db] border-l-[3px] border-l-[#006A4E] bg-white px-4 py-3 shadow-sm dark:border-white/10 dark:bg-surface-dark">
            <p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">{{ s.label }}</p>
            <p class="mt-1 text-xl font-bold text-[#06382c] tabular-nums dark:text-white">{{ s.type === 'money' ? formatMoney(s.value, true) : s.value }}</p>
        </div>
    </div>

    <div class="mb-3 flex flex-wrap items-center gap-2 rounded-md border border-[#d7e3db] bg-[#f4faf6] px-3 py-3 dark:border-white/10 dark:bg-white/5">
        <input v-if="schema.fields && query" v-model="q" type="search" :placeholder="t('Search')" class="input max-w-xs bg-white" />
        <template v-for="f in schema.filters ?? []" :key="f.key">
            <input v-if="f.type === 'date'" v-model="filters[f.key]" type="date" class="input w-auto bg-white" @change="apply" />
            <select v-else v-model="filters[f.key]" class="input w-auto bg-white" @change="apply">
                <option value="">{{ f.label }}</option>
                <option v-for="o in f.options ?? (lookups[f.source] ?? []).map((x) => ({ value: x.id, label: x.label }))" :key="o.value" :value="o.value">{{ o.label }}</option>
            </select>
        </template>
    </div>

    <div class="overflow-hidden rounded-md border border-[#d7e3db] bg-white shadow-sm dark:border-white/10 dark:bg-surface-dark">
        <header class="flex items-center gap-2 border-b border-[#e4eee8] bg-[#f4faf6] px-4 py-3 dark:border-white/10 dark:bg-white/5">
            <span class="h-4 w-1 rounded-sm bg-[#006A4E]" />
            <h2 class="text-sm font-bold text-[#06382c] dark:text-white">{{ t('List') }}</h2>
            <div v-if="isExamRoutine && canManage && rows.length > 0" class="relative ml-auto">
                <button
                    type="button"
                    class="btn btn-secondary px-3 py-1.5 text-xs"
                    :disabled="selectedIds.length === 0"
                    :class="selectedIds.length === 0 ? 'cursor-not-allowed opacity-50' : ''"
                    @click="showActionMenu = !showActionMenu"
                >
                    Action{{ selectedIds.length ? ` (${selectedIds.length})` : '' }}
                    <ChevronDown class="size-3.5" />
                </button>
                <div
                    v-if="showActionMenu && selectedIds.length > 0"
                    class="absolute right-0 z-20 mt-1.5 w-36 rounded-md border border-slate-200 bg-white py-1 shadow-lg dark:border-white/10 dark:bg-surface-dark"
                >
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-40 dark:text-slate-200 dark:hover:bg-white/5"
                        :disabled="selectedIds.length !== 1"
                        @click="editSelected"
                    >
                        <Pencil class="size-3.5" /> Edit
                    </button>
                    <button
                        type="button"
                        class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
                        @click="deleteSelected"
                    >
                        <Trash2 class="size-3.5" /> Delete
                    </button>
                </div>
            </div>
        </header>
        <EmptyState v-if="rows.length === 0" title="Nothing here yet" :description="`Add the first ${schema.one}.`" />
        <template v-else-if="isExamRoutine">
            <!-- Mobile card list -->
            <ul class="divide-y divide-slate-100 sm:hidden dark:divide-white/5">
                <li v-for="row in rows" :key="row.id" class="flex items-start gap-3 px-4 py-3">
                    <input
                        v-if="canManage"
                        type="checkbox"
                        :checked="selectedIds.includes(row.id)"
                        class="mt-1 size-4 shrink-0 rounded accent-[#006A4E]"
                        @change="toggleSelect(row.id)"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-slate-900 break-words dark:text-white">
                            {{ cell(row, schema.columns[0]) }}
                            <span v-if="schema.columns[1]" class="font-normal text-slate-600 dark:text-slate-300"> — {{ cell(row, schema.columns[1]) }}</span>
                        </p>
                        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                            <span v-if="schema.columns[2]">{{ schema.columns[2].label }}: {{ cell(row, schema.columns[2]) }}</span>
                            <span v-if="schema.columns[3]">{{ schema.columns[3].label }}: {{ cell(row, schema.columns[3]) }}</span>
                            <span v-if="schema.columns[4]">{{ schema.columns[4].label }}: {{ cell(row, schema.columns[4]) }}</span>
                        </div>
                    </div>
                </li>
            </ul>
            <!-- Desktop table -->
            <div class="hidden overflow-x-auto sm:block">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="border-b border-slate-100 text-xs tracking-wide text-slate-500 uppercase dark:border-white/5">
                        <tr>
                            <th v-if="canManage" class="w-10 px-4 py-3">
                                <input type="checkbox" :checked="allSelected" class="size-4 rounded accent-[#006A4E]" @change="toggleSelectAll" />
                            </th>
                            <th v-for="col in schema.columns" :key="col.key" class="px-4 py-3 font-semibold">{{ col.label }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        <tr v-for="row in rows" :key="row.id" class="hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                            <td v-if="canManage" class="px-4 py-3">
                                <input type="checkbox" :checked="selectedIds.includes(row.id)" class="size-4 rounded accent-[#006A4E]" @change="toggleSelect(row.id)" />
                            </td>
                            <td v-for="col in schema.columns" :key="col.key" class="px-4 py-3" :class="col.primary ? 'font-semibold text-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-300'">
                                {{ cell(row, col) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
        <div v-else class="overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-slate-100 text-xs tracking-wide text-slate-500 uppercase dark:border-white/5">
                <tr>
                    <th v-for="col in schema.columns" :key="col.key" class="px-4 py-3 font-semibold">{{ col.label }}</th>
                    <th v-if="canManage || (schema.rowActions ?? []).length" class="px-4 py-3" />
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in rows" :key="row.id" class="hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                    <td v-for="col in schema.columns" :key="col.key" class="px-4 py-3" :class="col.primary ? 'font-semibold text-slate-900 dark:text-white' : 'text-slate-600 dark:text-slate-300'">
                        <StatusBadge v-if="col.type === 'badge'" :status="badgeStatus(col, row[col.key])" :label="(col.options ?? []).find((o) => o.value == row[col.key])?.label ?? titleCase(row[col.key])" />
                        <template v-else-if="col.type === 'image'">
                            <img v-if="row[`${col.key}_url`]" :src="row[`${col.key}_url`]" alt="" class="h-10 w-14 rounded-md border border-slate-200 object-cover dark:border-white/10" loading="lazy" />
                            <span v-else class="text-slate-400">—</span>
                        </template>
                        <template v-else-if="col.type === 'file'">
                            <a v-if="row[`${col.key}_url`]" :href="row[`${col.key}_url`]" target="_blank" rel="noopener" class="text-brand-600 hover:underline">Open</a>
                            <span v-else class="text-slate-400">—</span>
                        </template>
                        <template v-else>{{ cell(row, col) }}</template>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <Link v-for="action in schema.rowActions ?? []" :key="action.href" :href="actionHref(action.href, row)" class="btn btn-ghost mr-1">{{ action.label }}</Link>
                        <button v-if="canManage" type="button" class="btn-icon size-8" @click="openEdit(row)"><Pencil class="size-4" /></button>
                        <button v-if="canManage" type="button" class="btn-icon size-8 hover:text-rose-600" @click="remove(row)"><Trash2 class="size-4" /></button>
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>

    <div v-if="pagination.last > 1" class="mt-4 flex justify-between">
        <Link v-if="pagination.prev" :href="pagination.prev" class="btn btn-ghost"><ChevronLeft class="size-4" /> Prev</Link>
        <span v-else />
        <Link v-if="pagination.next" :href="pagination.next" class="btn btn-ghost">Next <ChevronRight class="size-4" /></Link>
    </div>

    <Modal :show="showForm" :title="editing ? `Edit ${schema.one}` : `Add ${schema.one}`" @close="showForm = false">
        <form class="grid grid-cols-2 gap-3 sm:gap-4" @submit.prevent="submit">
            <FormField v-for="field in schema.fields" :key="field.key" :label="fieldLabel(field)" :error="form.errors[field.key]" :hint="isTickerText(field) ? 'This text scrolls across the home page.' : field.hint" :class="field.wide || field.type === 'textarea' || field.type === 'html' || isTickerText(field) ? 'col-span-2' : ''">
                <textarea v-if="field.type === 'textarea' || field.type === 'html' || isTickerText(field)" v-model="form[field.key]" :rows="field.type === 'html' ? 12 : 4" class="input" :class="field.type === 'html' ? 'font-mono text-xs' : ''" />
                <div v-else-if="isUpload(field)" class="flex items-center gap-3">
                    <img v-if="field.type === 'image' && previewOf(field)" :src="previewOf(field)" alt="" class="size-16 shrink-0 rounded-lg border border-slate-200 object-cover dark:border-white/10" />
                    <a v-else-if="field.type === 'file' && previewOf(field)" :href="previewOf(field)" target="_blank" rel="noopener" class="shrink-0 text-sm text-brand-600 hover:underline">Current file</a>
                    <div class="min-w-0 flex-1">
                        <input :ref="(el) => (fileInputs[field.key] = el)" type="file" :accept="field.accept ?? (field.type === 'image' ? 'image/*' : undefined)" class="input py-1.5 text-sm" @change="pickFile(field, $event)" />
                        <label v-if="editing && editing[`${field.key}_url`] && !String(field.rules).includes('required')" class="mt-1.5 flex items-center gap-2 text-xs text-slate-500">
                            <input v-model="form[`remove_${field.key}`]" type="checkbox" class="size-3.5 accent-brand-600" /> Remove current {{ field.type === 'image' ? 'image' : 'file' }}
                        </label>
                    </div>
                </div>
                <label v-else-if="field.type === 'checkbox'" class="flex items-center gap-2 text-sm">
                    <input v-model="form[field.key]" type="checkbox" class="size-4 accent-brand-600" /> {{ field.label }}
                </label>
                <select v-else-if="field.type === 'select' || field.type === 'search'" v-model="form[field.key]" class="input">
                    <option v-if="field.blank !== undefined || field.type === 'search'" value="">{{ field.blank ?? 'Select…' }}</option>
                    <option v-for="o in optionsFor(field)" :key="o.value" :value="o.value">{{ o.label }}</option>
                </select>
                <template v-else>
                    <input
                        v-model="form[field.key]"
                        :type="field.type === 'money' || field.type === 'number' ? 'number' : field.type"
                        :step="field.step ?? (field.type === 'money' ? '0.01' : undefined)"
                        :autocomplete="field.type === 'password' ? 'new-password' : undefined"
                        class="input"
                    />
                    <p v-if="field.key === 'login_password' && editing?.login_password_hint" class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ editing.login_password_hint }}</p>
                </template>
            </FormField>
            <div class="col-span-2 flex justify-end">
                <button type="submit" class="btn btn-primary" :disabled="form.processing">
                    <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" /><Save v-else class="size-[18px]" /> Save
                </button>
            </div>
        </form>
    </Modal>
</template>
