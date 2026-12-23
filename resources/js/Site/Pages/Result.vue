<script setup>
import { computed, reactive, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/result.css?raw';

const props = defineProps({ title: String, exams: Array });

const unique = (key) => [...new Set(props.exams.map((e) => e[key]).filter(Boolean))];
const options = computed(() => ({
    class: unique('class'),
    year: unique('year'),
    name: unique('name'),
}));

const form = reactive({ class: '', year: '', name: '' });
const applied = ref({ ...form });
const page = ref(1);
const PER_PAGE = 20;

const filtered = computed(() =>
    props.exams.filter((e) => Object.entries(applied.value).every(([k, v]) => !v || e[k] === v)),
);

const lastPage = computed(() => Math.max(1, Math.ceil(filtered.value.length / PER_PAGE)));
const rows = computed(() => filtered.value.slice((page.value - 1) * PER_PAGE, page.value * PER_PAGE));
const from = computed(() => (filtered.value.length ? (page.value - 1) * PER_PAGE + 1 : 0));
const to = computed(() => Math.min(page.value * PER_PAGE, filtered.value.length));

watch(filtered, () => { page.value = 1; });

function find() {
    applied.value = { ...form };
}

function reset() {
    form.class = '';
    form.year = '';
    form.name = '';
    applied.value = { class: '', year: '', name: '' };
}

function goTo(n) {
    if (n < 1 || n > lastPage.value) return;
    page.value = n;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="result-panel">
            <h1 class="result-heading">{{ title }}</h1>
            <p class="result-sub">শ্রেণী, সাল ও পরীক্ষার নাম দিয়ে স্কুল পরীক্ষার ফলাফল খুঁজুন</p>

            <form class="result-filter" @submit.prevent="find">
                <label class="result-field">
                    <span>শ্রেণী</span>
                    <select v-model="form.class">
                        <option value="">সব শ্রেণী</option>
                        <option v-for="o in options.class" :key="o" :value="o">{{ o }}</option>
                    </select>
                </label>
                <label class="result-field">
                    <span>সাল</span>
                    <select v-model="form.year">
                        <option value="">সব সাল</option>
                        <option v-for="o in options.year" :key="o" :value="o">{{ o }}</option>
                    </select>
                </label>
                <label class="result-field">
                    <span>পরীক্ষার নাম</span>
                    <select v-model="form.name">
                        <option value="">সব পরীক্ষা</option>
                        <option v-for="o in options.name" :key="o" :value="o">{{ o }}</option>
                    </select>
                </label>
                <div class="result-filter-actions">
                    <button type="submit" class="result-btn result-btn--primary"><i class="fa fa-search" aria-hidden="true"></i> খুঁজুন</button>
                    <button type="button" class="result-btn" @click="reset">রিসেট</button>
                </div>
            </form>

            <p class="result-meta">মোট {{ filtered.length }} টি · দেখানো হচ্ছে {{ from }}–{{ to }}</p>

            <div class="result-table-wrap">
                <table class="result-table">
                    <thead>
                        <tr>
                            <th width="7%">ক্রমিক</th>
                            <th width="16%">শ্রেণী</th>
                            <th width="12%">সেকশন</th>
                            <th width="12%">শিফট</th>
                            <th width="12%">সাল</th>
                            <th width="25%">পরীক্ষার নাম</th>
                            <th width="16%">দেখুন</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(exam, i) in rows" :key="i">
                            <td>{{ (page - 1) * PER_PAGE + i + 1 }}</td>
                            <td class="result-class">{{ exam.class }}</td>
                            <td>{{ exam.section || 'সকল' }}</td>
                            <td>{{ exam.shift || 'সকল' }}</td>
                            <td>{{ exam.year || '—' }}</td>
                            <td class="result-name">{{ exam.name }}</td>
                            <td>
                                <a :href="exam.url" class="result-view" target="_blank" rel="noopener noreferrer">
                                    <i class="fa fa-eye" aria-hidden="true"></i> দেখুন
                                </a>
                            </td>
                        </tr>
                        <tr v-if="!filtered.length">
                            <td colspan="7" class="result-empty">কোনো ফলাফল পাওয়া যায়নি।</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav v-if="lastPage > 1" class="result-pager" aria-label="পেজিনেশন">
                <button type="button" class="result-pager-btn" :disabled="page <= 1" @click="goTo(page - 1)">‹ পূর্ববর্তী</button>
                <button
                    v-for="n in lastPage"
                    :key="n"
                    type="button"
                    class="result-pager-num"
                    :class="{ active: n === page }"
                    @click="goTo(n)"
                >{{ n }}</button>
                <button type="button" class="result-pager-btn" :disabled="page >= lastPage" @click="goTo(page + 1)">পরবর্তী ›</button>
            </nav>
        </div>
    </div>
</template>
