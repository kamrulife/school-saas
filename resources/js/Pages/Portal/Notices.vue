<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { Eye, FileText } from 'lucide-vue-next';
import PortalShell from '../../Components/PortalShell.vue';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    notices: { type: Array, default: () => [] },
    categories: { type: Array, default: () => [] },
});

const search = ref('');
const category = ref('');
const perPage = ref(20);
const current = ref(1);

const qs = computed(() => (props.selected ? `?student_id=${props.selected}` : ''));

const filtered = computed(() => {
    const term = search.value.trim().toLowerCase();
    return props.notices.filter(
        (n) =>
            (!term || n.title.toLowerCase().includes(term)) &&
            (!category.value || n.category === category.value),
    );
});

watch([search, category, perPage], () => (current.value = 1));

const totalPages = computed(() => Math.max(1, Math.ceil(filtered.value.length / perPage.value) || 1));
const start = computed(() => (current.value - 1) * perPage.value);
const rows = computed(() => filtered.value.slice(start.value, start.value + perPage.value));
</script>

<template>
    <Head title="নোটিশ বোর্ড" />
    <PortalShell title="নোটিশ বোর্ড" subtitle="বিজ্ঞপ্তি তালিকা" :children="children" :selected="selected" :student="student" :application="application" :require-student="false">
        <div class="nb-panel">
            <div class="nb-filter">
                <input v-model="search" type="search" class="nb-input" placeholder="শিরোনামে খুঁজুন..." />
                <select v-model="category" class="nb-input">
                    <option value="">সব ক্যাটাগরি</option>
                    <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                </select>
                <select v-model.number="perPage" class="nb-input nb-perpage">
                    <option :value="10">১০টি</option>
                    <option :value="20">২০টি</option>
                    <option :value="50">৫০টি</option>
                </select>
            </div>

            <div class="nb-table-wrap">
                <table class="nb-table">
                    <thead>
                        <tr>
                            <th class="col-sl">SL.</th>
                            <th>Title</th>
                            <th class="col-cat">Category</th>
                            <th class="col-date">Post Date</th>
                            <th class="col-view">View</th>
                            <th class="col-dl">PDF</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(n, i) in rows" :key="n.id">
                            <td class="col-sl">{{ start + i + 1 }}</td>
                            <td class="col-title">
                                <Link :href="`/portal/notices/${n.id}${qs}`" class="nb-title-link">{{ n.title }}</Link>
                            </td>
                            <td class="col-cat">
                                <span class="nb-badge">{{ n.category }}</span>
                            </td>
                            <td class="col-date">{{ n.display_date || '—' }}</td>
                            <td class="col-view">
                                <Link :href="`/portal/notices/${n.id}${qs}`" class="nb-view" title="বিস্তারিত দেখুন">
                                    <Eye class="size-3.5" /> View
                                </Link>
                            </td>
                            <td class="col-dl">
                                <a
                                    v-if="n.file_url"
                                    :href="n.file_url"
                                    target="_blank"
                                    rel="noopener"
                                    class="nb-pdf"
                                    :title="'PDF: ' + n.title"
                                >
                                    <FileText class="size-4" />
                                </a>
                                <span v-else class="nb-pdf-off">—</span>
                            </td>
                        </tr>
                        <tr v-if="!filtered.length">
                            <td colspan="6" class="nb-empty">কোনো নোটিশ পাওয়া যায়নি।</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="filtered.length > perPage" class="nb-pager">
                <button type="button" class="nb-page-btn" :disabled="current <= 1" @click="current--">‹ পূর্ববর্তী</button>
                <span class="text-xs text-slate-500">পৃষ্ঠা {{ current }} / {{ totalPages }}</span>
                <button type="button" class="nb-page-btn" :disabled="current >= totalPages" @click="current++">পরবর্তী ›</button>
            </div>
        </div>
    </PortalShell>
</template>

