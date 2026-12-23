<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Columns3,
    Copy,
    Eye,
    FileSpreadsheet,
    FileText,
    GraduationCap,
    LayoutGrid,
    Plus,
    Printer,
    Search,
    Trash2,
} from 'lucide-vue-next';
import DefaultAvatar from '../../../Components/DefaultAvatar.vue';
import EmptyState from '../../../Components/EmptyState.vue';
import PageHeader from '../../../Components/PageHeader.vue';

const props = defineProps({
    students: { type: Array, required: true },
    pagination: { type: Object, required: true },
    filters: { type: Object, required: true },
    options: { type: Object, required: true },
    statuses: { type: Array, required: true },
    canManage: { type: Boolean, default: false },
});

const q = ref(props.filters.q ?? '');
const sessionId = ref(props.filters.session_id ?? '');
const classId = ref(props.filters.class_id ?? '');
const sectionId = ref(props.filters.section_id ?? '');
const status = ref(props.filters.status ?? '');
const localSearch = ref('');
const selected = ref([]);
const menuFor = ref(null);
const showCols = ref(false);
const sortKey = ref('roll_no');
const sortDir = ref('asc');

const columns = ref([
    { key: 'photo', label: 'Photo', visible: true },
    { key: 'name', label: 'Name', visible: true },
    { key: 'class_name', label: 'Class', visible: true },
    { key: 'section_name', label: 'Section', visible: true },
    { key: 'student_uid', label: 'Register No', visible: true },
    { key: 'roll_no', label: 'Roll', visible: true },
    { key: 'age', label: 'Age', visible: true },
    { key: 'guardian_name', label: 'Guardian Name', visible: true },
    { key: 'fees_percent', label: 'Fees Progress', visible: true },
    { key: 'action', label: 'Action', visible: true },
]);

const sections = computed(() => props.options.sections.filter((s) => !classId.value || s.school_class_id === Number(classId.value)));
const hasFilters = computed(() => q.value || classId.value || sectionId.value || status.value);
const visibleCols = computed(() => columns.value.filter((c) => c.visible));

const rows = computed(() => {
    const term = localSearch.value.trim().toLowerCase();
    let list = props.students;
    if (term) {
        list = list.filter((s) =>
            [s.name, s.student_uid, s.class_name, s.section_name, s.guardian_name, s.roll_no]
                .filter((v) => v !== null && v !== undefined)
                .some((v) => String(v).toLowerCase().includes(term)),
        );
    }
    const key = sortKey.value;
    return [...list].sort((a, b) => {
        const av = a[key] ?? '';
        const bv = b[key] ?? '';
        const cmp = typeof av === 'number' || typeof bv === 'number' ? (Number(av) || 0) - (Number(bv) || 0) : String(av).localeCompare(String(bv), undefined, { numeric: true });
        return sortDir.value === 'asc' ? cmp : -cmp;
    });
});

const allChecked = computed(() => rows.value.length > 0 && rows.value.every((s) => selected.value.includes(s.id)));

