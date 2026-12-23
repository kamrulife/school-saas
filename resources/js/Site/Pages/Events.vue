<script setup>
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import css from '../css/events.css?raw';

defineProps({ title: String, events: Array, page: Number, lastPage: Number });

const pageUrl = (n) => (n > 1 ? `/event?page=${n}` : '/event');
const PLACEHOLDER = '/site/images/uploads/2025/06/5.jpeg';
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="events-panel">
            <h1 class="events-heading">{{ title || 'ইভেন্ট' }}</h1>
            <p class="events-sub">আমাদের সকল ইভেন্ট ও কার্যক্রম</p>

            <div v-if="events.length" class="events-grid">
                <article v-for="(event, i) in events" :key="i" class="event-card">
                    <SiteLink :href="event.url" class="event-card-media">
                        <img :src="event.image || PLACEHOLDER" :alt="event.title" loading="lazy">
                        <span class="event-card-date">
                            <strong>{{ event.day }}</strong>
                            <em>{{ event.month }}</em>
                            <small>{{ event.year }}</small>
                        </span>
                    </SiteLink>
                    <div class="event-card-body">
                        <h2 class="event-card-title">
                            <SiteLink :href="event.url">{{ event.title }}</SiteLink>
                        </h2>
                        <p class="event-card-excerpt">{{ event.excerpt }}</p>
                        <SiteLink :href="event.url" class="event-card-btn">
                            বিস্তারিত পড়ুন <i class="fa fa-angle-right" aria-hidden="true"></i>
                        </SiteLink>
                    </div>
                </article>
            </div>
            <p v-else class="events-empty">এখনো কোনো ইভেন্ট যোগ করা হয়নি।</p>

            <nav v-if="lastPage > 1" class="events-pager" aria-label="পেজিনেশন">
                <SiteLink v-if="page > 1" class="events-pager-btn" :href="pageUrl(page - 1)">‹ পূর্ববর্তী</SiteLink>
                <SiteLink
                    v-for="n in lastPage"
                    :key="n"
                    class="events-pager-num"
                    :class="{ active: n === page }"
                    :href="pageUrl(n)"
                >{{ n }}</SiteLink>
                <SiteLink v-if="page < lastPage" class="events-pager-btn" :href="pageUrl(page + 1)">পরবর্তী ›</SiteLink>
            </nav>
        </div>
    </div>
</template>
