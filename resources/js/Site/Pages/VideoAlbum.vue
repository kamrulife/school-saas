<script setup>
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import css from '../css/video-album.css?raw';

defineProps({ title: String, videos: Array });
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="gal-panel">
            <div class="gal-toolbar">
                <div>
                    <h1 class="gal-heading gal-heading--left">{{ title }}</h1>
                    <p class="gal-sub gal-sub--left">মোট {{ videos.length }} টি ভিডিও</p>
                </div>
                <SiteLink href="/video-gallery" class="gal-back"><i class="fa fa-arrow-left" aria-hidden="true"></i> সব অ্যালবাম</SiteLink>
            </div>

            <div v-if="videos.length" class="vid-grid">
                <article v-for="(video, i) in videos" :key="i" class="vid-card">
                    <div v-if="video.embed" class="vid-frame">
                        <iframe :src="video.embed" :title="video.title" allowfullscreen loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                    </div>
                    <a v-else class="vid-link" :href="video.url" target="_blank" rel="noopener noreferrer">
                        <i class="fa fa-external-link" aria-hidden="true"></i> ভিডিও খুলুন
                    </a>
                    <h2 v-if="video.title">{{ video.title }}</h2>
                </article>
            </div>
            <p v-else class="gal-empty">এই অ্যালবামে এখনো কোনো ভিডিও নেই।</p>
        </div>
    </div>
</template>
