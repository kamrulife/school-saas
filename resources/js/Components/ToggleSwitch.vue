<script setup>
defineProps({
    modelValue: { type: Boolean, default: false },
    disabled: { type: Boolean, default: false },
    label: { type: String, default: '' },
});
defineEmits(['update:modelValue']);
</script>

<template>
    <button
        type="button"
        role="switch"
        :aria-checked="modelValue"
        :aria-label="label"
        :disabled="disabled"
        class="toggle"
        :class="{ on: modelValue }"
        @click="$emit('update:modelValue', !modelValue)"
    >
        <span class="knob" />
    </button>
</template>

<style scoped>
.toggle {
    position: relative;
    display: inline-flex;
    flex-shrink: 0;
    width: 46px;
    height: 26px;
    border-radius: 999px;
    background: #cbd5e1;
    transition: background 0.2s;
}
:global(html.dark) .toggle {
    background: rgb(255 255 255 / 0.18);
}
.toggle.on,
:global(html.dark) .toggle.on {
    background: #16a34a;
}
.toggle:disabled {
    opacity: 0.6;
    cursor: wait;
}
.knob {
    position: absolute;
    top: 3px;
    left: 3px;
    width: 20px;
    height: 20px;
    border-radius: 999px;
    background: #fff;
    box-shadow: 0 1px 3px rgb(0 0 0 / 0.25);
    transition: transform 0.2s;
}
.toggle.on .knob {
    transform: translateX(20px);
}
</style>
