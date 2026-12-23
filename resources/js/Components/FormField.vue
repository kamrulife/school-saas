<script setup>
defineProps({
    label: { type: String, default: '' },
    for: { type: String, default: null },
    error: { type: String, default: null },
    hint: { type: String, default: null },
});
</script>

<template>
    <div>
        <label v-if="label" :for="$props.for" class="label">{{ label }}</label>
        <slot />
        <p v-if="hint && !error" class="mt-1.5 text-xs text-slate-500 dark:text-slate-400">{{ hint }}</p>
        <Transition name="fade">
            <p v-if="error" class="field-error" role="alert">{{ error }}</p>
        </Transition>
    </div>
</template>
