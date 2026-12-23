<script setup>
import { Moon, Sun } from 'lucide-vue-next';
import { useThemeStore } from '../Stores/theme';

const theme = useThemeStore();
</script>

<template>
    <button type="button" class="btn-icon relative overflow-hidden" :aria-label="theme.isDark ? 'Switch to light mode' : 'Switch to dark mode'" @click="theme.toggle()">
        <Sun class="size-5 transition-all duration-300" :class="theme.isDark ? 'scale-0 -rotate-90 opacity-0' : 'scale-100 rotate-0 opacity-100'" />
        <Moon class="absolute size-5 transition-all duration-300" :class="theme.isDark ? 'scale-100 rotate-0 opacity-100' : 'scale-0 rotate-90 opacity-0'" />
    </button>
</template>
