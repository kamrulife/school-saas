<script setup>
import { computed, ref, watch } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import Theme4Notices from './Theme4Notices.vue';
import css from '../css/notices.css?raw';

const props = defineProps({ title: String, notices: Array, categories: Array });
const design = computed(() => usePage().props.web?.design);
const isT3 = computed(() => design.value === '3');
const isT4 = computed(() => design.value === '4');

const search = ref('');
const category = ref('');
const startDate = ref('');
const endDate = ref('');
const perPage = ref(20);
const current = ref(1);
const table = ref(null);

const filtered = computed(() => {
    const term = search.value.toLowerCase();
    return props.notices.filter(
        (n) =>
            n.title.toLowerCase().includes(term) &&
            (!category.value || n.category === category.value) &&
            (!startDate.value || (n.date && n.date >= startDate.value)) &&
            (!endDate.value || (n.date && n.date <= endDate.value)),
    );
});
watch([search, category, startDate, endDate, perPage], () => (current.value = 1));

const totalPages = computed(() => Math.max(1, Math.ceil(filtered.value.length / perPage.value) || 1));
const rows = computed(() => filtered.value.slice((current.value - 1) * perPage.value, current.value * perPage.value));
const start = computed(() => (current.value - 1) * perPage.value);
const from = computed(() => (filtered.value.length ? start.value + 1 : 0));
const to = computed(() => Math.min(start.value + perPage.value, filtered.value.length));

const pages = computed(() => {
    const max = 7;
    let first = Math.max(1, current.value - Math.floor(max / 2));
    const last = Math.min(totalPages.value, first + max - 1);
    if (last - first < max - 1) first = Math.max(1, last - max + 1);
    return { first, last, list: Array.from({ length: last - first + 1 }, (_, i) => first + i) };
});

function goTo(n) {
    if (n < 1 || n > totalPages.value) return;
    current.value = n;
    table.value?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function clearAll() {
    search.value = '';
    category.value = '';
    startDate.value = '';
    endDate.value = '';
}
</script>

<template>
    <Theme4Notices v-if="isT4" v-bind="props" />
    <template v-else>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="notices-panel">
            <h1 class="notices-heading">{{ title || 'বিজ্ঞপ্তি' }}</h1>

            <div class="notices-filter">
                <div class="notices-filter-title"><svg class="notice-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg> ফিল্টার</div>
                <div class="notices-filter-grid">
                    <label class="notices-field">
                        <span>শিরোনামে খুঁজুন</span>
                        <input v-model="search" type="search" placeholder="বিজ্ঞপ্তির শিরোনাম লিখুন...">
                    </label>
                    <label class="notices-field">
                        <span>ক্যাটাগরি</span>
                        <select v-model="category">
                            <option value="">সব ক্যাটাগরি</option>
                            <option v-for="c in categories" :key="c" :value="c">{{ c }}</option>
                        </select>
                    </label>
                    <label class="notices-field">
                        <span>শুরুর তারিখ</span>
                        <input v-model="startDate" type="date">
                    </label>
                    <label class="notices-field">
                        <span>শেষ তারিখ</span>
                        <input v-model="endDate" type="date">
                    </label>
                    <div class="notices-filter-actions">
                        <button type="button" class="notices-btn notices-btn--clear" @click="clearAll">
                            <svg class="notice-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg> ফিল্টার মুছুন
                        </button>
                    </div>
                </div>
            </div>

            <div class="notices-toolbar">
                <p class="notices-meta">মোট {{ filtered.length }} টি · দেখানো হচ্ছে {{ from }}–{{ to }} · পৃষ্ঠা {{ filtered.length ? current : 0 }}</p>
                <label class="notices-perpage">
                    প্রতি পৃষ্ঠায়
                    <select v-model.number="perPage">
                        <option :value="10">১০টি</option>
                        <option :value="20">২০টি</option>
                        <option :value="50">৫০টি</option>
                        <option :value="100">১০০টি</option>
                    </select>
                </label>
            </div>

            <div ref="table" class="notices-table-wrap">
                <table class="notices-table">
                    <thead>
                        <tr>
                            <th class="col-sl">{{ isT3 ? 'ক্রমিক' : 'SL.' }}</th>
                            <th>{{ isT3 ? 'শিরোনাম' : 'Title' }}</th>
                            <th class="col-cat">{{ isT3 ? 'ক্যাটাগরি' : 'Category' }}</th>
                            <th class="col-date">{{ isT3 ? 'তারিখ' : 'Post Date' }}</th>
                            <th class="col-view">{{ isT3 ? 'দেখুন' : 'View' }}</th>
                            <th class="col-dl">PDF</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(notice, i) in rows" :key="start + i">
                            <td class="col-sl">{{ start + i + 1 }}</td>
                            <td class="col-title">
                                <SiteLink :href="notice.viewUrl">{{ notice.title }}</SiteLink>
                            </td>
                            <td class="col-cat">
                                <span v-if="notice.category" class="notices-badge">{{ notice.category }}</span>
                                <span v-else>—</span>
                            </td>
                            <td class="col-date">{{ notice.displayDate || '—' }}</td>
                            <td class="col-view">
                                <SiteLink class="notices-view" :href="notice.viewUrl" title="বিস্তারিত দেখুন">
                                    <svg class="notice-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg> {{ isT3 ? 'বিস্তারিত' : 'View' }}
                                </SiteLink>
                            </td>
                            <td class="col-dl">
                                <a
                                    v-if="notice.file"
                                    class="notices-dl"
                                    :href="notice.file"
                                    target="_blank"
                                    rel="noopener"
                                    :download="notice.title + '.pdf'"
                                    title="PDF দেখুন / ডাউনলোড"
                                >
                                    <svg class="notice-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                                </a>
                                <span v-else class="notices-dl notices-dl--off" title="PDF নেই">—</span>
                            </td>
                        </tr>
                        <tr v-if="!filtered.length">
                            <td colspan="6" class="notices-empty">কোনো বিজ্ঞপ্তি পাওয়া যায়নি। অনুগ্রহ করে ফিল্টার পরিবর্তন করুন।</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav v-if="filtered.length > perPage" class="notices-pager" aria-label="পেজিনেশন">
                <button type="button" class="notices-pager-btn" :disabled="current <= 1" @click="goTo(current - 1)">‹ পূর্ববর্তী</button>
                <template v-if="pages.first > 1">
                    <button type="button" class="notices-pager-num" @click="goTo(1)">1</button>
                    <span v-if="pages.first > 2" class="notices-pager-dots">…</span>
                </template>
                <button
                    v-for="n in pages.list"
                    :key="n"
                    type="button"
                    class="notices-pager-num"
                    :class="{ active: n === current }"
                    @click="goTo(n)"
                >{{ n }}</button>
                <template v-if="pages.last < totalPages">
                    <span v-if="pages.last < totalPages - 1" class="notices-pager-dots">…</span>
                    <button type="button" class="notices-pager-num" @click="goTo(totalPages)">{{ totalPages }}</button>
                </template>
                <button type="button" class="notices-pager-btn" :disabled="current >= totalPages" @click="goTo(current + 1)">পরবর্তী ›</button>
            </nav>
        </div>
    </div>
    </template>
</template>
