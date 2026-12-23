<script setup>
import { router } from '@inertiajs/vue3';

const props = defineProps({
    children: { type: Array, default: () => [] },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
    requireStudent: { type: Boolean, default: true },
});

function pick(id) {
    const url = new URL(window.location.href);
    url.searchParams.set('student_id', id);
    router.get(url.pathname + url.search, {}, { preserveState: true, replace: true });
}
</script>

<template>
    <div>
        <div v-if="children.length > 1" class="-mx-1 mb-3 flex gap-2 overflow-x-auto px-1 pb-1 [-ms-overflow-style:none] [scrollbar-width:none] sm:mb-4 [&::-webkit-scrollbar]:hidden">
            <button
                v-for="c in children"
                :key="c.id"
                type="button"
                class="min-h-9 shrink-0 rounded-full px-3.5 py-2 text-sm font-semibold transition active:scale-[0.98]"
                :class="c.id === selected ? 'bg-sky-600 text-white shadow-sm' : 'bg-white text-slate-700 ring-1 ring-slate-200 dark:bg-slate-900 dark:text-slate-200 dark:ring-white/10'"
                @click="pick(c.id)"
            >
                {{ c.name }}
            </button>
        </div>

        <div v-if="title" class="mb-4">
            <h1 class="text-xl font-bold text-slate-900 dark:text-white sm:text-2xl">{{ title }}</h1>
            <p v-if="subtitle" class="mt-0.5 text-sm text-slate-500">{{ subtitle }}</p>
        </div>

        <div v-if="requireStudent && !student && !application" class="rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
            <p class="font-semibold text-slate-900 dark:text-white">কোনো শিক্ষার্থী সংযুক্ত নেই</p>
            <p class="mt-1 text-sm text-slate-500">অফিসে যোগাযোগ করে এই লগইনের সাথে শিক্ষার্থী সংযুক্ত করুন।</p>
        </div>

        <slot v-else-if="!requireStudent || student || application" />
    </div>
</template>
