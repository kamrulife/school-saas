<script setup>
import { Head, router } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/holidays.css?raw';

const props = defineProps({ title: String, year: Number, years: Array, rows: Array, total: String });

const pick = (y) => router.get('/vacation', { year: y }, { preserveScroll: true, preserveState: true });
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="holidays-panel">
            <h1 class="holidays-heading">{{ title || 'ছুটির তালিকা' }}</h1>
            <p class="holidays-sub">সরকারি/বেসরকারি মাধ্যমিক ও নিম্নমাধ্যমিক বিদ্যালয়সমূহের অনুমোদিত ছুটির তালিকা <span>(শুক্রবার ব্যতীত দিন সংখ্যা)</span></p>

            <div class="holidays-bar">
                <label for="holiday_year">বছর</label>
                <select id="holiday_year" :value="year" @change="pick($event.target.value)">
                    <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                </select>
                <span class="holidays-chip">{{ year }} সাল</span>
            </div>

            <div class="holidays-table-wrap">
                <table class="holidays-table">
                    <thead>
                        <tr>
                            <th class="col-sl">ক্রমিক</th>
                            <th>পর্বের নাম</th>
                            <th>তারিখ ও বার</th>
                            <th class="col-days">দিন সংখ্যা</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, i) in rows" :key="i">
                            <td class="col-sl">{{ i + 1 }}</td>
                            <td class="col-title">
                                <span class="holidays-name">{{ row.title }}</span>
                            </td>
                            <td class="col-date">
                                <span class="holidays-from">{{ row.from }}</span>
                                <template v-if="row.to">
                                    <i class="fa fa-arrow-right" aria-hidden="true"></i>
                                    <span class="holidays-to">{{ row.to }}</span>
                                </template>
                            </td>
                            <td class="col-days"><span class="holidays-days">{{ row.days }}</span></td>
                        </tr>
                        <tr v-if="!rows.length">
                            <td colspan="4" class="holidays-empty">এই বছরের কোনো ছুটি এখনো যোগ করা হয়নি।</td>
                        </tr>
                    </tbody>
                    <tfoot v-if="rows.length">
                        <tr>
                            <td colspan="3" class="holidays-total-label">মোট ছুটির দিন (শুক্রবার বাদে)</td>
                            <td class="holidays-total-value">{{ total }} দিন</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</template>
