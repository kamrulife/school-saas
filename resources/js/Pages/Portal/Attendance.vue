<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import PortalShell from '../../Components/PortalShell.vue';
import { formatDate } from '../../Utils/format';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    attendance: { type: Array, default: () => [] },
});

const statusBn = {
    present: 'উপস্থিত',
    absent: 'অনুপস্থিত',
    late: 'বিলম্ব',
    leave: 'ছুটি',
};

const dayBn = ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহঃ', 'শুক্র', 'শনি'];
const monthBn = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

const now = new Date();
const monthKey = (d) => {
    const x = new Date(d + 'T00:00:00');
    return `${x.getFullYear()}-${String(x.getMonth() + 1).padStart(2, '0')}`;
};

const months = computed(() => {
    const map = new Map();
    for (const a of props.attendance || []) {
        if (!a?.date) continue;
        const key = monthKey(a.date);
        if (!map.has(key)) {
            const [y, m] = key.split('-').map(Number);
            map.set(key, { key, label: `${monthBn[m - 1]} ${y}`, y, m });
        }
    }
    const list = [...map.values()].sort((a, b) => (a.key < b.key ? 1 : -1));
    if (!list.length) {
        const y = now.getFullYear();
        const m = now.getMonth() + 1;
        list.push({
            key: `${y}-${String(m).padStart(2, '0')}`,
            label: `${monthBn[m - 1]} ${y}`,
            y,
            m,
        });
    }
    return list;
});

const activeMonth = ref(months.value[0]?.key || '');

const classLabel = computed(() => {
    if (!props.student) return '';
    return [props.student.class_name, props.student.section_name].filter(Boolean).join(' - ');
});

const monthRows = computed(() =>
    (props.attendance || [])
        .filter((a) => a?.date && monthKey(a.date) === activeMonth.value)
        .slice()
        .sort((a, b) => String(b.date).localeCompare(String(a.date))),
);

const summary = computed(() => {
    const rows = monthRows.value;
    const present = rows.filter((r) => r.status === 'present').length;
    const absent = rows.filter((r) => r.status === 'absent').length;
    const late = rows.filter((r) => r.status === 'late').length;
    const leave = rows.filter((r) => r.status === 'leave').length;
    const marked = present + absent + late + leave;
    const good = present + late;
    const rate = marked ? Math.round((good / marked) * 100) : 0;
    return { present, absent, late, leave, marked, rate };
});

function dayName(dateStr) {
    const d = new Date(dateStr + 'T00:00:00');
    return dayBn[d.getDay()] || '—';
}

function statusLabel(status) {
    return statusBn[status] || status || '—';
}
</script>

