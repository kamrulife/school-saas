<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Download, FileText } from 'lucide-vue-next';
import PortalShell from '../../Components/PortalShell.vue';
import { formatDate } from '../../Utils/format';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    downloads: { type: Array, default: () => [] },
});

const activeCat = ref('all');

const categories = computed(() => {
    const map = new Map();
    for (const d of props.downloads || []) {
        const key = (d.category || 'সাধারণ').trim() || 'সাধারণ';
        map.set(key, (map.get(key) || 0) + 1);
    }
    return [
        { key: 'all', label: 'সব', count: props.downloads.length },
        ...[...map.entries()]
            .sort((a, b) => a[0].localeCompare(b[0], 'bn'))
            .map(([key, count]) => ({ key, label: key, count })),
    ];
});

const rows = computed(() => {
    if (activeCat.value === 'all') return props.downloads;
    return props.downloads.filter((d) => ((d.category || 'সাধারণ').trim() || 'সাধারণ') === activeCat.value);
});

const classLabel = computed(() => {
    if (!props.student) return 'স্কুল ডাউনলোড';
    return [props.student.class_name, props.student.section_name].filter(Boolean).join(' - ') || 'শ্রেণী';
});
</script>

<template>
    <Head title="ডাউনলোডসমূহ" />
    <PortalShell
        :children="children"
        :selected="selected"
        :student="student"
        :application="application"
        :require-student="false"
    >
        <div class="dl">
            <header class="dl-head">
                <h1>ডাউনলোডসমূহ</h1>
                <p>
                    {{ classLabel }}
                    <span v-if="downloads.length"> · {{ downloads.length }}টি ফাইল</span>
                </p>
            </header>

            <div v-if="categories.length > 1" class="dl-bar">
                <div class="dl-tabs" role="tablist">
                    <button
                        v-for="c in categories"
                        :key="c.key"
                        type="button"
                        class="dl-tab"
                        :class="{ on: activeCat === c.key }"
                        @click="activeCat = c.key"
                    >
                        {{ c.label }}
                        <em>{{ c.count }}</em>
                    </button>
                </div>
            </div>

            <div class="dl-box">
                <div class="dl-box-title">
                    {{ activeCat === 'all' ? 'ফর্ম, সিলেবাস ও অন্যান্য ফাইল' : activeCat }}
                </div>
                <div class="dl-table-wrap">
                    <table v-if="rows.length" class="dl-table">
                        <thead>
                            <tr>
                                <th class="c-sl">ক্রমিক</th>
                                <th>ফাইলের নাম</th>
                                <th class="c-cat">ক্যাটাগরি</th>
                                <th class="c-date">তারিখ</th>
                                <th class="c-act">ডাউনলোড</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(d, i) in rows" :key="d.id">
                                <td class="c-sl">{{ i + 1 }}</td>
                                <td class="c-name">
                                    <span class="dl-file">
                                        <span class="dl-icon"><FileText class="size-4" /></span>
                                        <strong>{{ d.title }}</strong>
                                    </span>
                                </td>
                                <td class="c-cat">
                                    <span class="dl-pill">{{ d.category || 'সাধারণ' }}</span>
                                </td>
                                <td class="c-date">{{ formatDate(d.published_on) || '—' }}</td>
                                <td class="c-act">
                                    <a
                                        v-if="d.file_url"
                                        :href="d.file_url"
                                        target="_blank"
                                        rel="noopener"
                                        class="dl-btn"
                                    >
                                        <Download class="size-3.5" /> ডাউনলোড
                                    </a>
                                    <span v-else class="dl-dash">—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="dl-empty">কোনো ফাইল নেই।</p>
                </div>
            </div>
        </div>
    </PortalShell>
</template>

<style scoped>
.dl {
    --dl-navy: #0b3d6e;
    --dl-line: #d7dee7;
    --dl-muted: #6b7785;
}

.dl-head {
    margin-bottom: 1rem;
    text-align: center;
}
.dl-head h1 {
    margin: 0;
    color: var(--dl-navy);
    font-size: 1.45rem;
    font-weight: 800;
}
.dl-head p {
    margin: 0.35rem 0 0;
    color: var(--dl-muted);
    font-size: 0.9rem;
}

