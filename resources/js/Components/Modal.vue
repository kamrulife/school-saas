<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { X } from 'lucide-vue-next';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: '' },
    description: { type: String, default: '' },
    closeable: { type: Boolean, default: true },
    wide: { type: Boolean, default: false },
});

const emit = defineEmits(['close']);
const inAdmin = ref(false);

function close() {
    if (props.closeable) emit('close');
}

function onKeydown(event) {
    if (event.key === 'Escape') close();
}

// Lock background scroll while open. The dialog is teleported to <body>, so it
// must carry the admin shell class itself or buttons stay on the old style.
watch(
    () => props.show,
    (open) => {
        if (open) inAdmin.value = !!document.querySelector('.bd-admin');
        document.body.style.overflow = open ? 'hidden' : '';
        if (open) document.addEventListener('keydown', onKeydown);
        else document.removeEventListener('keydown', onKeydown);
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    document.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <Teleport to="body">
        <Transition name="sheet">
            <div v-if="show" class="fixed inset-0 z-[60] flex items-end justify-center md:items-center md:p-6" :class="inAdmin ? 'bd-admin' : ''" role="dialog" aria-modal="true" :aria-label="title">
                <div class="absolute inset-0" :class="inAdmin ? 'bg-[#04261e]/55 backdrop-blur-[2px]' : 'bg-slate-950/50 backdrop-blur-sm'" @click="close" />

                <div
                    class="sheet-panel pb-safe relative flex max-h-[92dvh] w-full flex-col overflow-hidden bg-white dark:bg-surface-dark"
                    :class="inAdmin
                        ? ['rounded-t-md border border-[#d7e3db] border-l-[3px] border-l-[#006A4E] shadow-sm md:rounded-md dark:border-white/10', wide ? 'md:max-w-2xl' : 'md:max-w-lg']
                        : ['rounded-t-3xl shadow-float md:rounded-3xl dark:ring-1 dark:ring-white/10', wide ? 'md:max-w-2xl' : 'md:max-w-lg']"
                >
                    <div v-if="!inAdmin" class="flex justify-center pt-2.5 md:hidden">
                        <span class="h-1.5 w-10 rounded-full bg-slate-300 dark:bg-white/20" />
                    </div>

                    <div
                        class="flex items-start justify-between gap-3"
                        :class="inAdmin
                            ? 'border-b border-[#e4eee8] bg-[#f4faf6] px-4 py-3 dark:border-white/10 dark:bg-white/5'
                            : 'px-5 pt-4 pb-3 md:px-6 md:pt-6'"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <span v-if="inAdmin" class="h-8 w-1 shrink-0 rounded-sm bg-[#006A4E]" />
                            <div class="min-w-0">
                                <h2 :class="inAdmin ? 'text-base font-bold text-[#06382c] dark:text-white' : 'text-lg font-semibold text-slate-900 dark:text-white'">{{ title }}</h2>
                                <p v-if="description" class="mt-0.5 text-slate-500 dark:text-slate-400" :class="inAdmin ? 'text-xs' : 'text-sm'">{{ description }}</p>
                            </div>
                        </div>
                        <button v-if="closeable" type="button" class="btn-icon shrink-0" :class="inAdmin ? 'size-8 text-[#06382c] dark:text-white' : '-mt-1 -mr-1 size-9'" aria-label="Close" @click="close">
                            <X :class="inAdmin ? 'size-4' : 'size-5'" />
                        </button>
                    </div>

                    <div class="overflow-y-auto px-4 py-4 md:px-5 md:pb-5">
                        <slot />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
