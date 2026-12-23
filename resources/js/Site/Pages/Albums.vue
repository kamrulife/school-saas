<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import Theme4Albums from './Theme4Albums.vue';
import css from '../css/albums.css?raw';

const props = defineProps({ title: String, photos: Array, albums: { type: Array, default: () => [] } });
const page = usePage();
const design = computed(() => page.props.web?.design);
const isT3 = computed(() => design.value === '3');
const isT4 = computed(() => design.value === '4');
const heading = computed(() => props.title || page.props.web?.settings?.web_page_title_albums || 'ফটো গ্যালারী');
</script>

<template>
    <Theme4Albums v-if="isT4" v-bind="props" />
    <template v-else>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div v-if="isT3" class="content container">
        <div class="t3-gallery-panel">
            <h2>{{ heading }}</h2>
            <div v-if="albums.length" class="t3-gallery-grid">
                <SiteLink v-for="(album, i) in albums" :key="'a-' + i" class="t3-gallery-card" :href="album.url">
                    <span class="t3-gallery-thumb">
                        <img v-if="album.image" :src="album.image" :alt="album.title">
                    </span>
                    <strong>{{ album.title }}</strong>
                    <small v-if="album.count">{{ album.count }} টি ছবি</small>
                </SiteLink>
            </div>
            <div v-else-if="photos.length" class="t3-gallery-grid">
                <a v-for="(photo, i) in photos" :key="'p-' + i" class="t3-gallery-card" :href="photo.image" data-fancybox="photos" :data-caption="photo.title">
                    <span class="t3-gallery-thumb">
                        <img :src="photo.image" :alt="photo.title">
                    </span>
                    <strong>{{ photo.title }}</strong>
                </a>
            </div>
            <p v-else class="t3-empty">এখনো কোনো ছবি যোগ করা হয়নি।</p>
        </div>
    </div>
    <div v-else class="content container t2-photo-gallery">
        <h2>{{ heading }}</h2>
        <hr>

        <template v-if="photos.length">
            <div v-for="(photo, i) in photos" :key="i" class="gallery">
                <a :href="photo.image" target="_blank" rel="noopener">
                    <img :src="photo.image" :alt="photo.title">
                </a>
                <p class="desc"><strong>Photo Title :</strong> {{ photo.title }}</p>
                <p class="desc"><strong>Create Date :</strong> {{ photo.created }}</p>
                <p class="desc"><strong>Update Date :</strong> {{ photo.updated }}</p>
            </div>
        </template>
        <p v-else class="t2-photo-empty">এখনো কোনো ছবি যোগ করা হয়নি।</p>
    </div>
    </template>
</template>
