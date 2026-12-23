<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({ title: String, page: Object });
</script>

<template>
    <Head :title="title" />
    <div class="create-page">
        <div class="row">
            <div class="col-lg-12 col-md-12">
                <div class="page-title">
                    {{ page?.title || title }}
                    <div class="icon-image">
                        <img src="/site/theme4/assets/images/icon-image.png" alt="">
                    </div>
                </div>
                <div class="page-content">
                    <img v-if="page?.image" :src="page.image" :alt="page.title" style="float:left;width:40%;margin:0 20px 12px 0;max-width:100%;height:auto;">
                    <p v-if="page?.date" style="margin-bottom: 12px;"><i class="la la-calendar"></i> {{ page.date }}</p>
                    <div v-html="page?.body"></div>
                    <p v-if="page?.file" style="clear:both;margin-top:16px;">
                        <a :href="page.file" class="btn btn-black" target="_blank" rel="noopener">ডাউনলোড</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</template>
