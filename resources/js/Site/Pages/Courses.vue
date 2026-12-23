<script setup>
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import css from '../css/courses.css?raw';

defineProps({ title: String, courses: Array });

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
        <div class="courses-panel">
            <h1 class="courses-heading">{{ title || 'আমাদের কোর্স' }}</h1>
            <p class="courses-sub">দক্ষতা উন্নয়নের জন্য আমাদের স্বল্পমেয়াদী কোর্সসমূহ</p>

            <div v-if="courses.length" class="courses-grid">
                <article v-for="(course, i) in courses" :key="i" class="course-card">
                    <SiteLink :href="course.url" class="course-card-media">
                        <img :src="course.image || PLACEHOLDER" :alt="course.title" loading="lazy">
                    </SiteLink>
                    <div class="course-card-body">
                        <h2 class="course-card-title">
                            <SiteLink :href="course.url">{{ course.title }}</SiteLink>
                        </h2>
                        <div class="course-card-footer">
                            <span v-if="priceText(course.price)" class="course-card-price">{{ priceText(course.price) }}</span>
                            <span v-else class="course-card-price course-card-price--free">বিনামূল্যে জানুন</span>
                            <SiteLink :href="course.url" class="course-card-btn">বিস্তারিত <i class="fa fa-angle-right" aria-hidden="true"></i></SiteLink>
                        </div>
                    </div>
                </article>
            </div>
            <p v-else class="courses-empty">এখনো কোনো কোর্স যোগ করা হয়নি।</p>
        </div>
    </div>
</template>
