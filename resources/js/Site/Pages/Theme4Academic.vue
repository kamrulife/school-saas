<script setup>
/**
 * School2 Elite Design chrome for admit / certificate / public-result lookups.
 * Plain form-box + Submit — no Theme-1 apply panel.
 */
defineProps({
    title: { type: String, default: '' },
    error: { type: String, default: '' },
});
</script>

<template>
    <div class="container px-md-0 main-container t4-academic">
        <div class="box2 form-box t4-academic-box">
            <div v-if="title" class="video-p-title t4-academic-heading">
                {{ title }}
                <div class="icon-class">
                    <img src="/site/theme4/assets/images/icon-image.png" alt="">
                </div>
            </div>
            <slot />
            <p v-if="error" class="t4-academic-error">{{ error }}</p>
            <slot name="result" />
        </div>
    </div>
</template>
