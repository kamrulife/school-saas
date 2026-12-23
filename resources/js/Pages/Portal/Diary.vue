<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import PortalShell from '../../Components/PortalShell.vue';
import { formatDate } from '../../Utils/format';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    diaries: { type: Array, default: () => [] },
});

const classLabel = computed(() => {
    if (!props.student) return '';
    return [props.student.class_name, props.student.section_name].filter(Boolean).join(' - ');
});

const todayKey = new Date().toISOString().slice(0, 10);
const todayEntries = computed(() => props.diaries.filter((d) => d.entry_date === todayKey));
const olderEntries = computed(() => props.diaries.filter((d) => d.entry_date !== todayKey));
</script>

<template>
    <Head title="দৈনিক পড়ালেখা" />
    <PortalShell :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="dy">
            <header class="dy-head">
                <h1>দৈনিক পড়ালেখা</h1>
                <p>
                    {{ classLabel || 'শ্রেণী' }}
                    <span v-if="diaries.length"> · {{ diaries.length }}টি এন্ট্রি</span>
                </p>
            </header>

            <section v-if="todayEntries.length" class="dy-box">
                <div class="dy-box-title">আজকের ডায়েরি</div>
                <ul class="dy-list">
                    <li v-for="d in todayEntries" :key="d.id" class="dy-item is-today">
                        <div class="dy-item-top">
                            <h2>{{ d.title }}</h2>
                            <span class="dy-date">{{ formatDate(d.entry_date) }}</span>
                        </div>
                        <p v-if="d.body" class="dy-body">{{ d.body }}</p>
                    </li>
                </ul>
            </section>

            <section class="dy-box">
                <div class="dy-box-title">{{ todayEntries.length ? 'আগের এন্ট্রি' : 'ডায়েরি তালিকা' }}</div>
                <div class="dy-table-wrap">
                    <table v-if="(todayEntries.length ? olderEntries : diaries).length" class="dy-table">
                        <thead>
                            <tr>
                                <th class="c-sl">ক্রমিক</th>
                                <th class="c-date">তারিখ</th>
                                <th>বিষয় / নোট</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(d, i) in (todayEntries.length ? olderEntries : diaries)" :key="d.id">
                                <td class="c-sl">{{ i + 1 }}</td>
                                <td class="c-date">{{ formatDate(d.entry_date) }}</td>
                                <td class="c-note">
                                    <strong>{{ d.title }}</strong>
                                    <p v-if="d.body">{{ d.body }}</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="dy-empty">কোনো ডায়েরি এন্ট্রি নেই।</p>
                </div>
            </section>
        </div>
    </PortalShell>
</template>

<style scoped>
.dy {
    --dy-navy: #0b3d6e;
    --dy-line: #d7dee7;
    --dy-muted: #6b7785;
}

.dy-head {
    margin-bottom: 1rem;
    text-align: center;
}
.dy-head h1 {
    margin: 0;
    color: var(--dy-navy);
    font-size: 1.45rem;
    font-weight: 800;
}
.dy-head p {
    margin: 0.35rem 0 0;
    color: var(--dy-muted);
    font-size: 0.9rem;
}

.dy-box {
    margin-bottom: 0.85rem;
    overflow: hidden;
    border: 1px solid var(--dy-line);
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 0 3px rgb(0 0 0 / 0.08);
}
:global(.dark) .dy-box {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
}
.dy-box-title {
    padding: 0.7rem 0.9rem;
    background: var(--dy-navy);
    color: #fff;
    font-size: 0.92rem;
    font-weight: 700;
}

.dy-list {
    margin: 0;
    padding: 0;
    list-style: none;
}
.dy-item {
    padding: 0.95rem 1rem;
    border-bottom: 1px solid var(--dy-line);
}
.dy-item:last-child {
    border-bottom: 0;
}
.dy-item.is-today {
    background: #f0f7fc;
}
:global(.dark) .dy-item.is-today {
    background: rgb(14 165 233 / 0.08);
}
.dy-item-top {
    display: flex;
    flex-wrap: wrap;
    align-items: baseline;
    justify-content: space-between;
    gap: 0.5rem;
}
.dy-item-top h2 {
    margin: 0;
    color: #0f172a;
    font-size: 0.98rem;
    font-weight: 700;
}
:global(.dark) .dy-item-top h2 {
    color: #f8fafc;
}
.dy-date {
    color: var(--dy-muted);
    font-size: 0.78rem;
    font-weight: 600;
}
.dy-body {
    margin: 0.55rem 0 0;
    color: #334155;
    font-size: 0.88rem;
    line-height: 1.55;
    white-space: pre-wrap;
}
:global(.dark) .dy-body {
    color: #cbd5e1;
}

.dy-table-wrap {
    overflow-x: auto;
}
.dy-table {
    width: 100%;
    min-width: 480px;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.dy-table th,
.dy-table td {
    border: 1px solid #cfd8e3;
    padding: 0.65rem 0.7rem;
    text-align: center;
    vertical-align: top;
}
:global(.dark) .dy-table th,
:global(.dark) .dy-table td {
    border-color: rgb(255 255 255 / 0.1);
}
.dy-table thead th {
    background: #124a78;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
.dy-table tbody td {
    color: #1e293b;
    background: #fff;
}
:global(.dark) .dy-table tbody td {
    background: transparent;
    color: #e2e8f0;
}
.dy-table tbody tr:nth-child(even) td {
    background: #f8fafc;
}
:global(.dark) .dy-table tbody tr:nth-child(even) td {
    background: rgb(255 255 255 / 0.02);
}
.c-sl {
    width: 3.5rem;
}
.c-date {
    width: 7.5rem;
    font-weight: 700;
    white-space: nowrap;
}
.c-note {
    text-align: left !important;
}
.c-note strong {
    display: block;
    font-weight: 700;
}
.c-note p {
    margin: 0.35rem 0 0;
    color: var(--dy-muted);
    font-size: 0.82rem;
    line-height: 1.5;
    white-space: pre-wrap;
}

.dy-empty {
    margin: 0;
    padding: 2rem 1rem;
    text-align: center;
    color: var(--dy-muted);
    font-size: 0.9rem;
}

@media (max-width: 640px) {
    .dy-head h1 {
        font-size: 1.25rem;
    }
    .dy-table {
        font-size: 0.8rem;
    }
}
</style>