<template>
    <Head title="উপস্থিতি" />
    <PortalShell :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="att">
            <header class="att-head">
                <h1>উপস্থিতি</h1>
                <p>
                    {{ classLabel || 'শ্রেণী' }}
                    <span v-if="attendance.length"> · মোট {{ attendance.length }} রেকর্ড</span>
                </p>
            </header>

            <div class="att-bar">
                <div class="att-tabs" role="tablist">
                    <button
                        v-for="m in months"
                        :key="m.key"
                        type="button"
                        class="att-tab"
                        :class="{ on: activeMonth === m.key }"
                        @click="activeMonth = m.key"
                    >
                        {{ m.label }}
                    </button>
                </div>
            </div>

            <div class="att-summary">
                <div class="att-stat is-present">
                    <span>উপস্থিত</span>
                    <strong>{{ summary.present }}</strong>
                </div>
                <div class="att-stat is-absent">
                    <span>অনুপস্থিত</span>
                    <strong>{{ summary.absent }}</strong>
                </div>
                <div class="att-stat is-late">
                    <span>বিলম্ব / ছুটি</span>
                    <strong>{{ summary.late + summary.leave }}</strong>
                </div>
                <div class="att-stat is-rate">
                    <span>হাজিরার হার</span>
                    <strong>{{ summary.rate }}%</strong>
                </div>
            </div>

            <div class="att-box">
                <div class="att-box-title">
                    {{ months.find((m) => m.key === activeMonth)?.label || 'মাসিক রেকর্ড' }}
                </div>
                <div class="att-table-wrap">
                    <table v-if="monthRows.length" class="att-table">
                        <thead>
                            <tr>
                                <th class="c-sl">ক্রমিক</th>
                                <th class="c-date">তারিখ</th>
                                <th class="c-day">দিন</th>
                                <th>স্ট্যাটাস</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(a, i) in monthRows" :key="a.date">
                                <td class="c-sl">{{ i + 1 }}</td>
                                <td class="c-date">{{ formatDate(a.date) }}</td>
                                <td class="c-day">{{ dayName(a.date) }}</td>
                                <td>
                                    <span class="att-pill" :class="`is-${a.status || 'unknown'}`">
                                        {{ statusLabel(a.status) }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="att-empty">এই মাসে কোনো উপস্থিতির রেকর্ড নেই।</p>
                </div>
            </div>

            <div class="att-legend">
                <span><i class="dot is-present" /> উপস্থিত</span>
                <span><i class="dot is-late" /> বিলম্ব</span>
                <span><i class="dot is-leave" /> ছুটি</span>
                <span><i class="dot is-absent" /> অনুপস্থিত</span>
            </div>
        </div>
    </PortalShell>
</template>

<style scoped>
.att {
    --att-navy: #0b3d6e;
    --att-line: #d7dee7;
    --att-muted: #6b7785;
}

.att-head {
    margin-bottom: 1rem;
    text-align: center;
}
.att-head h1 {
    margin: 0;
    color: var(--att-navy);
    font-size: 1.45rem;
    font-weight: 800;
}
.att-head p {
    margin: 0.35rem 0 0;
    color: var(--att-muted);
    font-size: 0.9rem;
}

.att-bar {
    margin-bottom: 0.85rem;
    padding: 0.65rem 0.75rem;
    border: 1px solid var(--att-line);
    border-radius: 6px;
    background: #f4f8fb;
}
:global(.dark) .att-bar {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.att-tabs {
    display: flex;
    flex-wrap: nowrap;
    gap: 0.35rem;
    overflow-x: auto;
    scrollbar-width: none;
}
.att-tabs::-webkit-scrollbar {
    display: none;
}
.att-tab {
    flex-shrink: 0;
    min-height: 2.15rem;
    padding: 0.35rem 0.85rem;
    border: 1px solid var(--att-line);
    border-radius: 4px;
    background: #fff;
    color: #334155;
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
}
:global(.dark) .att-tab {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.12);
    color: #e2e8f0;
}
.att-tab.on {
    background: var(--att-navy);
    border-color: var(--att-navy);
    color: #fff;
}

.att-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.65rem;
    margin-bottom: 0.85rem;
}
.att-stat {
    padding: 0.75rem 0.5rem;
    border: 1px solid var(--att-line);
    border-radius: 6px;
    background: #f4f8fb;
    text-align: center;
}
:global(.dark) .att-stat {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.att-stat span {
    display: block;
    margin-bottom: 0.2rem;
    color: var(--att-muted);
    font-size: 0.72rem;
    font-weight: 600;
}
.att-stat strong {
    display: block;
    color: var(--att-navy);
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.15;
}
:global(.dark) .att-stat strong {
    color: #e2e8f0;
}
.att-stat.is-present strong { color: #1a7a3c; }
.att-stat.is-absent strong { color: #c0392b; }
.att-stat.is-late strong { color: #d68910; }
.att-stat.is-rate strong { color: #f15a22; }

.att-box {
    overflow: hidden;
    border: 1px solid var(--att-line);
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 0 3px rgb(0 0 0 / 0.08);
}
:global(.dark) .att-box {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
}
.att-box-title {
    padding: 0.7rem 0.9rem;
    background: var(--att-navy);
    color: #fff;
    font-size: 0.92rem;
    font-weight: 700;
}

.att-table-wrap {
    overflow-x: auto;
}
.att-table {
    width: 100%;
    min-width: 420px;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.att-table th,
.att-table td {
    border: 1px solid #cfd8e3;
    padding: 0.65rem 0.7rem;
    text-align: center;
    vertical-align: middle;
}
:global(.dark) .att-table th,
:global(.dark) .att-table td {
    border-color: rgb(255 255 255 / 0.1);
}
.att-table thead th {
    background: #124a78;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
.att-table tbody td {
    color: #1e293b;
    background: #fff;
}
:global(.dark) .att-table tbody td {
    background: transparent;
    color: #e2e8f0;
}
.att-table tbody tr:nth-child(even) td {
    background: #f8fafc;
}
:global(.dark) .att-table tbody tr:nth-child(even) td {
    background: rgb(255 255 255 / 0.02);
}
.c-sl { width: 4rem; }
.c-date {
    width: 9rem;
    font-weight: 700;
    white-space: nowrap;
}
.c-day { width: 5rem; }

.att-pill {
    display: inline-block;
    min-width: 4.5rem;
    padding: 0.28rem 0.65rem;
    border-radius: 3px;
    font-size: 0.78rem;
    font-weight: 700;
}
.att-pill.is-present {
    background: #e8f7ee;
    color: #1a7a3c;
}
.att-pill.is-absent {
    background: #fdecea;
    color: #c0392b;
}
.att-pill.is-late {
    background: #fff4e5;
    color: #c47a00;
}
.att-pill.is-leave {
    background: #eef2ff;
    color: #3730a3;
}
.att-pill.is-unknown {
    background: #f1f5f9;
    color: #64748b;
}

.att-empty {
    margin: 0;
    padding: 2rem 1rem;
    text-align: center;
    color: var(--att-muted);
    font-size: 0.9rem;
}

.att-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 0.85rem 1.25rem;
    margin-top: 0.85rem;
    padding: 0.35rem 0.15rem;
    color: var(--att-muted);
    font-size: 0.78rem;
    font-weight: 600;
}
.att-legend span {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.dot {
    display: inline-block;
    width: 0.55rem;
    height: 0.55rem;
    border-radius: 999px;
}
.dot.is-present { background: #1a7a3c; }
.dot.is-absent { background: #c0392b; }
.dot.is-late { background: #d68910; }
.dot.is-leave { background: #3730a3; }

@media (max-width: 640px) {
    .att-head h1 { font-size: 1.25rem; }
    .att-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .att-table { font-size: 0.8rem; }
    .att-table th,
    .att-table td { padding: 0.5rem 0.45rem; }
}
</style>
