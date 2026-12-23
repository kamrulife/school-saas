<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import Theme4Videos from './Theme4Videos.vue';

const props = defineProps({ title: String, videos: Array });
const page = usePage();
const design = computed(() => page.props.web?.design);
const isT3 = computed(() => design.value === '3');
const isT4 = computed(() => design.value === '4');
const heading = computed(() => props.title || page.props.web?.settings?.web_page_title_videos || 'ভিডিও গ্যালারী');
</script>

<template>
    <Theme4Videos v-if="isT4" v-bind="props" />
    <template v-else>
    <Head :title="title" />

    <div v-if="isT3" class="content container">
        <div class="t3-gallery-panel">
            <h2>{{ heading }}</h2>
            <div v-if="videos.length" class="t3-gallery-grid t3-video-grid">
                <article v-for="(video, i) in videos" :key="i" class="t3-gallery-card">
                    <span class="t3-gallery-thumb t3-video-frame">
                        <iframe v-if="video.embed" :src="video.embed" :title="video.title" allowfullscreen></iframe>
                    </span>
                    <strong>
                        <a :href="video.url || video.embed" target="_blank" rel="noopener">{{ video.title }}</a>
                    </strong>
                </article>
            </div>
            <p v-else class="t3-empty">এখনো কোনো ভিডিও যোগ করা হয়নি।</p>
        </div>
    </div>
    <div v-else class="t2-video-gallery">
        <h2>{{ heading }}</h2>
        <hr>

        <div v-if="videos.length" class="row">
            <div v-for="(video, i) in videos" :key="i" class="four columns" style="text-align: center;">
                <div class="row">
                    <div style="padding: 5px;">
                        <iframe v-if="video.embed" frameborder="0" width="100%" :src="video.embed" :title="video.title" allowfullscreen></iframe>
                        <a v-else :href="video.url" target="_blank" rel="noopener">{{ video.title }}</a>
                    </div>
                </div>
            </div>
        </div>
        <p v-else class="t2-video-empty">এখনো কোনো ভিডিও যোগ করা হয়নি।</p>
    </div>
    </template>
</template>