.dl-bar {
    margin-bottom: 0.85rem;
    padding: 0.65rem 0.75rem;
    border: 1px solid var(--dl-line);
    border-radius: 6px;
    background: #f4f8fb;
}
:global(.dark) .dl-bar {
    background: rgb(255 255 255 / 0.03);
    border-color: rgb(255 255 255 / 0.1);
}
.dl-tabs {
    display: flex;
    flex-wrap: nowrap;
    gap: 0.35rem;
    overflow-x: auto;
    scrollbar-width: none;
}
.dl-tabs::-webkit-scrollbar {
    display: none;
}
.dl-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    flex-shrink: 0;
    min-height: 2.15rem;
    padding: 0.35rem 0.85rem;
    border: 1px solid var(--dl-line);
    border-radius: 4px;
    background: #fff;
    color: #334155;
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
}
:global(.dark) .dl-tab {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.12);
    color: #e2e8f0;
}
.dl-tab.on {
    background: var(--dl-navy);
    border-color: var(--dl-navy);
    color: #fff;
}
.dl-tab em {
    font-style: normal;
    font-size: 0.68rem;
    opacity: 0.85;
}

.dl-box {
    overflow: hidden;
    border: 1px solid var(--dl-line);
    border-radius: 6px;
    background: #fff;
    box-shadow: 0 0 3px rgb(0 0 0 / 0.08);
}
:global(.dark) .dl-box {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.1);
}
.dl-box-title {
    padding: 0.7rem 0.9rem;
    background: var(--dl-navy);
    color: #fff;
    font-size: 0.92rem;
    font-weight: 700;
}

.dl-table-wrap {
    overflow-x: auto;
}
.dl-table {
    width: 100%;
    min-width: 560px;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.dl-table th,
.dl-table td {
    border: 1px solid #cfd8e3;
    padding: 0.65rem 0.7rem;
    text-align: center;
    vertical-align: middle;
}
:global(.dark) .dl-table th,
:global(.dark) .dl-table td {
    border-color: rgb(255 255 255 / 0.1);
}
.dl-table thead th {
    background: #124a78;
    color: #fff;
    font-weight: 700;
    white-space: nowrap;
}
.dl-table tbody td {
    color: #1e293b;
    background: #fff;
}
:global(.dark) .dl-table tbody td {
    background: transparent;
    color: #e2e8f0;
}
.dl-table tbody tr:nth-child(even) td {
    background: #f8fafc;
}
:global(.dark) .dl-table tbody tr:nth-child(even) td {
    background: rgb(255 255 255 / 0.02);
}

.c-sl { width: 3.5rem; }
.c-cat { width: 7.5rem; }
.c-date {
    width: 7.5rem;
    font-weight: 700;
    white-space: nowrap;
}
.c-act { width: 7.5rem; }
.c-name { text-align: left !important; }

.dl-file {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    text-align: left;
}
.dl-icon {
    display: inline-flex;
    width: 2rem;
    height: 2rem;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    border: 1px solid #cfd8e3;
    border-radius: 4px;
    background: #f1f5f9;
    color: #0b3d6e;
}
:global(.dark) .dl-icon {
    background: rgb(255 255 255 / 0.06);
    border-color: rgb(255 255 255 / 0.12);
    color: #93c5fd;
}
.dl-file strong {
    font-size: 0.88rem;
    font-weight: 700;
}

.dl-pill {
    display: inline-block;
    min-width: 4rem;
    padding: 0.22rem 0.55rem;
    border-radius: 3px;
    background: #e8eef5;
    color: #0b3d6e;
    font-size: 0.72rem;
    font-weight: 700;
}
:global(.dark) .dl-pill {
    background: rgb(255 255 255 / 0.08);
    color: #e2e8f0;
}

.dl-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    min-height: 1.9rem;
    padding: 0.28rem 0.7rem;
    border-radius: 3px;
    background: #0b3d6e;
    color: #fff !important;
    font-size: 0.72rem;
    font-weight: 700;
    text-decoration: none;
}
.dl-btn:hover {
    background: #082f56;
}
.dl-dash {
    color: #94a3b8;
}

.dl-empty {
    margin: 0;
    padding: 2rem 1rem;
    text-align: center;
    color: var(--dl-muted);
    font-size: 0.9rem;
}

@media (max-width: 640px) {
    .dl-head h1 { font-size: 1.25rem; }
    .dl-table { font-size: 0.8rem; }
    .dl-table th,
    .dl-table td { padding: 0.5rem 0.45rem; }
}
</style>
