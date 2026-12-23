<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, FileText } from 'lucide-vue-next';
import PortalShell from '../../Components/PortalShell.vue';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    notice: { type: Object, required: true },
});

const backHref = computed(() => `/portal/notices${props.selected ? `?student_id=${props.selected}` : ''}`);
</script>

<template>
    <Head :title="notice.title" />
    <PortalShell :children="children" :selected="selected" :student="student" :application="application" :require-student="false">
        <div class="mb-4">
            <Link :href="backHref" class="inline-flex items-center gap-1.5 text-sm font-semibold text-sky-700 hover:underline dark:text-sky-300">
                <ArrowLeft class="size-4" /> নোটিশ তালিকায় ফিরে যান
            </Link>
        </div>

        <article class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
            <header class="border-b border-slate-100 bg-[#083d69] px-5 py-5 text-white dark:border-white/5">
                <div class="mb-2 flex flex-wrap items-center gap-2">
                    <span class="rounded-full bg-white/15 px-3 py-0.5 text-xs font-semibold">{{ notice.category }}</span>
                    <span class="text-xs text-white/75">{{ notice.display_date }}</span>
                </div>
                <h1 class="text-xl font-bold sm:text-2xl">{{ notice.title }}</h1>
            </header>
            <div class="px-5 py-5 text-sm leading-relaxed whitespace-pre-wrap text-slate-700 dark:text-slate-200">{{ notice.body }}</div>
            <div v-if="notice.file_url" class="border-t border-slate-100 px-5 py-4 dark:border-white/5">
                <a :href="notice.file_url" target="_blank" rel="noopener" class="btn btn-primary">
                    <FileText class="size-4" /> PDF দেখুন / ডাউনলোড
                </a>
            </div>
        </article>
    </PortalShell>
</template>
