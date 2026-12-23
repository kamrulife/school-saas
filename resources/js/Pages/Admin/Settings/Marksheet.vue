<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ImageIcon, LoaderCircle, PenLine, Save } from 'lucide-vue-next';
import ImageUpload from '../../../Components/ImageUpload.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import { useNetworkStore } from '../../../Stores/network';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    settings: { type: Object, required: true },
});

const network = useNetworkStore();
const toast = useToastStore();

const form = useForm({
    marksheet_signature: null,
    remove_marksheet_signature: false,
    marksheet_watermark: null,
    remove_marksheet_watermark: false,
});

function submit() {
    if (!network.online) return toast.info('Saving settings needs an internet connection.');

    form.post('/settings/marksheet', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset(
            'marksheet_signature',
            'remove_marksheet_signature',
            'marksheet_watermark',
            'remove_marksheet_watermark',
        ),
    });
}
</script>

<template>
    <Head title="Marksheet settings" />
    <PageHeader title="Marksheet settings" subtitle="Signature and watermark shown on marksheets / transcripts.">
        <template #actions>
            <Link href="/print/marksheets" class="btn btn-primary">Marksheet Generate</Link>
        </template>
    </PageHeader>

    <form class="mx-auto max-w-3xl space-y-5" @submit.prevent="submit">
        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-10 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-300">
                        <PenLine class="size-5" />
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-900 dark:text-white">Principal signature</h2>
                        <p class="text-sm text-slate-500">Printed at the bottom of the marksheet. Transparent PNG looks best.</p>
                    </div>
                </div>
            </div>
            <div class="p-5">
                <ImageUpload
                    id="marksheet_signature"
                    v-model="form.marksheet_signature"
                    v-model:removed="form.remove_marksheet_signature"
                    label="Signature"
                    hint="PNG / JPG / WebP, max 5 MB."
                    :current-url="settings.signature_url"
                    :error="form.errors.marksheet_signature"
                />
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-10 items-center justify-center rounded-xl bg-brand-500/15 text-brand-700 dark:text-brand-300">
                        <ImageIcon class="size-5" />
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-900 dark:text-white">Watermark</h2>
                        <p class="text-sm text-slate-500">Shown lightly in the middle of the marksheet — usually the school logo.</p>
                    </div>
                </div>
            </div>
            <div class="p-5">
                <ImageUpload
                    id="marksheet_watermark"
                    v-model="form.marksheet_watermark"
                    v-model:removed="form.remove_marksheet_watermark"
                    label="Watermark image"
                    hint="PNG / JPG / WebP, max 5 MB. Leave empty for no watermark."
                    :current-url="settings.watermark_url"
                    :removable="!!settings.watermark_url"
                    :error="form.errors.marksheet_watermark"
                />
            </div>
        </section>

        <div class="flex justify-end">
            <button class="btn btn-primary" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                <Save v-else class="size-4" />
                Save settings
            </button>
        </div>
    </form>
</template>
