<script setup>
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/scholar.css?raw';

defineProps({ title: String, heading: String, people: Array });

const AVATAR = '/uploads/students/stu-b1.jpg';
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="scholars-panel">
            <h1 class="scholars-heading">{{ heading }}</h1>
            <p class="scholars-sub">প্রতিষ্ঠানের কৃতি ও কৃতিত্বপূর্ণ ছাত্র-ছাত্রীদের তালিকা</p>

            <div v-if="people.length" class="scholars-grid">
                <article v-for="(p, i) in people" :key="i" class="scholar-card">
                    <a class="scholar-photo" :href="p.photo || AVATAR" data-fancybox="scholars" :title="p.name">
                        <img :src="p.photo || AVATAR" :alt="p.name" loading="lazy">
                    </a>
                    <div class="scholar-body">
                        <h2>{{ p.name }}</h2>
                        <ul class="scholar-meta">
                            <li v-if="p.designation"><span>রেজাল্ট</span><strong>{{ p.designation }}</strong></li>
                            <li v-if="p.category"><span>পরীক্ষা</span><strong>{{ p.category }}</strong></li>
                            <li v-if="p.period"><span>সাল</span><strong>{{ p.period }}</strong></li>
                        </ul>
                        <p v-if="p.note" class="scholar-note">{{ p.note }}</p>
                    </div>
                </article>
            </div>
            <p v-else class="scholars-empty">এখনো কোনো কৃতি ছাত্র-ছাত্রী যোগ করা হয়নি।</p>
        </div>
    </div>
</template>
