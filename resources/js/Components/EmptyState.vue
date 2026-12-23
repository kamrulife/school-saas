<script setup>
defineProps({
    icon: { type: [Object, Function], default: null },
    title: { type: String, required: true },
    description: { type: String, default: '' },
});
</script>

<template>
    <div class="flex flex-col items-center px-6 py-12 text-center">
        <span v-if="icon" class="mb-4 inline-flex size-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-400 dark:bg-white/5">
            <component :is="icon" class="size-7" />
        </span>
        <p class="font-semibold text-slate-900 dark:text-white">{{ title }}</p>
        <p v-if="description" class="mt-1 max-w-xs text-sm text-slate-500 dark:text-slate-400">{{ description }}</p>
        <div v-if="$slots.default" class="mt-5"><slot /></div>
    </div>
</template>
