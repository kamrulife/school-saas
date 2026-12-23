<script setup>
import { onMounted, onUnmounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';
import { AlertTriangle, CheckCircle2, Info, X, XCircle } from 'lucide-vue-next';
import { useToastStore } from '../Stores/toast';

const toast = useToastStore();
const page = usePage();

const styles = {
    success: { icon: CheckCircle2, ring: 'text-emerald-500' },
    error: { icon: XCircle, ring: 'text-red-500' },
    warning: { icon: AlertTriangle, ring: 'text-amber-500' },
    info: { icon: Info, ring: 'text-brand-500' },
};

// Server flash messages → toasts (only for real visits, not history back/forward).
function showFlash(flash) {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
}

let off;
onMounted(() => {
    showFlash(page.props.flash);
    off = router.on('success', (event) => showFlash(event.detail.page.props.flash));
});
onUnmounted(() => off?.());
</script>

<template>
    <Teleport to="body">
        <div class="pointer-events-none fixed inset-x-0 top-0 z-[100] flex flex-col items-center gap-2 px-4 pt-[max(0.75rem,env(safe-area-inset-top))] sm:items-end sm:px-6 sm:pt-5">
            <TransitionGroup name="toast">
                <div
                    v-for="item in toast.toasts"
                    :key="item.id"
                    role="alert"
                    class="glass pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-2xl p-3.5 shadow-float"
                >
                    <component :is="styles[item.type].icon" class="mt-0.5 size-5 shrink-0" :class="styles[item.type].ring" />
                    <div class="min-w-0 flex-1 text-sm">
                        <p v-if="item.title" class="font-semibold text-slate-900 dark:text-white">{{ item.title }}</p>
                        <p class="text-slate-700 dark:text-slate-200">{{ item.message }}</p>
                    </div>
                    <button type="button" class="-m-1 rounded-lg p-1 text-slate-400 hover:text-slate-700 dark:hover:text-white" aria-label="Dismiss" @click="toast.dismiss(item.id)">
                        <X class="size-4" />
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>
