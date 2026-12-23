<script setup>
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';

defineProps({
    title: String,
    school: { type: Object, required: true },
    exam: { type: Object, required: true },
    student: { type: Object, required: true },
    routines: { type: Array, default: () => [] },
});

const css = `
.as-wrap{max-width:520px;margin:16px auto 28px;padding:0 12px}
.as-card{background:#fff;border:1px solid #d7dee7;border-radius:8px;box-shadow:0 2px 10px rgba(0,0,0,.06);overflow:hidden}
.as-head{display:flex;align-items:center;gap:12px;padding:14px 16px;background:#0a327f;color:#fff}
.as-head img{width:48px;height:48px;border-radius:50%;object-fit:cover;background:#fff}
.as-head h1{margin:0;font-size:18px;font-weight:700;font-family:'Siyam Rupali',Arial,sans-serif;line-height:1.25}
.as-head p{margin:2px 0 0;font-size:12px;opacity:.9}
.as-body{padding:14px 16px 18px}
.as-title{margin:0 0 10px;font-size:15px;font-weight:700;color:#0a327f}
.as-grid{display:grid;grid-template-columns:92px 1fr;gap:6px 10px;font-size:13px;margin:0 0 14px}
.as-grid dt{color:#64748b;font-weight:600}
.as-grid dd{margin:0;font-weight:700;color:#16325c}
.as-table{width:100%;border-collapse:collapse;font-size:12px}
.as-table th,.as-table td{border:1px solid #cfdcea;padding:6px 8px;text-align:left}
.as-table th{background:#eef5fb;color:#0a327f}
.as-empty{margin:0;color:#64748b;font-size:13px}
.as-photo{width:72px;height:84px;object-fit:cover;border:1px solid #cfdcea;border-radius:4px;float:right;margin:0 0 10px 10px;background:#f8fafc}
`;
</script>

<template>
    <Head :title="title || 'প্রবেশ পত্র'" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="as-wrap">
            <article class="as-card">
                <header class="as-head">
                    <img v-if="school.logo" :src="school.logo" alt="">
                    <div>
                        <h1>{{ school.name }}</h1>
                        <p>{{ exam.name }}<template v-if="exam.session"> · {{ exam.session }}</template></p>
                    </div>
                </header>
                <div class="as-body">
                    <img v-if="student.photo_url" :src="student.photo_url" alt="" class="as-photo">
                    <h2 class="as-title">শিক্ষার্থীর তথ্য</h2>
                    <dl class="as-grid">
                        <dt>নাম</dt><dd>{{ student.name }}</dd>
                        <dt>আইডি</dt><dd>{{ student.uid }}</dd>
                        <dt>পিতা</dt><dd>{{ student.father || '—' }}</dd>
                        <dt>মাতা</dt><dd>{{ student.mother || '—' }}</dd>
                        <dt>শ্রেণি</dt><dd>{{ student.class_name || '—' }}{{ student.section_name ? ` · ${student.section_name}` : '' }}</dd>
                        <dt>বিভাগ</dt><dd>{{ student.group || '—' }}</dd>
                        <dt>রোল</dt><dd>{{ student.roll_no || '—' }}</dd>
                        <dt>শিক্ষাবর্ষ</dt><dd>{{ student.session || '—' }}</dd>
                    </dl>

                    <h2 class="as-title">পরীক্ষার তথ্য</h2>
                    <dl class="as-grid">
                        <dt>পরীক্ষা</dt><dd>{{ exam.name }}</dd>
                        <dt>সেশন</dt><dd>{{ exam.session || '—' }}</dd>
                        <dt>শুরু</dt><dd>{{ exam.starts_on || '—' }}</dd>
                        <dt>শেষ</dt><dd>{{ exam.ends_on || '—' }}</dd>
                    </dl>

                    <h2 class="as-title">পরীক্ষার রুটিন</h2>
                    <table v-if="routines.length" class="as-table">
                        <thead>
                            <tr>
                                <th>বিষয়</th>
                                <th>তারিখ</th>
                                <th>সময়</th>
                                <th>রুম</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(r, i) in routines" :key="i">
                                <td>{{ r.subject || '—' }}</td>
                                <td>{{ r.date || '—' }}</td>
                                <td>{{ r.time || '—' }}</td>
                                <td>{{ r.room || '—' }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="as-empty">এই পরীক্ষার রুটিন এখনো যোগ করা হয়নি।</p>
                </div>
            </article>
        </div>
    </div>
</template>
