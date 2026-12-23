<script setup>
import { computed, reactive } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/attendance.css?raw';

const props = defineProps({ title: String, rows: Array, classes: Array, filters: Object });

const form = reactive({
    class: props.filters.class ? String(props.filters.class) : '',
    date: props.filters.date,
});

const query = () => Object.fromEntries(
    Object.entries({ class: form.class || undefined, date: form.date }).filter(([, v]) => v !== undefined && v !== ''),
);

const find = () => router.get('/student-attendance', query(), { preserveScroll: true });
const reset = () => router.get('/student-attendance', {}, { preserveScroll: true });

const summary = computed(() => {
    const total = props.rows.reduce((s, r) => s + (r.total || 0), 0);
    const present = props.rows.reduce((s, r) => s + (r.present || 0), 0);
    const absent = props.rows.reduce((s, r) => s + (r.absent || 0), 0);
    return { total, present, absent, rate: total ? Math.round((present / total) * 100) : 0 };
});

function pct(row) {
    if (!row.total) return 0;
    return Math.round((row.present / row.total) * 100);
}
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="att-panel">
            <h1 class="att-heading">{{ title || 'উপস্থিতি' }}</h1>
            <p class="att-sub">শ্রেণী ও তারিখ অনুযায়ী শিক্ষার্থী হাজিরা তথ্য</p>

            <form class="att-filter" @submit.prevent="find">
                <label class="att-field">
                    <span>শ্রেণী</span>
                    <select v-model="form.class">
                        <option value="">সব শ্রেণী</option>
                        <option v-for="c in classes" :key="c.id" :value="String(c.id)">{{ c.name }}</option>
                    </select>
                </label>
                <label class="att-field">
                    <span>তারিখ</span>
                    <input v-model="form.date" type="date">
                </label>
                <div class="att-filter-actions">
                    <button type="submit" class="att-btn att-btn--primary"><i class="fa fa-search" aria-hidden="true"></i> খুঁজুন</button>
                    <button type="button" class="att-btn" @click="reset">রিসেট</button>
                </div>
            </form>

            <div v-if="rows.length" class="att-summary">
                <div class="att-stat">
                    <span>মোট</span>
                    <strong>{{ summary.total }}</strong>
                </div>
                <div class="att-stat is-present">
                    <span>উপস্থিত</span>
                    <strong>{{ summary.present }}</strong>
                </div>
                <div class="att-stat is-absent">
                    <span>অনুপস্থিত</span>
                    <strong>{{ summary.absent }}</strong>
                </div>
                <div class="att-stat is-rate">
                    <span>উপস্থিতির হার</span>
                    <strong>{{ summary.rate }}%</strong>
                </div>
            </div>

            <p class="att-meta">তারিখ: {{ filters.date }} · {{ rows.length }}টি সেকশন</p>

            <div class="att-table-wrap">
                <table class="att-table">
                    <thead>
                        <tr>
                            <th width="8%">ক্রমিক</th>
                            <th width="18%">শ্রেণী</th>
                            <th width="14%">সেকশন</th>
                            <th width="12%">মোট</th>
                            <th width="14%">উপস্থিত</th>
                            <th width="14%">অনুপস্থিত</th>
                            <th width="10%">হার</th>
                            <th width="10%">তারিখ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, i) in rows" :key="i">
                            <td>{{ i + 1 }}</td>
                            <td class="att-class">{{ row.class || '—' }}</td>
                            <td>{{ row.section || '—' }}</td>
                            <td>{{ row.total }}</td>
                            <td><span class="att-pill is-present">{{ row.present }}</span></td>
                            <td><span class="att-pill is-absent">{{ row.absent }}</span></td>
                            <td>
                                <span class="att-rate" :class="{ high: pct(row) >= 80, mid: pct(row) >= 50 && pct(row) < 80, low: pct(row) < 50 }">
                                    {{ pct(row) }}%
                                </span>
                            </td>
                            <td>{{ filters.date }}</td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td colspan="8" class="att-empty">এই তারিখের হাজিরা পাওয়া যায়নি।</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