function apply() {
    router.get(
        '/students',
        {
            q: q.value || undefined,
            session_id: sessionId.value || undefined,
            class_id: classId.value || undefined,
            section_id: sectionId.value || undefined,
            status: status.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

let debounce;
watch(q, () => {
    clearTimeout(debounce);
    debounce = setTimeout(apply, 350);
});
watch([sessionId, sectionId, status], apply);
watch(classId, () => {
    sectionId.value = '';
    apply();
});
onBeforeUnmount(() => clearTimeout(debounce));

function toggleSort(key) {
    if (key === 'photo' || key === 'action') return;
    if (sortKey.value === key) {
        sortDir.value = sortDir.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortKey.value = key;
        sortDir.value = 'asc';
    }
}

function toggleAll() {
    selected.value = allChecked.value ? [] : rows.value.map((s) => s.id);
}

function toggleOne(id) {
    selected.value = selected.value.includes(id) ? selected.value.filter((x) => x !== id) : [...selected.value, id];
}

function confirmDelete(student) {
    if (!confirm(`Delete ${student.name}?`)) return;
    router.delete(`/students/${student.id}`, { preserveScroll: true });
}

function bulkDelete() {
    if (!selected.value.length) return;
    if (!confirm(`Delete ${selected.value.length} selected student(s)?`)) return;
    router.post('/students/bulk-delete', { ids: selected.value }, { preserveScroll: true, onSuccess: () => { selected.value = []; } });
}

function exportRows() {
    return rows.value.map((s) => ({
        Name: s.name,
        Class: s.class_name || '',
        Section: s.section_name || 'N/A',
        'Register No': s.student_uid,
        Roll: s.roll_no ?? '',
        Age: s.age ?? 'N/A',
        'Guardian Name': s.guardian_name || 'N/A',
        'Fees Progress': `${s.fees_percent}%`,
    }));
}

function toCsv() {
    const data = exportRows();
    if (!data.length) return '';
    const keys = Object.keys(data[0]);
    const line = (row) => keys.map((k) => `"${String(row[k] ?? '').replaceAll('"', '""')}"`).join(',');
    return [keys.join(','), ...data.map(line)].join('\n');
}

function downloadCsv(name = 'students.csv') {
    const blob = new Blob([toCsv()], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    a.click();
    URL.revokeObjectURL(a.href);
}

async function copyTable() {
    const data = exportRows();
    if (!data.length) return;
    const keys = Object.keys(data[0]);
    const text = [keys.join('\t'), ...data.map((row) => keys.map((k) => row[k]).join('\t'))].join('\n');
    await navigator.clipboard.writeText(text);
}

function printTable() {
    window.print();
}
</script>

<template>
    <Head title="Student List" />

    <PageHeader title="Student List" :subtitle="`${pagination.total} student${pagination.total === 1 ? '' : 's'}${hasFilters ? ' · filtered' : ''}`">
        <template #actions>
            <Link v-if="canManage" href="/students/create" class="btn btn-primary"><Plus class="size-[18px]" /> Add student</Link>
            <button v-if="canManage" type="button" class="btn btn-secondary" :disabled="!selected.length" @click="bulkDelete">
                <Trash2 class="size-4" /> Bulk Delete
            </button>
        </template>
    </PageHeader>

    <div class="mb-3 grid gap-3 rounded-md border border-[#d7e3db] bg-[#f4faf6] p-3 sm:grid-cols-2 lg:grid-cols-5 dark:border-white/10 dark:bg-white/5">
        <div class="relative sm:col-span-2 lg:col-span-1">
            <Search class="pointer-events-none absolute top-1/2 left-3.5 size-[18px] -translate-y-1/2 text-slate-400" />
            <input v-model="q" type="search" placeholder="Name, ID, roll, phone…" class="input pl-10" aria-label="Search students" />
        </div>
        <select v-model="sessionId" class="input" aria-label="Session">
            <option value="">All sessions</option>
            <option v-for="s in options.sessions" :key="s.id" :value="s.id">{{ s.name }}{{ s.is_current ? ' (current)' : '' }}</option>
        </select>
        <select v-model="classId" class="input" aria-label="Class">
            <option value="">All classes</option>
            <option v-for="c in options.classes" :key="c.id" :value="c.id">{{ c.name }}</option>
        </select>
        <select v-model="sectionId" class="input" aria-label="Section">
            <option value="">All sections</option>
            <option v-for="s in sections" :key="s.id" :value="s.id">{{ s.name }}</option>
        </select>
        <select v-model="status" class="input" aria-label="Status">
            <option value="">Any status</option>
            <option v-for="s in statuses" :key="s" :value="s">{{ s }}</option>
        </select>
    </div>

    <EmptyState
        v-if="students.length === 0"
        :icon="GraduationCap"
        :title="hasFilters ? 'No students match' : 'No students yet'"
        :description="hasFilters ? 'Try different filters.' : options.classes.length === 0 ? 'First set up a session and classes under Academics.' : 'Add the first student.'"
    >
        <Link v-if="canManage && options.classes.length > 0 && !hasFilters" href="/students/create" class="btn btn-primary"><Plus class="size-[18px]" /> Add student</Link>
    </EmptyState>

    <section v-else class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-4 py-3 dark:border-white/5">
            <div class="flex flex-wrap items-center gap-1.5">
                <button type="button" class="icon-tool" title="Copy" @click="copyTable"><Copy class="size-4" /></button>
                <button type="button" class="icon-tool" title="Excel" @click="downloadCsv('students.xls')"><FileSpreadsheet class="size-4" /></button>
                <button type="button" class="icon-tool" title="CSV" @click="downloadCsv()"><FileText class="size-4" /></button>
                <button type="button" class="icon-tool" title="Print / PDF" @click="printTable"><Printer class="size-4" /></button>
                <div class="relative">
                    <button type="button" class="icon-tool" title="Columns" @click="showCols = !showCols"><Columns3 class="size-4" /></button>
                    <div v-if="showCols" class="absolute top-full left-0 z-20 mt-1 w-48 rounded-xl border border-slate-200 bg-white p-2 text-slate-800 shadow-lg dark:border-white/10 dark:bg-surface-dark dark:text-slate-100">
                        <label v-for="col in columns" :key="col.key" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm hover:bg-slate-50 dark:hover:bg-white/5">
                            <input v-model="col.visible" type="checkbox" class="size-3.5 accent-brand-600" /> {{ col.label }}
                        </label>
                    </div>
                </div>
            </div>
            <div class="relative">
                <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input v-model="localSearch" type="search" placeholder="Search this page…" class="input h-10 w-56 pl-9" />
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="student-table text-slate-900 dark:text-slate-100">
                <thead>
                    <tr>
                        <th class="w-12">
                            <input type="checkbox" class="size-4 accent-brand-600" :checked="allChecked" @change="toggleAll" />
                        </th>
                        <th
                            v-for="col in visibleCols"
                            :key="col.key"
                            :class="{ sortable: col.key !== 'photo' && col.key !== 'action' }"
                            @click="toggleSort(col.key)"
                        >
                            {{ col.label }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="s in rows" :key="s.id">
                        <td>
                            <input type="checkbox" class="size-4 accent-brand-600" :checked="selected.includes(s.id)" @change="toggleOne(s.id)" />
                        </td>
                        <td v-if="visibleCols.some((c) => c.key === 'photo')">
                            <DefaultAvatar :src="s.photo_url" :alt="s.name" />
                        </td>
                        <td v-if="visibleCols.some((c) => c.key === 'name')">
                            <Link :href="`/students/${s.id}`" class="name-link font-semibold text-slate-900 dark:text-white">{{ s.name }}</Link>
                        </td>
                        <td v-if="visibleCols.some((c) => c.key === 'class_name')">{{ s.class_name || 'N/A' }}</td>
                        <td v-if="visibleCols.some((c) => c.key === 'section_name')">{{ s.section_name || 'N/A' }}</td>
                        <td v-if="visibleCols.some((c) => c.key === 'student_uid')" class="tabular-nums">{{ s.student_uid }}</td>
                        <td v-if="visibleCols.some((c) => c.key === 'roll_no')" class="tabular-nums">{{ s.roll_no ?? '—' }}</td>
                        <td v-if="visibleCols.some((c) => c.key === 'age')">{{ s.age ?? 'N/A' }}</td>
                        <td v-if="visibleCols.some((c) => c.key === 'guardian_name')">{{ s.guardian_name || 'N/A' }}</td>
                        <td v-if="visibleCols.some((c) => c.key === 'fees_percent')">
                            <div class="fees">
                                <div class="fees-bar"><i :style="{ width: `${s.fees_percent}%` }" /></div>
                                <span>{{ s.fees_percent }}%</span>
                            </div>
                        </td>
                        <td v-if="visibleCols.some((c) => c.key === 'action')">
                            <div class="relative flex items-center gap-1.5">
                                <button type="button" class="act" title="More" @click="menuFor = menuFor === s.id ? null : s.id">
                                    <LayoutGrid class="size-3.5" />
                                </button>
                                <div v-if="menuFor === s.id" class="action-menu">
                                    <Link :href="`/students/${s.id}/edit`" @click="menuFor = null">Edit</Link>
                                    <Link :href="`/fees?q=${s.student_uid}`" @click="menuFor = null">Collect fee</Link>
                                    <Link :href="`/documents/generate?kind=id_card`" @click="menuFor = null">ID card</Link>
                                </div>
                                <Link :href="`/students/${s.id}`" class="act" title="View"><Eye class="size-3.5" /></Link>
                                <button v-if="canManage" type="button" class="act act-del" title="Delete" @click="confirmDelete(s)"><Trash2 class="size-3.5" /></button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <footer v-if="pagination.last > 1" class="flex items-center justify-between border-t border-slate-100 px-4 py-3 text-sm text-slate-500 dark:border-white/5">
            <span>Page {{ pagination.current }} of {{ pagination.last }} · {{ pagination.total }} students</span>
            <div class="flex gap-2">
                <Link v-if="pagination.prev" :href="pagination.prev" preserve-scroll class="btn btn-secondary px-3 py-1.5">Prev</Link>
                <Link v-if="pagination.next" :href="pagination.next" preserve-scroll class="btn btn-secondary px-3 py-1.5">Next</Link>
            </div>
        </footer>
    </section>
</template>

<style scoped>
.icon-tool {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 4px;
    color: #06382c;
    background: #e7f5ee;
    border: 1px solid #c5ddd0;
}
.icon-tool:hover {
    background: #006a4e;
    color: #fff;
}

.student-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}

.student-table th {
    background: #06382c;
    color: #fff;
    font-weight: 650;
    text-align: left;
    padding: 10px 14px;
    white-space: nowrap;
    border-bottom: 1px solid #06382c;
}

.student-table th.sortable {
    cursor: pointer;
}

.student-table td {
    padding: 12px 14px;
    vertical-align: middle;
    border-bottom: 1px solid #f1f5f9;
}

.student-table tbody tr:nth-child(even) td {
    background: #f4f8f5;
}
.student-table tbody tr:hover td {
    background: #e7f5ee;
    color: #06382c;
}
.student-table tbody tr:hover .name-link,
.student-table tbody tr:hover .fees span {
    color: #06382c;
}
.student-table tbody tr:hover .fees-bar {
    background: #c5ddd0;
}

.name-link {
    line-height: 1.3;
}

.fees {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 140px;
}
.fees-bar {
    flex: 1;
    height: 8px;
    border-radius: 999px;
    background: #e2e8f0;
    overflow: hidden;
}
.fees-bar i {
    display: block;
    height: 100%;
    background: #006a4e;
}
.fees span {
    width: 36px;
    font-size: 12px;
    font-weight: 650;
    color: #475569;
}

.act {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 4px;
    background: #e7f5ee;
    color: #06382c;
}
.act:hover {
    background: #006a4e;
    color: #fff;
}
.act-del {
    background: #fff1f2;
    color: #e11d48;
}
.action-menu {
    position: absolute;
    top: 100%;
    right: 36px;
    z-index: 20;
    margin-top: 4px;
    min-width: 148px;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 10px 30px rgb(15 23 42 / 0.14);
    overflow: hidden;
}
.action-menu a {
    display: block;
    padding: 8px 12px;
    font-size: 13px;
    color: #1e293b;
}
.action-menu a:hover {
    background: #f8fafc;
}

:global(html.dark) .icon-tool {
    color: #cbd5e1;
    background: rgb(255 255 255 / 0.06);
}
:global(html.dark) .icon-tool:hover {
    background: rgb(255 255 255 / 0.1);
    color: #c7d2fe;
}
:global(html.dark) .student-table th {
    background: rgb(255 255 255 / 0.04);
    color: #e2e8f0;
    border-bottom-color: rgb(255 255 255 / 0.08);
}
:global(html.dark) .student-table td {
    color: #e2e8f0;
    border-bottom-color: rgb(255 255 255 / 0.06);
}
:global(html.dark) .student-table tbody tr:hover td {
    background: #e11d48;
    color: #fff;
}
:global(html.dark) .name-link {
    color: #f8fafc;
}
:global(html.dark) .name-link:hover {
    color: #a5b4fc;
}
:global(html.dark) .fees-bar {
    background: rgb(255 255 255 / 0.12);
}
:global(html.dark) .fees span {
    color: #cbd5e1;
}
:global(html.dark) .act {
    background: rgb(255 255 255 / 0.08);
    color: #e2e8f0;
}
:global(html.dark) .act:hover {
    background: rgb(255 255 255 / 0.14);
}
:global(html.dark) .act-del {
    background: rgb(225 29 72 / 0.18);
    color: #fb7185;
}
:global(html.dark) .action-menu {
    background: #121826;
    box-shadow: 0 10px 30px rgb(0 0 0 / 0.4);
}
:global(html.dark) .action-menu a {
    color: #e2e8f0;
}
:global(html.dark) .action-menu a:hover {
    background: rgb(255 255 255 / 0.06);
}

@media print {
    .icon-tool,
    .act,
    .action-menu {
        display: none !important;
    }
}
</style>
