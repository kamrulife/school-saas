<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { storeToRefs } from 'pinia';
import { useLocaleStore } from '../Stores/locale';
import { useThemeStore } from '../Stores/theme';
import { adminLogoUrl } from '../Utils/site';

const props = defineProps({
    size: { type: Number, default: 36 },
    // false = icon only (collapsed sidebar, mobile header)
    showText: { type: Boolean, default: true },
    // Stretch a custom logo to fill its container (sidebar header)
    fill: { type: Boolean, default: false },
    light: { type: Boolean, default: false },
    // dark = always the uploaded dark logo (student sidebar sits on white)
    variant: { type: String, default: '' },
});

const page = usePage();
const { isDark } = storeToRefs(useThemeStore());
const { lang } = storeToRefs(useLocaleStore());
const site = computed(() => page.props.site ?? {});
const name = computed(() => site.value.site_name ?? page.props.appName);

const logo = computed(() => {
    if (props.variant === 'dark') {
        return site.value.dark_logo_url || site.value.header_logo_url || site.value.light_logo_url || null;
    }
    return adminLogoUrl(site.value, { isDark: isDark.value, lang: lang.value });
});

const compactImage = computed(() => (props.variant === 'dark' ? logo.value : site.value.favicon_url || logo.value));
</script>

<template>
    <div class="flex items-center gap-3" :class="fill && logo ? 'size-full' : ''">
        <!-- Custom logo uploaded in General Settings -->
        <template v-if="logo">
            <img v-if="showText && fill" :key="logo" :src="logo" :alt="name" class="size-full object-contain object-left" decoding="async" />
            <img
                v-else-if="showText"
                :key="logo"
                :src="logo"
                :alt="name"
                class="w-auto max-w-44 object-contain"
                :style="{ height: size + 'px' }"
                decoding="async"
            />
            <img v-else :key="compactImage" :src="compactImage" :alt="name" class="shrink-0 rounded-lg object-contain" :style="{ width: size + 'px', height: size + 'px' }" decoding="async" />
        </template>

        <!-- Default mark + site name -->
        <template v-else>
            <span
                class="relative inline-flex shrink-0 items-center justify-center"
                :class="light ? 'rounded bg-white/20' : 'rounded-xl bg-linear-to-br from-brand-500 to-violet-600 shadow-lg shadow-brand-500/30'"
                :style="{ width: size + 'px', height: size + 'px' }"
            >
                <svg viewBox="0 0 24 24" fill="none" class="text-white" :style="{ width: size * 0.55 + 'px', height: size * 0.55 + 'px' }">
                    <path d="M6 18V6l12 12V6" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
            <span v-if="showText" class="max-w-40 truncate text-base font-bold tracking-tight" :class="light ? 'text-white' : 'text-slate-900 dark:text-white'">{{ name }}</span>
        </template>
    </div>
</template>
