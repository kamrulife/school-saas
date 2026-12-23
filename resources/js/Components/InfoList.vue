<script setup>
defineProps({
    // [{ label, value, wide? }]
    items: { type: Array, required: true },
});
</script>

<template>
    <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
        <div v-for="item in items" :key="item.label" :class="item.wide ? 'sm:col-span-2' : ''">
            <dt class="text-xs font-medium tracking-wide text-slate-500 uppercase dark:text-slate-400">{{ item.label }}</dt>
            <dd class="mt-0.5 text-sm break-words text-slate-900 dark:text-slate-100">
                <template v-if="item.value !== null && item.value !== undefined && item.value !== ''">{{ item.value }}</template>
                <span v-else class="text-slate-400">-</span>
            </dd>
        </div>
    </dl>
</template>
