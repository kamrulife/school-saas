<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import css from '../css/course.css?raw';

defineProps({ title: String, course: Object });

const page = usePage();
const s = computed(() => page.props.web.settings);
const PLACEHOLDER = '/site/images/uploads/2025/06/2.jpg';

const priceText = (price) => {
    if (!price) return null;
    return String(price).includes('৳') ? price : `৳ ${price}`;
};
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="course-detail">
            <div class="course-hero">
                <img :src="course.image || PLACEHOLDER" :alt="course.title">
                <div v-if="priceText(course.price)" class="course-hero-price">{{ priceText(course.price) }}</div>
            </div>

            <div class="course-detail-body">
                <p class="course-detail-meta">
                    <SiteLink href="/courses"><i class="fa fa-th-list" aria-hidden="true"></i> সব কোর্স</SiteLink>
                </p>
                <h1 class="course-detail-title">{{ course.title }}</h1>
                <div class="course-detail-content" v-html="course.body"></div>

                <div class="course-enroll">
                    <h2>{{ s.web_course_enroll_title || 'কোর্সে ভর্তি হতে চান?' }}</h2>
                    <p>{{ s.web_course_enroll_text || 'আগ্রহী হলে নিচের বাটনে ক্লিক করে যোগাযোগ করুন।' }}</p>
                    <SiteLink :href="s.web_course_enroll_url || '/contact'" class="course-enroll-btn">
                        {{ s.web_course_enroll_button || 'এনরোল করুন' }}
                    </SiteLink>
                </div>
            </div>
        </div>
    </div>
</template>
