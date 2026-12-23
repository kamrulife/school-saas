<script setup>
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import css from '../css/event.css?raw';

defineProps({ title: String, event: Object, related: Array });

const PLACEHOLDER = '/site/images/uploads/2025/06/5.jpeg';
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="event-detail">
            <div class="event-detail-main">
                <div class="event-hero">
                    <img :src="event.image || PLACEHOLDER" :alt="event.title">
                    <div class="event-hero-date">
                        <strong>{{ event.day }}</strong>
                        <span>{{ event.month }} {{ event.year }}</span>
                    </div>
                </div>

                <div class="event-detail-body">
                    <p class="event-detail-meta">
                        <i class="fa fa-calendar" aria-hidden="true"></i> {{ event.date }}
                        <SiteLink href="/event" class="event-back"><i class="fa fa-th-list" aria-hidden="true"></i> সব ইভেন্ট</SiteLink>
                    </p>
                    <h1 class="event-detail-title">{{ event.title }}</h1>
                    <div class="event-detail-content" v-html="event.body"></div>
                </div>
            </div>

            <aside v-if="related.length" class="event-related">
                <h2 class="event-related-title">অন্যান্য ইভেন্ট</h2>
                <SiteLink v-for="(item, i) in related" :key="i" :href="item.url" class="event-related-item">
                    <img :src="item.image || PLACEHOLDER" :alt="item.title" loading="lazy">
                    <span class="event-related-info">
                        <span class="event-related-date">{{ item.day }} {{ item.month }} {{ item.year }}</span>
                        <strong>{{ item.title }}</strong>
                        <em>{{ item.excerpt }}</em>
                    </span>
                </SiteLink>
            </aside>
        </div>
    </div>
</template>
