<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import PortalShell from '../../Components/PortalShell.vue';
import { formatDate, formatMoney } from '../../Utils/format';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    issues: { type: Array, default: () => [] },
});

const tab = ref('due');

const statusBn = {
    open: 'ইস্যু আছে',
    overdue: 'ওভারডিউ',
    returned: 'ফেরত দেওয়া',
};

const classLabel = computed(() => {
    if (!props.student) return '';
    return [props.student.class_name, props.student.section_name].filter(Boolean).join(' - ');
});

const summary = computed(() => {
    const rows = props.issues || [];
    const open = rows.filter((i) => i.due).length;
    const overdue = rows.filter((i) => i.overdue).length;
    const returned = rows.filter((i) => !i.due).length;
    const fine = rows.reduce((s, i) => s + Number(i.fine || 0), 0);
    return { open, overdue, returned, fine, count: rows.length };
});

const tabs = computed(() => [
    { key: 'due', label: 'বাকি', count: (props.issues || []).filter((i) => i.due).length },
    { key: 'returned', label: 'ফেরত', count: (props.issues || []).filter((i) => !i.due).length },
    { key: 'all', label: 'সব', count: (props.issues || []).length },
]);

const rows = computed(() => {
    const list = props.issues || [];
    if (tab.value === 'due') return list.filter((i) => i.due);
    if (tab.value === 'returned') return list.filter((i) => !i.due);
    return list;
});

function statusLabel(status) {
    return statusBn[status] || status || '—';
}

function statusClass(status) {
    if (status === 'returned') return 'is-returned';
    if (status === 'overdue') return 'is-overdue';
    return 'is-open';
}
</script>

<template>
    <Head title="ইনভেন্টরি বাকি" />
    <PortalShell :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="inv">
            <header class="inv-head">
                <h1>ইনভেন্টরি বাকি</h1>
                <p>
                    {{ classLabel || 'শ্রেণী' }}
                    <span v-if="issues.length"> · {{ issues.length }}টি ইস্যু</span>
                </p>
            </header>

            <div class="inv-summary">
                <div class="inv-stat is-open">
                    <span>ইস্যু আছে</span>
                    <strong>{{ summary.open }}</strong>
                </div>
                <div class="inv-stat is-overdue">
                    <span>ওভারডিউ</span>
                    <strong>{{ summary.overdue }}</strong>
                </div>
                <div class="inv-stat is-returned">
                    <span>ফেরত দেওয়া</span>
                    <strong>{{ summary.returned }}</strong>
                </div>
                <div class="inv-stat is-fine">
                    <span>জরিমানা</span>
                    <strong>{{ formatMoney(summary.fine, true) }}</strong>
                </div>
            </div>

            <div class="inv-bar">
                <div class="inv-tabs" role="tablist">
                    <button
                        v-for="t in tabs"
                        :key="t.key"
                        type="button"
                        class="inv-tab"
                        :class="{ on: tab === t.key }"
                        @click="tab = t.key"
                    >
                        {{ t.label }}
                        <em>{{ t.count }}</em>
                    </button>
                </div>
            </div>

            <div class="inv-box">
                <div class="inv-box-title">
                    {{ tab === 'due' ? 'লাইব্রেরি বই · ফেরত বাকি' : tab === 'returned' ? 'ফেরত দেওয়া বই' : 'লাইব্রেরি বই ইস্যু / ফেরত' }}
                </div>
                <div class="inv-table-wrap">
                    <table v-if="rows.length" class="inv-table">
                        <thead>
                            <tr>
                                <th class="c-sl">ক্রমিক</th>
                                <th class="c-name">বইয়ের নাম</th>
                                <th class="c-cat">ক্যাটাগরি</th>
                                <th class="c-date">ইস্যু</th>
                                <th class="c-date">ডিউ</th>
                                <th class="c-date">ফেরত</th>
                                <th class="c-amt">জরিমানা</th>
                                <th class="c-status">স্ট্যাটাস</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(b, idx) in rows" :key="b.id">
                                <td class="c-sl">{{ idx + 1 }}</td>
                                <td class="c-name">
                                    <strong>{{ b.book || 'বই' }}</strong>
                                    <small v-if="b.author">{{ b.author }}</small>
                                </td>
                                <td class="c-cat">
                                    <span class="inv-pill soft">{{ b.category || 'সাধারণ' }}</span>
                                </td>
                                <td class="c-date">{{ formatDate(b.issued_on) || '—' }}</td>
                                <td class="c-date" :class="{ 'is-late': b.overdue }">{{ formatDate(b.due_on) || '—' }}</td>
                                <td class="c-date">{{ formatDate(b.returned_on) || '—' }}</td>
                                <td class="c-amt">{{ Number(b.fine) > 0 ? formatMoney(b.fine, true) : '—' }}</td>
                                <td class="c-status">
                                    <span class="inv-pill" :class="statusClass(b.status)">{{ statusLabel(b.status) }}</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="inv-empty">
                        {{ tab === 'due' ? 'কোনো ইনভেন্টরি বাকি নেই।' : tab === 'returned' ? 'কোনো ফেরত রেকর্ড নেই।' : 'কোনো ইস্যু নেই।' }}
                    </p>
                </div>
            </div>
        </div>
    </PortalShell>
</template>

