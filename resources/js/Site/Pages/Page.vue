<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import Theme4Page from './Theme4Page.vue';
import css from '../css/page.css?raw';

const props = defineProps({ title: String, page: Object });
const isT4 = computed(() => usePage().props.web?.design === '4');
</script>

<template>
    <Theme4Page v-if="isT4" v-bind="props" />
    <template v-else>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="page-detail">
            <h2 id="allheadCaption">{{ page.title }}</h2>
            <div class="page-body">
                <img v-if="page.image" class="page-photo" :src="page.image" :alt="page.title">
                <p v-if="page.date" class="page-date"><i class="fa fa-calendar"></i> {{ page.date }}</p>
                <div v-html="page.body"></div>
                <p v-if="page.file" class="page-file">
                    <a :href="page.file" class="btn btn-primary" target="_blank" rel="noopener"><i class="glyphicon glyphicon-download-alt"></i> ডাউনলোড</a>
                </p>
            </div>
        </div>
    </div>
    </template>
</template>
