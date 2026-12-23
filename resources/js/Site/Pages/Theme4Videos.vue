<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';

const props = defineProps({ title: String, videos: Array });
const page = usePage();
const heading = computed(() => props.title || page.props.web?.t4?.title_videos || 'Video Gallery');

function thumb(video) {
    const src = `${video?.embed || ''} ${video?.url || ''}`;
    const match = src.match(/(?:embed\/|v=|youtu\.be\/|shorts\/)([A-Za-z0-9_-]{11})/);
    return match ? `https://i.ytimg.com/vi/${match[1]}/mqdefault.jpg` : '';
}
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
            <div v-for="(video, i) in videos" :key="i" class="col-md-4 col-sm-6" style="margin-bottom: 20px;">
                <div class="video-wrpp">
                    <div class="video-item">
                        <img v-if="thumb(video)" :src="thumb(video)" :alt="video.title">
                        <a :href="video.url || video.embed" class="video-icon" target="_blank" rel="noopener">
                            <i class="la la-play"></i>
                        </a>
                    </div>
                    <div class="video-title">
                        <a :href="video.url || video.embed" target="_blank" rel="noopener">{{ video.title }}</a>
                    </div>
                </div>
            </div>
            <div v-if="!videos?.length" class="col-12">
                <p>এখনো কোনো ভিডিও যোগ করা হয়নি।</p>
            </div>
        </div>
    </div>
</template>
