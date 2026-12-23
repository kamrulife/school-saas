<script setup>
import { Head, Link } from '@inertiajs/vue3';
import SaasLayout from '../../Layouts/SaasLayout.vue';

defineOptions({ layout: SaasLayout });
defineProps({ order: Object, school_url: String, credentials: Object });
</script>

<template>
    <Head title="Thank you" />
    <div class="mx-auto max-w-xl px-4 py-16 text-center">
        <h1 class="text-3xl font-black text-indigo-950">ধন্যবাদ</h1>
        <p class="mt-3 text-slate-600">অর্ডার <span class="font-mono text-violet-700">{{ order.order_number }}</span> — স্ট্যাটাস: <strong>{{ order.status }}</strong></p>
        <p v-if="order.payment_method === 'manual' && !school_url" class="mt-4 text-slate-500">ম্যানুয়াল অর্ডার পেমেন্ট নিশ্চিত হলে চালু করা হবে।</p>
        <div v-if="school_url" class="mt-6 rounded-2xl border border-violet-200 bg-violet-50 p-5 text-left text-sm text-indigo-950">
            <p>School is ready: <a :href="school_url" class="font-semibold underline">{{ school_url }}</a></p>
            <p v-if="credentials?.username" class="mt-2">Login: <code>{{ credentials.username }}</code> / <code>{{ credentials.password }}</code></p>
            <p class="mt-2 text-slate-500">প্রথম লগইনের পর পাসওয়ার্ড বদলে নিন।</p>
        </div>
        <Link href="/pricing" class="mt-8 inline-block font-bold text-violet-700">প্রাইসিং</Link>
    </div>
</template>
