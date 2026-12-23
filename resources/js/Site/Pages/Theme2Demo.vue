<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    title: String,
    image: String,
    body: String,
    speech: Boolean,
    images: { type: Array, default: () => [] },
    photos: { type: Array, default: () => [] },
    gallery: Boolean,
});

const heading = computed(() => {
    const title = props.title || '';
    if (!props.speech || /[:：]\s*$/.test(title)) {
        return title;
    }

    return `${title} :`;
});
</script>

<template>
    <Head :title="title" />
    <div v-if="gallery || photos.length" class="t2-photo-gallery">
        <h2>ফটো গ্যালারী</h2>
        <hr>
        <p v-if="!photos.length">এখনও কোনো ছবি নেই।</p>
        <div v-for="photo in photos" :key="photo.image + photo.title" class="gallery">
            <a :href="photo.image" target="_blank" rel="noopener">
                <img :src="photo.image" :alt="photo.title">
            </a>
            <p class="desc"><strong>Photo Title :</strong> {{ photo.title }}</p>
            <p class="desc"><strong>Create Date :</strong> {{ photo.created }}</p>
            <p class="desc"><strong>Update Date :</strong> {{ photo.updated }}</p>
        </div>
    </div>
    <h4 v-else style="font-weight:bold;">{{ heading }}</h4>
    <hr v-if="!photos.length">
    <div v-if="!photos.length && images.length" class="row">
        <div v-for="src in images" :key="src" class="six columns" style="margin-bottom:12px;">
            <a :href="src" target="_blank" rel="noopener"><img :src="src" alt="" style="width:100%; height:200px; object-fit:cover;"></a>
        </div>
    </div>
    <div v-else-if="!photos.length" class="t2-article" :class="{ 't2-speech': speech }">
        <img v-if="image" :src="image" alt="">
        <div v-html="body"></div>
        <div style="clear:both;"></div>
    </div>
</template>
