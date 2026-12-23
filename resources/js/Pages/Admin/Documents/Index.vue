<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { ImageUp } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';

defineProps({
    templates: { type: Array, required: true },
    kinds: { type: Object, required: true },
});

function uploadBackground(id, event) {
    const file = event.target.files?.[0];
    event.target.value = '';
    if (!file) return;
    router.post(`/documents/${id}/background`, { background: file }, { forceFormData: true, preserveScroll: true });
}
</script>

<template>
    <Head title="Document templates" />
    <PageHeader title="Document templates" subtitle="Admit card, certificate, ID and testimonial — HTML tags, background, logo, signature, A4 or custom mm.">
        <template #actions>
            <Link href="/documents/generate" class="btn btn-secondary">Generate</Link>
            <Link href="/documents/create" class="btn btn-primary">New template</Link>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-2">
        <Link v-for="(label, kind) in kinds" :key="kind" :href="`/documents/create?kind=${kind}`" class="btn btn-secondary">+ {{ label }}</Link>
    </div>

    <div class="card overflow-hidden">
        <ul class="divide-y divide-slate-100 dark:divide-white/5">
            <li v-for="t in templates" :key="t.id" class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
                <div>
                    <p class="font-semibold text-slate-900 dark:text-white">{{ t.name }}</p>
                    <p class="text-sm text-slate-500">{{ t.kind_label }} · {{ t.title }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span v-if="t.is_default" class="rounded-full bg-emerald-500/10 px-2 py-0.5 text-xs font-semibold text-emerald-700">Default</span>
                    <span v-if="t.has_background" class="rounded-full bg-amber-500/10 px-2 py-0.5 text-xs font-semibold text-amber-800">Background</span>
                    <label class="btn btn-secondary cursor-pointer">
                        <ImageUp class="size-4" /> {{ t.has_background ? 'Change bg' : 'Upload bg' }}
                        <input type="file" class="sr-only" accept="image/png,image/jpeg,image/webp,.png,.jpg,.jpeg,.webp" @change="uploadBackground(t.id, $event)" />
                    </label>
                    <Link :href="`/documents/generate?kind=${t.kind}`" class="btn btn-ghost">Generate</Link>
                    <Link :href="`/documents/${t.id}/edit`" class="btn btn-secondary">Edit</Link>
                    <button type="button" class="btn btn-ghost text-rose-600" @click="router.delete(`/documents/${t.id}`)">Delete</button>
                </div>
            </li>
            <li v-if="!templates.length" class="px-4 py-8 text-center text-sm text-slate-400">No templates yet.</li>
        </ul>
    </div>
</template>