<style scoped>
.inv {
    --inv-navy: #0b3d6e;
    --inv-line: #d7dee7;
    --inv-muted: #6b7785;
}

.inv-head {
    margin-bottom: 1rem;
    text-align: center;
}
.inv-head h1 {
    margin: 0;
    color: var(--inv-navy);
    font-size: 1.45rem;
    font-weight: 800;
}
.inv-head p {
    margin: 0.35rem 0 0;
    color: var(--inv-muted);
    font-size: 0.9rem;
}

.inv-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.65rem;
    margin-bottom: 0.85rem;
}
.inv-stat {
    padding: 0.75rem 0.5rem;
    border: 1px solid var(--inv-line);
    border-radius: 6px;
    background: #f4f8fb;
    text-align: center;
}
:global(.dark) .inv-stat {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.inv-stat span {
    display: block;
    margin-bottom: 0.2rem;
    color: var(--inv-muted);
    font-size: 0.72rem;
    font-weight: 600;
}
.inv-stat strong {
    display: block;
    color: var(--inv-navy);
    font-size: 1.2rem;
    font-weight: 800;
    line-height: 1.2;
}
:global(.dark) .inv-stat strong { color: #e2e8f0; }
.inv-stat.is-open strong { color: #0b3d6e; }
.inv-stat.is-overdue strong { color: #c0392b; }
.inv-stat.is-returned strong { color: #1a7a3c; }
.inv-stat.is-fine strong { color: #f15a22; }

.inv-bar {
    margin-bottom: 0.85rem;
    padding: 0.65rem 0.75rem;
    border: 1px solid var(--inv-line);
    border-radius: 6px;
    background: #f4f8fb;
}
:global(.dark) .inv-bar {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.inv-tabs {
    display: flex;
    flex-wrap: nowrap;
    gap: 0.35rem;
    overflow-x: auto;
    scrollbar-width: none;
}
.inv-tabs::-webkit-scrollbar { display: none; }
.inv-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    flex-shrink: 0;
    min-height: 2.15rem;
    padding: 0.35rem 0.85rem;
    border: 1px solid var(--inv-line);
    border-radius: 4px;
    background: #fff;
    color: #334155;
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
}
:global(.dark) .inv-tab {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.12);
    color: #e2e8f0;
}
.inv-tab.on {
    background: var(--inv-navy);
    border-color: var(--inv-navy);
    color: #fff;
}
.inv-tab em {
    font-style: normal;
    font-size: 0.68rem;
    opacity: 0.85;
}

.inv-box {
    overflow: hidden;
    border: 1px solid var(--inv-line);
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 0 3px rgb(0 0 0 / 0.08);
}
:global(.dark) .inv-box {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
}
.inv-box-title {
    padding: 0.7rem 0.9rem;
    background: var(--inv-navy);
    color: #fff;
    font-size: 0.92rem;
    font-weight: 700;
}

.inv-table-wrap { overflow-x: auto; }
.inv-table {
    width: 100%;
    min-width: 680px;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.inv-table th,
.inv-table td {
    border: 1px solid #cfd8e3;
    padding: 0.65rem 0.7rem;
    text-align: center;
    vertical-align: middle;
}
:global(.dark) .inv-table th,
:global(.dark) .inv-table td {
    border-color: rgb(255 255 255 / 0.1);
}
.inv-table thead th {
    background: #124a78;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
.inv-table tbody td {
    color: #1e293b;
    background: #fff;
}
:global(.dark) .inv-table tbody td {
    background: transparent;
    color: #e2e8f0;
}
.inv-table tbody tr:nth-child(even) td {
    background: #f8fafc;
}
:global(.dark) .inv-table tbody tr:nth-child(even) td {
    background: rgb(255 255 255 / 0.02);
}

.c-sl { width: 3.5rem; }
.c-name { text-align: left !important; min-width: 11rem; }
.c-name strong {
    display: block;
    font-size: 0.88rem;
    font-weight: 700;
}
.c-name small {
    display: block;
    margin-top: 0.15rem;
    color: var(--inv-muted);
    font-size: 0.72rem;
}
.c-cat { width: 7rem; }
.c-date {
    width: 7rem;
    font-weight: 700;
    white-space: nowrap;
}
.c-date.is-late { color: #c0392b; }
.c-amt {
    width: 6rem;
    font-weight: 700;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.c-status { width: 7rem; }

.inv-pill {
    display: inline-block;
    min-width: 4.5rem;
    padding: 0.28rem 0.65rem;
    border-radius: 3px;
    font-size: 0.78rem;
    font-weight: 700;
}
.inv-pill.soft {
    min-width: 0;
    background: #eef4f9;
    color: #0b3d6e;
}
.inv-pill.is-open {
    background: #e8f1fa;
    color: #0b3d6e;
}
.inv-pill.is-overdue {
    background: #fdecea;
    color: #c0392b;
}
.inv-pill.is-returned {
    background: #e8f7ee;
    color: #1a7a3c;
}

.inv-empty {
    margin: 0;
    padding: 2rem 1rem;
    text-align: center;
    color: var(--inv-muted);
    font-size: 0.9rem;
}

@media (max-width: 640px) {
    .inv-head h1 { font-size: 1.25rem; }
    .inv-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .inv-table { font-size: 0.8rem; }
    .inv-table th,
    .inv-table td { padding: 0.5rem 0.45rem; }
}
</style>
