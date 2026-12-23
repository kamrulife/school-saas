<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

defineProps({
    align: { type: String, default: 'right' }, // right | left
    width: { type: String, default: 'w-72' },
});

const open = ref(false);
const root = ref(null);

const close = () => (open.value = false);
const toggle = () => (open.value = !open.value);

function onPointerDown(event) {
    if (root.value && !root.value.contains(event.target)) close();
}
function onKeydown(event) {
    if (event.key === 'Escape') close();
}

onMounted(() => {
    document.addEventListener('pointerdown', onPointerDown);
    document.addEventListener('keydown', onKeydown);
});
onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onPointerDown);
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div ref="root" class="relative">
        <slot name="trigger" :open="open" :toggle="toggle" />

        <Transition name="pop">
            <div
                v-if="open"
                class="card absolute z-50 mt-2 overflow-hidden p-1.5 shadow-float"
                :class="[width, align === 'right' ? 'right-0 origin-top-right' : 'left-0 origin-top-left']"
                @click="close"
            >
                <slot :close="close" />
            </div>
        </Transition>
    </div>
</template>
