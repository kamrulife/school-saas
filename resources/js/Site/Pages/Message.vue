<script setup>
import { Head } from '@inertiajs/vue3';
import PageStyle from '../Components/PageStyle.vue';
import css from '../css/message.css?raw';

defineProps({ title: String, message: Object });
</script>

<template>
    <Head :title="title" />
    <PageStyle :css="css" />

    <div class="content container">
        <div class="message-detail">
            <h2 id="allheadCaption">{{ message.heading }}</h2>
            <div class="message-body">
                <img v-if="message.photo" class="message-photo" :src="message.photo" :alt="message.name || message.heading">
                <div v-html="message.body"></div>
            </div>
        </div>
    </div>
</template>
