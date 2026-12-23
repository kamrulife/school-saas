<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/board-results.css?raw';

defineProps({ title: String, boardResults: Array });

const suffix = computed(() => usePage().props.web.settings.web_label_result_suffix || 'ফলাফল');
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="br-panel">
            <h1 class="br-heading">{{ title || 'পাবলিক পরীক্ষার ফলাফল' }}</h1>
            <p class="br-sub">বোর্ড ও পাবলিক পরীক্ষার সারাংশ ফলাফল</p>

            <template v-if="boardResults.length">
                <section v-for="group in boardResults" :key="group.exam" class="br-group">
                    <h2 class="br-group-title">{{ group.exam }} {{ suffix }}</h2>
                    <div class="br-table-wrap">
                        <table class="br-table">
                            <thead>
                                <tr>
                                    <th>সাল</th>
                                    <th>মোট পরীক্ষার্থী</th>
                                    <th>মোট পাশ</th>
                                    <th>A+</th>
                                    <th>A</th>
                                    <th>A-</th>
                                    <th>B</th>
                                    <th>C</th>
                                    <th>D</th>
                                    <th>F</th>
                                    <th>শতকরা</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="row in group.rows" :key="row.year">
                                    <td class="br-year">{{ row.year }}</td>
                                    <td v-for="(cell, i) in row.cells" :key="i">{{ cell }}</td>
                                    <td><span class="br-percent">{{ row.percent }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>
            <p v-else class="br-empty">এখনো কোনো পাবলিক ফলাফল যোগ করা হয়নি।</p>
        </div>
    </div>
</template>
