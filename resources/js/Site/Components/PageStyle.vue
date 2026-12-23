<script setup>
// Page-only CSS from the original design, active while the page is shown.
defineProps({ css: { type: String, required: true } });
</script>

<template>
    <component :is="'style'">{{ css }}</component>
</template>
