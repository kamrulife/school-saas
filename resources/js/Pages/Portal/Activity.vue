<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { BookOpen, CalendarDays, NotebookPen } from 'lucide-vue-next';
import PortalShell from '../../Components/PortalShell.vue';
import { formatDate } from '../../Utils/format';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    items: { type: Array, default: () => [] },
});

const classLabel = computed(() => {
    if (!props.student) return '';
    return [props.student.class_name, props.student.section_name].filter(Boolean).join(' - ');
});

const summary = computed(() => ({
    total: props.items.length,
    homework: props.items.filter((i) => i.type === 'homework').length,
    diary: props.items.filter((i) => i.type === 'diary').length,
    leave: props.items.filter((i) => i.type === 'leave').length,
}));

function typeIcon(type) {
    if (type === 'diary') return NotebookPen;
    if (type === 'leave') return CalendarDays;
    return BookOpen;
}
</script>

<template>
    <Head title="অ্যাক্টিভিটি" />
    <PortalShell :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student" class="act">
            <header class="act-head">
                <h1>অ্যাক্টিভিটি</h1>
                <p>
                    {{ classLabel || 'শ্রেণী' }}
                    <span v-if="items.length"> · সাম্প্রতিক {{ items.length }}টি কার্যক্রম</span>
                </p>
            </header>

            <div class="act-summary">
                <div class="act-stat">
                    <span>মোট</span>
                    <strong>{{ summary.total }}</strong>
                </div>
                <div class="act-stat is-hw">
                    <span>অ্যাসাইনমেন্ট</span>
                    <strong>{{ summary.homework }}</strong>
                </div>
                <div class="act-stat is-dy">
                    <span>ডায়েরি</span>
                    <strong>{{ summary.diary }}</strong>
                </div>
                <div class="act-stat is-lv">
                    <span>ছুটি</span>
                    <strong>{{ summary.leave }}</strong>
                </div>
            </div>

            <div class="act-box">
                <div class="act-box-title">সাম্প্রতিক কার্যক্রম</div>
                <div class="act-table-wrap">
                    <table v-if="items.length" class="act-table">
                        <thead>
                            <tr>
                                <th class="c-sl">ক্রমিক</th>
                                <th class="c-type">ধরন</th>
                                <th>বিবরণ</th>
                                <th class="c-date">তারিখ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, i) in items" :key="`${item.type}-${i}`">
                                <td class="c-sl">{{ i + 1 }}</td>
                                <td class="c-type">
                                    <span class="act-pill" :class="`is-${item.type || 'homework'}`">
                                        <component :is="typeIcon(item.type)" class="size-3.5 shrink-0" />
                                        {{ item.category || 'কার্যক্রম' }}
                                    </span>
                                </td>
                                <td class="c-body">
                                    <strong>{{ item.title }}</strong>
                                    <small v-if="item.subject">{{ item.subject }}</small>
                                    <em v-if="item.meta" :class="{ 'is-warn': item.state === 'soon' || item.state === 'overdue' }">{{ item.meta }}</em>
                                </td>
                                <td class="c-date">{{ formatDate(item.date) || '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="act-empty">কোনো অ্যাক্টিভিটি নেই।</p>
                </div>
            </div>

            <div class="act-legend">
                <span><i class="dot is-homework" /> অ্যাসাইনমেন্ট</span>
                <span><i class="dot is-diary" /> ডায়েরি</span>
                <span><i class="dot is-leave" /> ছুটি</span>
            </div>
        </div>
    </PortalShell>
</template>

<style scoped>
.act {
    --act-navy: #0b3d6e;
    --act-line: #d7dee7;
    --act-muted: #6b7785;
}

.act-head {
    margin-bottom: 1rem;
    text-align: center;
}
.act-head h1 {
    margin: 0;
    color: var(--act-navy);
    font-size: 1.45rem;
    font-weight: 800;
}
.act-head p {
    margin: 0.35rem 0 0;
    color: var(--act-muted);
    font-size: 0.9rem;
}

.act-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.65rem;
    margin-bottom: 0.85rem;
}
.act-stat {
    padding: 0.75rem 0.5rem;
    border: 1px solid var(--act-line);
    border-radius: 6px;
    background: #f4f8fb;
    text-align: center;
}
:global(.dark) .act-stat {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.act-stat span {
    display: block;
    margin-bottom: 0.2rem;
    color: var(--act-muted);
    font-size: 0.72rem;
    font-weight: 600;
}
.act-stat strong {
    display: block;
    color: var(--act-navy);
    font-size: 1.35rem;
    font-weight: 800;
    line-height: 1.15;
}
:global(.dark) .act-stat strong {
    color: #e2e8f0;
}
.act-stat.is-hw strong { color: #c47a00; }
.act-stat.is-dy strong { color: #3730a3; }
.act-stat.is-lv strong { color: #0e7490; }

.act-box {
    overflow: hidden;
    border: 1px solid var(--act-line);
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 0 3px rgb(0 0 0 / 0.08);
}
:global(.dark) .act-box {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
}
.act-box-title {
    padding: 0.7rem 0.9rem;
    background: var(--act-navy);
    color: #fff;
    font-size: 0.92rem;
    font-weight: 700;
}

.act-table-wrap {
    overflow-x: auto;
}
.act-table {
    width: 100%;
    min-width: 560px;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.act-table th,
.act-table td {
    border: 1px solid #cfd8e3;
    padding: 0.65rem 0.7rem;
    text-align: center;
    vertical-align: middle;
}
:global(.dark) .act-table th,
:global(.dark) .act-table td {
    border-color: rgb(255 255 255 / 0.1);
}
.act-table thead th {
    background: #124a78;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
.act-table tbody td {
    color: #1e293b;
    background: #fff;
}
:global(.dark) .act-table tbody td {
    background: transparent;
    color: #e2e8f0;
}
.act-table tbody tr:nth-child(even) td {
    background: #f8fafc;
}
:global(.dark) .act-table tbody tr:nth-child(even) td {
    background: rgb(255 255 255 / 0.02);
}

.c-sl { width: 3.5rem; }
.c-type { width: 8.5rem; }
.c-date {
    width: 7.5rem;
    font-weight: 700;
    white-space: nowrap;
}
.c-body {
    text-align: left !important;
}
.c-body strong {
    display: block;
    font-weight: 700;
}
.c-body small {
    display: block;
    margin-top: 0.15rem;
    color: var(--act-muted);
    font-size: 0.75rem;
    font-weight: 600;
}
.c-body em {
    display: block;
    margin-top: 0.2rem;
    font-style: normal;
    font-size: 0.72rem;
    font-weight: 700;
    color: #0b3d6e;
}
.c-body em.is-warn {
    color: #c0392b;
}

.act-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.3rem;
    min-width: 6.5rem;
    padding: 0.28rem 0.55rem;
    border-radius: 3px;
    font-size: 0.72rem;
    font-weight: 700;
    white-space: nowrap;
}
.act-pill.is-homework {
    background: #fff4e5;
    color: #c47a00;
}
.act-pill.is-diary {
    background: #eef2ff;
    color: #3730a3;
}
.act-pill.is-leave {
    background: #e0f2fe;
    color: #0e7490;
}

.act-empty {
    margin: 0;
    padding: 2rem 1rem;
    text-align: center;
    color: var(--act-muted);
    font-size: 0.9rem;
}

.act-legend {
    display: flex;
    flex-wrap: wrap;
    gap: 0.85rem 1.25rem;
    margin-top: 0.85rem;
    color: var(--act-muted);
    font-size: 0.78rem;
    font-weight: 600;
}
.act-legend span {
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
.dot.is-homework { background: #c47a00; }
.dot.is-diary { background: #3730a3; }
.dot.is-leave { background: #0e7490; }

@media (max-width: 640px) {
    .act-head h1 { font-size: 1.25rem; }
    .act-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .act-table { font-size: 0.8rem; }
    .act-table th,
    .act-table td { padding: 0.5rem 0.45rem; }
}
</style>
