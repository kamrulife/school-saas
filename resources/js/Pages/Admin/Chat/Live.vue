<script setup>
import { Head } from '@inertiajs/vue3';
import LiveChat from '../../../Components/LiveChat.vue';

defineProps({
    bootstrap: { type: Object, required: true },
});
</script>

<template>
    <Head title="Live chat" />
    <LiveChat base="/live-chat" :bootstrap="bootstrap" />
</template>
