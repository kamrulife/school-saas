<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import SaasLayout from '../../Layouts/SaasLayout.vue';

defineOptions({ layout: SaasLayout });
defineProps({ packages: Array });
const c = computed(() => usePage().props.saasContent || {});
</script>

<template>
    <Head title="Pricing" />
    <div class="mx-auto max-w-6xl px-4 py-16">
        <h1 class="text-center text-3xl font-black text-indigo-950">{{ c.pricing_page_title }}</h1>
        <p class="mx-auto mt-3 max-w-2xl text-center text-slate-500">{{ c.pricing_page_text }}</p>
        <div class="mt-12 grid gap-6 md:grid-cols-3">
            <div v-for="p in packages" :key="p.id" class="flex flex-col rounded-2xl border border-violet-100 bg-white p-6 shadow-sm">
                <h2 class="text-xl font-bold text-indigo-950">{{ p.name }}</h2>
                <p class="mt-2 flex-1 text-sm text-slate-500">{{ p.description }}</p>
                <div class="mt-6 text-3xl font-black text-violet-700">৳{{ Number(p.price).toLocaleString() }}</div>
                <div class="text-sm text-slate-400">/ {{ p.billing_period }}</div>
                <ul class="mt-4 space-y-1 text-sm text-slate-600">
                    <li>Students: {{ p.max_students ?? 'Unlimited' }}</li>
                    <li>Branches: {{ p.max_branches ?? 'Unlimited' }}</li>
                    <li v-for="f in (p.features || [])" :key="f">{{ f }}</li>
                </ul>
                <Link :href="`/checkout?package=${p.slug}`" class="mt-6 rounded-xl bg-violet-600 py-3 text-center font-bold text-white hover:bg-violet-500">{{ c.buy_label || 'কিনুন' }}</Link>
            </div>
        </div>
    </div>
</template>
