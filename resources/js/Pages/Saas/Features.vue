<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import SaasLayout from '../../Layouts/SaasLayout.vue';

defineOptions({ layout: SaasLayout });
const c = computed(() => usePage().props.saasContent || {});
</script>

<template>
    <Head :title="c.features_page_title || 'ফিচার'" />
    <div class="mx-auto max-w-4xl px-4 py-16">
        <h1 class="text-3xl font-black text-indigo-950">{{ c.features_page_title }}</h1>
        <div class="mt-10 space-y-6">
            <div v-for="(item, i) in (c.feature_page_items || [])" :key="i" class="rounded-2xl border border-violet-100 bg-white p-5 shadow-sm">
                <h2 class="text-lg font-bold text-violet-700">{{ item.title }}</h2>
                <p class="mt-2 text-slate-600">{{ item.text }}</p>
            </div>
        </div>
    </div>
</template>
