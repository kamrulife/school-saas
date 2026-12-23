<script setup>
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import SiteLink from '../Components/SiteLink.vue';
import css from '../css/album.css?raw';

defineProps({ title: String, album: Object });
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="gal-panel">
            <div class="gal-toolbar">
                <div>
                    <h1 class="gal-heading gal-heading--left">{{ album.title }}</h1>
                    <p class="gal-sub gal-sub--left">মোট {{ album.count }} টি ছবি</p>
                </div>
                <SiteLink href="/photo-gallery" class="gal-back"><i class="fa fa-arrow-left" aria-hidden="true"></i> সব অ্যালবাম</SiteLink>
            </div>

            <div v-if="album.photos.length" class="gal-photos">
                <a
                    v-for="(photo, i) in album.photos"
                    :key="i"
                    class="gal-photo"
                    :data-fancybox="`gallery-${album.id}`"
                    :href="photo.image"
                    :data-caption="photo.caption || album.title"
                >
                    <img :src="photo.image" :alt="photo.caption || album.title" loading="lazy">
                    <span class="gal-num">{{ photo.number }}</span>
                    <span class="gal-zoom"><i class="fa fa-search-plus" aria-hidden="true"></i></span>
                </a>
            </div>
            <p v-else class="gal-empty">এই অ্যালবামে এখনো কোনো ছবি নেই।</p>
        </div>
    </div>
</template>
