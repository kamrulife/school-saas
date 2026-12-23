<script setup>
import { ref } from 'vue';

defineProps({
    src: { type: String, default: null },
    alt: { type: String, default: '' },
    size: { type: String, default: 'md' },
});

const failed = ref(false);
</script>

<template>
    <img
        v-if="src && !failed"
        :src="src"
        :alt="alt"
        :class="['avatar-img', size]"
        @error="failed = true"
    />
    <span v-else class="avatar-fallback" :class="size" role="img" :aria-label="alt || 'Student'">
        <svg viewBox="0 0 128 128" aria-hidden="true">
            <circle cx="64" cy="64" r="64" fill="#f2c94c" />
            <circle cx="64" cy="50" r="24" fill="#fff" />
            <path d="M20 118c6-28 24-42 44-42s38 14 44 42" fill="#fff" />
        </svg>
    </span>
</template>

<style scoped>
.avatar-img,
.avatar-fallback {
    display: inline-flex;
    flex-shrink: 0;
    overflow: hidden;
    background: #f2c94c;
}
.avatar-img.md,
.avatar-fallback.md {
    width: 44px;
    height: 44px;
    border-radius: 999px;
    box-shadow: 0 0 0 2px #fff, 0 0 0 3px #e2e8f0;
}
:global(html.dark) .avatar-img.md,
:global(html.dark) .avatar-fallback.md {
    box-shadow: 0 0 0 2px #121826, 0 0 0 3px rgb(255 255 255 / 0.16);
}
.avatar-img.lg,
.avatar-fallback.lg {
    width: 7rem;
    height: 7rem;
    border-radius: 1rem;
}
.avatar-img {
    object-fit: cover;
}
.avatar-fallback svg {
    width: 100%;
    height: 100%;
    display: block;
}
</style>
