<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';

const props = defineProps({ title: String, photos: Array, albums: { type: Array, default: () => [] } });
const page = usePage();
const heading = computed(() => props.title || page.props.web?.t4?.title_photos || 'ফটো গ্যালারী');
const items = computed(() => {
    if (props.photos?.length) return props.photos;
    return (props.albums || []).map((a) => ({ title: a.title, image: a.image, url: a.url }));
});
</script>

<template>
    <Head :title="title" />
    <div class="archive-page">
        <div class="row">
            <div class="col-lg-12 col-md-12">
                <div class="video-p-title">
                    {{ heading }}
                    <div class="icon-class">
                        <img src="/site/theme4/assets/images/icon-image.png" alt="">
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div v-for="(photo, i) in items" :key="i" class="elitesDesign-3 elitesDesign-m2">
                <div class="photo-gallery-wrpp">
                    <div class="photo-image">
                        <a :href="photo.image || photo.url || '#'" :data-fancybox="photo.image ? 't4-photos' : null">
                            <img v-if="photo.image" :src="photo.image" :alt="photo.title">
                        </a>
                    </div>
                    <div class="photo-title">
                        <a :href="photo.image || photo.url || '#'" style="color:white">{{ photo.title }}</a>
                    </div>
                </div>
            </div>
            <div v-if="!items.length" class="col-12">
                <p>এখনো কোনো ছবি যোগ করা হয়নি।</p>
            </div>
        </div>
    </div>
</template>
