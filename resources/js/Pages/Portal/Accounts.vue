<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import GatewayLogo from '../../Components/GatewayLogo.vue';
import PortalShell from '../../Components/PortalShell.vue';
import { formatDate, formatMoney } from '../../Utils/format';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    invoices: { type: Array, default: () => [] },
    paymentGateways: { type: Array, default: () => [] },
});

const tab = ref('due');
const paying = ref(null);
const payForm = useForm({ invoice_id: null, gateway: '' });

const statusBn = {
    unpaid: 'বকেয়া',
    partial: 'আংশিক',
    paid: 'পরিশোধিত',
};

const classLabel = computed(() => {
    if (!props.student) return '';
    return [props.student.class_name, props.student.section_name].filter(Boolean).join(' - ');
});

const summary = computed(() => {
    const rows = props.invoices || [];
    const total = rows.reduce((s, i) => s + Number(i.amount || 0), 0);
    const paid = rows.reduce((s, i) => s + Number(i.paid || 0), 0);
    const due = rows.reduce((s, i) => s + Number(i.due || 0), 0);
    const dueCount = rows.filter((i) => Number(i.due) > 0).length;
    return { total, paid, due, dueCount, count: rows.length };
});

const tabs = computed(() => [
    { key: 'due', label: 'বকেয়া', count: (props.invoices || []).filter((i) => Number(i.due) > 0).length },
    { key: 'paid', label: 'পরিশোধিত', count: (props.invoices || []).filter((i) => Number(i.due) <= 0).length },
    { key: 'all', label: 'সব', count: (props.invoices || []).length },
]);

const rows = computed(() => {
    const list = props.invoices || [];
    if (tab.value === 'due') return list.filter((i) => Number(i.due) > 0);
    if (tab.value === 'paid') return list.filter((i) => Number(i.due) <= 0);
    return list;
});

function statusLabel(status) {
    return statusBn[status] || status || '—';
}

function statusClass(status, due) {
    if (Number(due) <= 0 || status === 'paid') return 'is-paid';
    if (status === 'partial') return 'is-partial';
    return 'is-due';
}

function payWith(gateway) {
    payForm.invoice_id = paying.value.id;
    payForm.gateway = gateway;
    payForm.post('/portal/pay', { preserveScroll: true });
}
</script>

<template>
    <Head title="অ্যাকাউন্টস" />
    <PortalShell :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="acc">
            <header class="acc-head">
                <h1>অ্যাকাউন্টস</h1>
                <p>
                    {{ classLabel || 'শ্রেণী' }}
                    <span v-if="invoices.length"> · {{ invoices.length }}টি ইনভয়েস</span>
                </p>
            </header>

            <div class="acc-summary">
                <div class="acc-stat is-due">
                    <span>মোট বকেয়া</span>
                    <strong>{{ formatMoney(summary.due, true) }}</strong>
                </div>
                <div class="acc-stat is-paid">
                    <span>পরিশোধিত</span>
                    <strong>{{ formatMoney(summary.paid, true) }}</strong>
                </div>
                <div class="acc-stat">
                    <span>মোট ফি</span>
                    <strong>{{ formatMoney(summary.total, true) }}</strong>
                </div>
                <div class="acc-stat is-count">
                    <span>বকেয়া ইনভয়েস</span>
                    <strong>{{ summary.dueCount }}</strong>
                </div>
            </div>

            <div class="acc-bar">
                <div class="acc-tabs" role="tablist">
                    <button
                        v-for="t in tabs"
                        :key="t.key"
                        type="button"
                        class="acc-tab"
                        :class="{ on: tab === t.key }"
                        @click="tab = t.key"
                    >
                        {{ t.label }}
                        <em>{{ t.count }}</em>
                    </button>
                </div>
            </div>

            <div class="acc-box">
                <div class="acc-box-title">
                    {{ tab === 'due' ? 'বকেয়া ইনভয়েস' : tab === 'paid' ? 'পরিশোধিত ইনভয়েস' : 'ফি ও ইনভয়েস' }}
                </div>
                <div class="acc-table-wrap">
                    <table v-if="rows.length" class="acc-table">
                        <thead>
                            <tr>
                                <th class="c-sl">ক্রমিক</th>
                                <th class="c-name">ফি / ইনভয়েস</th>
                                <th class="c-period">পিরিয়ড</th>
                                <th class="c-amt">মোট</th>
                                <th class="c-amt">পরিশোধ</th>
                                <th class="c-amt">বকেয়া</th>
                                <th class="c-date">শেষ তারিখ</th>
                                <th class="c-status">স্ট্যাটাস</th>
                                <th class="c-act">অ্যাকশন</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(i, idx) in rows" :key="i.id || i.invoice_no">
                                <td class="c-sl">{{ idx + 1 }}</td>
                                <td class="c-name">
                                    <strong>{{ i.title }}</strong>
                                    <small>{{ i.invoice_no }}<span v-if="i.fee_head"> · {{ i.fee_head }}</span></small>
                                </td>
                                <td class="c-period">{{ i.period || '—' }}</td>
                                <td class="c-amt">{{ formatMoney(i.amount, true) }}</td>
                                <td class="c-amt">{{ formatMoney(i.paid, true) }}</td>
                                <td class="c-amt" :class="{ 'is-due-amt': i.due > 0 }">{{ formatMoney(i.due, true) }}</td>
                                <td class="c-date">{{ formatDate(i.due_on) || '—' }}</td>
                                <td class="c-status">
                                    <span class="acc-pill" :class="statusClass(i.status, i.due)">{{ statusLabel(i.status) }}</span>
                                </td>
                                <td class="c-act">
                                    <button
                                        v-if="i.due > 0 && paymentGateways.length"
                                        type="button"
                                        class="acc-btn"
                                        @click="paying = i"
                                    >
                                        পেমেন্ট
                                    </button>
                                    <span v-else class="acc-dash">—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="acc-empty">
                        {{ tab === 'due' ? 'কোনো বকেয়া ইনভয়েস নেই।' : tab === 'paid' ? 'কোনো পরিশোধিত ইনভয়েস নেই।' : 'কোনো ইনভয়েস নেই।' }}
                    </p>
                </div>
            </div>
        </div>

        <div v-if="paying" class="acc-modal" @click.self="paying = null">
            <div class="acc-modal-card">
                <h3>{{ formatMoney(paying.due, true) }} পরিশোধ</h3>
                <p>{{ paying.invoice_no }} · {{ paying.title }}</p>
                <div class="acc-gateways">
                    <button
                        v-for="g in paymentGateways"
                        :key="g.key"
                        type="button"
                        class="acc-gateway"
                        :disabled="payForm.processing"
                        @click="payWith(g.key)"
                    >
                        <span class="h-9"><GatewayLogo :gateway="g.key" /></span>
                    </button>
                </div>
                <button type="button" class="acc-cancel" @click="paying = null">বাতিল</button>
            </div>
        </div>
    </PortalShell>