<style scoped>
.nb-panel {
    overflow: hidden;
    border-radius: 12px;
    background: #fff;
    box-shadow: 0 1px 3px rgb(15 23 42 / 0.08);
    outline: 1px solid #dee2e6;
}
:global(.dark) .nb-panel {
    background: rgb(15 23 42);
    outline-color: rgb(255 255 255 / 0.1);
}
.nb-filter {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    padding: 1rem;
    background: #f7fafc;
    border-bottom: 1px solid #dee2e6;
}
:global(.dark) .nb-filter {
    background: rgb(255 255 255 / 0.03);
    border-bottom-color: rgb(255 255 255 / 0.08);
}
.nb-input {
    height: 38px;
    min-width: 160px;
    flex: 1;
    padding: 0 10px;
    border: 1px solid #c5d0dc;
    border-radius: 6px;
    background: #fff;
    font-size: 13px;
    color: #222;
}
.nb-perpage {
    flex: 0 0 110px;
    min-width: 110px;
}
:global(.dark) .nb-input {
    background: rgb(15 23 42);
    border-color: rgb(255 255 255 / 0.15);
    color: #e2e8f0;
}
.nb-table-wrap {
    overflow-x: auto;
}
.nb-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 14px;
}
.nb-table thead th {
    background: #083d69;
    color: #fff;
    font-weight: 700;
    padding: 12px 10px;
    text-align: left;
    white-space: nowrap;
    border: 1px solid #062f52;
}
.nb-table tbody td {
    padding: 11px 10px;
    border: 1px solid #dee2e6;
    color: #1e293b;
    vertical-align: middle;
}
:global(.dark) .nb-table tbody td {
    border-color: rgb(255 255 255 / 0.08);
    color: #e2e8f0;
}
.nb-table tbody tr:nth-child(even) {
    background: #f8fafc;
}
:global(.dark) .nb-table tbody tr:nth-child(even) {
    background: rgb(255 255 255 / 0.03);
}
.col-sl {
    width: 56px;
    text-align: center !important;
}
.col-cat {
    width: 120px;
    text-align: center !important;
}
.col-date {
    width: 140px;
    text-align: center !important;
    white-space: nowrap;
}
.col-view {
    width: 100px;
    text-align: center !important;
}
.col-dl {
    width: 64px;
    text-align: center !important;
}
.nb-title-link {
    color: #0b4f8a;
    font-weight: 600;
    text-decoration: none;
}
.nb-title-link:hover {
    text-decoration: underline;
}
:global(.dark) .nb-title-link {
    color: #7dd3fc;
}
.nb-badge {
    display: inline-block;
    padding: 3px 12px;
    border-radius: 999px;
    background: #e8eef5;
    color: #083d69;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}
:global(.dark) .nb-badge {
    background: rgb(14 165 233 / 0.15);
    color: #7dd3fc;
}
.nb-view {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 6px 12px;
    border-radius: 6px;
    background: #083d69;
    color: #fff !important;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
}
.nb-view:hover {
    background: #0b4f8a;
}
.nb-pdf {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 6px;
    border: 1.5px solid #f1a0a0;
    color: #dc2626;
    background: #fff;
}
.nb-pdf:hover {
    background: #fef2f2;
}
:global(.dark) .nb-pdf {
    background: transparent;
}
.nb-pdf-off {
    color: #94a3b8;
}
.nb-empty {
    text-align: center !important;
    padding: 2.5rem 1rem !important;
    color: #94a3b8;
}
.nb-pager {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 1rem;
    padding: 0.85rem;
    border-top: 1px solid #dee2e6;
}
.nb-page-btn {
    padding: 6px 12px;
    border-radius: 6px;
    border: 1px solid #c5d0dc;
    background: #fff;
    font-size: 12px;
    font-weight: 600;
    color: #083d69;
}
.nb-page-btn:disabled {
    opacity: 0.4;
}
</style>
