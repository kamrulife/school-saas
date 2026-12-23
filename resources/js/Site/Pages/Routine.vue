<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/routine.css?raw';

const props = defineProps({
    title: String,
    files: Array,
    classes: Array,
    classId: Number,
    periods: Array,
});

const pick = (id) => router.get('/routine', { class: id }, { preserveScroll: true, preserveState: true });

const className = computed(() => props.classes.find((c) => c.id === props.classId)?.name || '');

const byDay = computed(() => {
    const order = [];
    const map = new Map();
    for (const p of props.periods) {
        if (!map.has(p.day)) {
            map.set(p.day, []);
            order.push(p.day);
        }
        map.get(p.day).push(p);
    }
    return order.map((day) => ({ day, rows: map.get(day) }));
});
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="routine-panel">
            <h1 class="routine-heading">{{ title || 'রুটিন' }}</h1>
            <p class="routine-sub">ক্লাস রুটিন ও ডাউনলোডযোগ্য রুটিন ফাইল</p>

            <section v-if="files.length" class="routine-files">
                <h2 class="routine-section-title"><i class="fa fa-download" aria-hidden="true"></i> রুটিন ফাইল</h2>
                <div class="routine-table-wrap">
                    <table class="routine-table">
                        <thead>
                            <tr>
                                <th class="col-sl">SL.</th>
                                <th class="col-date">Date</th>
                                <th>Routine Title</th>
                                <th class="col-act">View</th>
                                <th class="col-act">Download</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(file, i) in files" :key="i">
                                <td>{{ i + 1 }}</td>
                                <td>{{ file.date }}</td>
                                <td class="col-title">{{ file.title }}</td>
                                <td>
                                    <a class="routine-btn routine-btn--view" :href="file.url" target="_blank" rel="noopener">
                                        <i class="fa fa-eye" aria-hidden="true"></i> View
                                    </a>
                                </td>
                                <td>
                                    <a class="routine-btn routine-btn--dl" :href="file.url" download>
                                        <i class="fa fa-download" aria-hidden="true"></i> Download
                                    </a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section v-if="classes.length" class="routine-class">
                <h2 class="routine-section-title"><i class="fa fa-calendar" aria-hidden="true"></i> ক্লাস রুটিন</h2>

                <div class="routine-class-bar">
                    <label for="routine_class">শ্রেণী নির্বাচন করুন</label>
                    <select id="routine_class" :value="classId || ''" @change="pick($event.target.value)">
                        <option v-for="c in classes" :key="c.id" :value="c.id">{{ c.name }}</option>
                    </select>
                    <span v-if="className" class="routine-class-chip">{{ className }}</span>
                </div>

                <div v-if="byDay.length" class="routine-days">
                    <div v-for="block in byDay" :key="block.day" class="routine-day">
                        <h3 class="routine-day-title">{{ block.day }}</h3>
                        <div class="routine-table-wrap">
                            <table class="routine-table routine-table--periods">
                                <thead>
                                    <tr>
                                        <th>সময়</th>
                                        <th>বিষয়</th>
                                        <th>সেকশন</th>
                                        <th>শিক্ষক</th>
                                        <th>রুম</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(p, i) in block.rows" :key="i">
                                        <td class="col-time">{{ p.time }}</td>
                                        <td><span class="routine-subject">{{ p.subject || '—' }}</span></td>
                                        <td>{{ p.section || '—' }}</td>
                                        <td>{{ p.teacher || '—' }}</td>
                                        <td>{{ p.room || '—' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <p v-else class="routine-empty">এই শ্রেণীর রুটিন এখনো দেওয়া হয়নি।</p>
            </section>
        </div>
    </div>
</template>