</template>

<style scoped>
.acc {
    --acc-navy: #0b3d6e;
    --acc-line: #d7dee7;
    --acc-muted: #6b7785;
}

.acc-head {
    margin-bottom: 1rem;
    text-align: center;
}
.acc-head h1 {
    margin: 0;
    color: var(--acc-navy);
    font-size: 1.45rem;
    font-weight: 800;
}
.acc-head p {
    margin: 0.35rem 0 0;
    color: var(--acc-muted);
    font-size: 0.9rem;
}

.acc-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.65rem;
    margin-bottom: 0.85rem;
}
.acc-stat {
    padding: 0.75rem 0.5rem;
    border: 1px solid var(--acc-line);
    border-radius: 6px;
    background: #f4f8fb;
    text-align: center;
}
:global(.dark) .acc-stat {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.acc-stat span {
    display: block;
    margin-bottom: 0.2rem;
    color: var(--acc-muted);
    font-size: 0.72rem;
    font-weight: 600;
}
.acc-stat strong {
    display: block;
    color: var(--acc-navy);
    font-size: 1.15rem;
    font-weight: 800;
    line-height: 1.2;
}
:global(.dark) .acc-stat strong {
    color: #e2e8f0;
}
.acc-stat.is-due strong { color: #c0392b; }
.acc-stat.is-paid strong { color: #1a7a3c; }
.acc-stat.is-count strong { color: #f15a22; }

.acc-bar {
    margin-bottom: 0.85rem;
    padding: 0.65rem 0.75rem;
    border: 1px solid var(--acc-line);
    border-radius: 6px;
    background: #f4f8fb;
}
:global(.dark) .acc-bar {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.acc-tabs {
    display: flex;
    flex-wrap: nowrap;
    gap: 0.35rem;
    overflow-x: auto;
    scrollbar-width: none;
}
.acc-tabs::-webkit-scrollbar { display: none; }
.acc-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    flex-shrink: 0;
    min-height: 2.15rem;
    padding: 0.35rem 0.85rem;
    border: 1px solid var(--acc-line);
    border-radius: 4px;
    background: #fff;
    color: #334155;
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
}
:global(.dark) .acc-tab {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.12);
    color: #e2e8f0;
}
.acc-tab.on {
    background: var(--acc-navy);
    border-color: var(--acc-navy);
    color: #fff;
}
.acc-tab em {
    font-style: normal;
    font-size: 0.68rem;
    opacity: 0.85;
}

.acc-box {
    overflow: hidden;
    border: 1px solid var(--acc-line);
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 0 3px rgb(0 0 0 / 0.08);
}
:global(.dark) .acc-box {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
}
.acc-box-title {
    padding: 0.7rem 0.9rem;
    background: var(--acc-navy);
    color: #fff;
    font-size: 0.92rem;
    font-weight: 700;
}

.acc-table-wrap { overflow-x: auto; }
.acc-table {
    width: 100%;
    min-width: 720px;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.acc-table th,
.acc-table td {
    border: 1px solid #cfd8e3;
    padding: 0.65rem 0.7rem;
    text-align: center;
    vertical-align: middle;
}
:global(.dark) .acc-table th,
:global(.dark) .acc-table td {
    border-color: rgb(255 255 255 / 0.1);
}
.acc-table thead th {
    background: #124a78;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
.acc-table tbody td {
    color: #1e293b;
    background: #fff;
}
:global(.dark) .acc-table tbody td {
    background: transparent;
    color: #e2e8f0;
}
.acc-table tbody tr:nth-child(even) td {
    background: #f8fafc;
}
:global(.dark) .acc-table tbody tr:nth-child(even) td {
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
    color: var(--acc-muted);
    font-size: 0.72rem;
}
.c-period { width: 6.5rem; white-space: nowrap; }
.c-amt {
    width: 6rem;
    font-weight: 700;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}
.c-amt.is-due-amt { color: #c0392b; }
.c-date {
    width: 7rem;
    font-weight: 700;
    white-space: nowrap;
}
.c-status { width: 6.5rem; }
.c-act { width: 6.5rem; }

.acc-pill {
    display: inline-block;
    min-width: 4.5rem;
    padding: 0.28rem 0.65rem;
    border-radius: 3px;
    font-size: 0.78rem;
    font-weight: 700;
}
.acc-pill.is-due {
    background: #fdecea;
    color: #c0392b;
}
.acc-pill.is-partial {
    background: #fff4e5;
    color: #c47a00;
}
.acc-pill.is-paid {
    background: #e8f7ee;
    color: #1a7a3c;
}

.acc-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 1.9rem;
    padding: 0.25rem 0.7rem;
    border: 0;
    border-radius: 4px;
    background: var(--acc-navy);
    color: #fff;
    font-size: 0.75rem;
    font-weight: 700;
    cursor: pointer;
}
.acc-btn:hover { background: #124a78; }
.acc-dash { color: var(--acc-muted); }
.acc-empty {
    margin: 0;
    padding: 2rem 1rem;
    text-align: center;
    color: var(--acc-muted);
    font-size: 0.9rem;
}

.acc-modal {
    position: fixed;
    inset: 0;
    z-index: 50;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    padding: 1rem;
    background: rgb(15 23 42 / 0.5);
}
@media (min-width: 640px) {
    .acc-modal { align-items: center; }
}
.acc-modal-card {
    width: 100%;
    max-width: 28rem;
    padding: 1.25rem;
    border-radius: 1rem;
    background: #fff;
    box-shadow: 0 20px 40px rgb(0 0 0 / 0.2);
}
:global(.dark) .acc-modal-card {
    background: rgb(15 23 42);
}
.acc-modal-card h3 {
    margin: 0;
    color: var(--acc-navy);
    font-size: 1.15rem;
    font-weight: 800;
}
:global(.dark) .acc-modal-card h3 { color: #e2e8f0; }
.acc-modal-card p {
    margin: 0.35rem 0 1rem;
    color: var(--acc-muted);
    font-size: 0.875rem;
}
.acc-gateways {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.75rem;
}
.acc-gateway {
    display: flex;
    min-height: 4.5rem;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 0.5rem;
    border: 2px solid var(--acc-line);
    border-radius: 0.75rem;
    background: #fff;
    cursor: pointer;
}
:global(.dark) .acc-gateway {
    background: rgb(255 255 255 / 0.04);
    border-color: rgb(255 255 255 / 0.12);
}
.acc-gateway:disabled { opacity: 0.6; cursor: wait; }
.acc-cancel {
    width: 100%;
    margin-top: 1rem;
    min-height: 2.4rem;
    border: 1px solid var(--acc-line);
    border-radius: 0.5rem;
    background: #f8fafc;
    color: #334155;
    font-weight: 700;
    cursor: pointer;
}

@media (max-width: 640px) {
    .acc-head h1 { font-size: 1.25rem; }
    .acc-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .acc-table { font-size: 0.8rem; }
    .acc-table th,
    .acc-table td { padding: 0.5rem 0.45rem; }
}
</style>
