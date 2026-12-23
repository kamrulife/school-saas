<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import SaasLayout from '../../Layouts/SaasLayout.vue';

defineOptions({ layout: SaasLayout });
const c = computed(() => usePage().props.saasContent || {});
</script>

<template>
    <Head :title="c.contact_title || 'যোগাযোগ'" />
    <div class="mx-auto max-w-xl px-4 py-16 text-center">
        <h1 class="text-3xl font-black text-indigo-950">{{ c.contact_title }}</h1>
        <p class="mt-4 text-slate-600">{{ c.contact_body }}</p>
        <p v-if="c.footer_email" class="mt-4">
            <a class="font-bold text-violet-700" :href="`mailto:${c.footer_email}`">{{ c.footer_email }}</a>
        </p>
        <p v-if="c.footer_phone" class="mt-1 text-slate-600">{{ c.footer_phone }}</p>
    </div>
</template>
