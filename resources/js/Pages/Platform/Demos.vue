<script setup>
import { Head } from '@inertiajs/vue3';
import PlatformLayout from '../../Layouts/PlatformLayout.vue';

defineOptions({ layout: PlatformLayout });
defineProps({
    school: { type: Object, default: null },
    demos: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Frontend demos" />
    <div>
        <h1 class="text-2xl font-bold tracking-tight">ফ্রন্টএন্ড ডেমো</h1>
        <p class="mt-1 text-sm text-slate-500">
            স্থায়ী পাবলিক লিংক — যে কেউ খুলতে পারবে। লাইভ থিম সেভ হয় না।
            <span v-if="school"> ডেমো স্কুল: {{ school.name }} ({{ school.slug }})</span>
        </p>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <article v-for="demo in demos" :key="demo.theme" class="overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm">
            <img :src="demo.image" :alt="demo.name" class="aspect-[16/10] w-full object-cover object-top bg-slate-100">
            <div class="flex items-center justify-between gap-3 p-4">
                <div>
                    <h2 class="font-semibold">{{ demo.name }}</h2>
                    <p class="text-sm text-slate-500">{{ demo.text }}</p>
                    <p v-if="demo.href" class="mt-1 font-mono text-xs text-slate-400">{{ demo.href }}</p>
                </div>
                <a
                    v-if="demo.href"
                    :href="demo.href"
                    target="_blank"
                    rel="noopener"
                    class="shrink-0 rounded-xl bg-violet-700 px-3 py-2 text-sm font-semibold text-white hover:bg-violet-800"
                >প্রিভিউ</a>
            </div>
        </article>
    </div>
</template>
