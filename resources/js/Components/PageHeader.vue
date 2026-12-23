<script setup>
import { useAdminLang } from '../Utils/adminLang';

defineProps({
    title: { type: String, required: true },
    subtitle: { type: String, default: '' },
});

const { t } = useAdminLang();
</script>

<template>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-md border border-[#d7e3db] bg-white px-4 py-3 shadow-sm dark:border-white/10 dark:bg-surface-dark">
        <div class="flex min-w-0 items-center gap-3">
            <span class="h-8 w-1 shrink-0 rounded-sm bg-[#006A4E]" />
            <div class="min-w-0">
                <h1 class="text-base font-bold text-[#06382c] lg:text-lg dark:text-white">{{ t(title) }}</h1>
                <p v-if="subtitle" class="text-xs text-slate-500 dark:text-slate-400">{{ t(subtitle) }}</p>
            </div>
        </div>
        <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2"><slot name="actions" /></div>
    </div>
</template>
