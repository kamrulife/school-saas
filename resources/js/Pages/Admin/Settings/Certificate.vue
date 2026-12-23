<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { FileBadge, ImageIcon, LoaderCircle, PenLine, Save, Type } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import ImageUpload from '../../../Components/ImageUpload.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import { useNetworkStore } from '../../../Stores/network';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    settings: { type: Object, required: true },
    variant: { type: String, default: 'certificate' },
});

const network = useNetworkStore();
const toast = useToastStore();

const isTestimonial = computed(() => props.variant === 'testimonial');
const pageTitle = computed(() => (isTestimonial.value ? 'Testimonial settings' : 'Certificate settings'));
const pageSubtitle = computed(() => (isTestimonial.value
    ? 'Background, logo, signature, and labels for testimonials.'
    : 'Background, logo, signature, and labels for pass certificates.'));

const form = useForm({
    certificate_logo: null,
    remove_certificate_logo: false,
    certificate_signature: null,
    remove_certificate_signature: false,
    certificate_verifier_signature: null,
    remove_certificate_verifier_signature: false,
    certificate_background: null,
    remove_certificate_background: false,
    principal_name: props.settings.principal_name || '',
    principal_title: props.settings.principal_title || 'Principal',
    verifier_label: props.settings.verifier_label || "Verifier's Signature",
    title_bn: props.settings.title_bn || 'প্রশংসা পত্র',
    email: props.settings.email || '',
    website: props.settings.website || '',
});

function submit() {
    if (!network.online) return toast.info('Saving settings needs an internet connection.');

    form.post('/settings/certificate', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset(
            'certificate_logo',
            'remove_certificate_logo',
            'certificate_signature',
            'remove_certificate_signature',
            'certificate_verifier_signature',
            'remove_certificate_verifier_signature',
            'certificate_background',
            'remove_certificate_background',
        ),
    });
}
</script>

<template>
    <Head :title="pageTitle" />
    <PageHeader :title="pageTitle" :subtitle="pageSubtitle">
        <template #actions>
            <Link v-if="isTestimonial" href="/print/testimonials" class="btn btn-primary">Generate testimonials</Link>
            <Link v-else href="/print/pass-certificates" class="btn btn-primary">Certificate Generate</Link>
            <Link v-if="isTestimonial" href="/settings/certificate" class="btn btn-secondary">Certificate</Link>
            <Link v-else href="/settings/testimonial" class="btn btn-secondary">Testimonials</Link>
        </template>
    </PageHeader>

    <form class="mx-auto max-w-5xl space-y-5" @submit.prevent="submit">
        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-10 items-center justify-center rounded-xl bg-brand-500/15 text-brand-700 dark:text-brand-300">
                        <ImageIcon class="size-5" />
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-900 dark:text-white">Background</h2>
                        <p class="text-sm text-slate-500">Upload an A4 landscape image — leave empty for the default design.</p>
                    </div>
                </div>
            </div>
            <div class="p-5">
                <ImageUpload
                    id="certificate_background"
                    v-model="form.certificate_background"
                    v-model:removed="form.remove_certificate_background"
                    label="Certificate background"
                    hint="The image shown now is in use. A new upload replaces it. PNG / JPG / WebP, max 10 MB."
                    :current-url="settings.background_url"
                    :current-label="settings.has_custom_background ? 'Uploaded background' : 'Default background'"
                    :removable="!!settings.has_custom_background"
                    :error="form.errors.certificate_background"
                    :max-mb="10"
                    landscape
                />
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-10 items-center justify-center rounded-xl bg-amber-500/15 text-amber-700 dark:text-amber-300">
                        <PenLine class="size-5" />
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-900 dark:text-white">Logo & signature</h2>
                        <p class="text-sm text-slate-500">Header logo, principal and verifier signatures.</p>
                    </div>
                </div>
            </div>
            <div class="grid gap-5 p-5 sm:grid-cols-2 lg:grid-cols-3">
                <ImageUpload
                    id="certificate_logo"
                    v-model="form.certificate_logo"
                    v-model:removed="form.remove_certificate_logo"
                    label="School logo"
                    hint="PNG / JPG / WebP, max 5 MB."
                    :current-url="settings.logo_url"
                    :error="form.errors.certificate_logo"
                />
                <ImageUpload
                    id="certificate_signature"
                    v-model="form.certificate_signature"
                    v-model:removed="form.remove_certificate_signature"
                    label="Principal signature"
                    hint="Transparent PNG looks best."
                    :current-url="settings.signature_url"
                    :error="form.errors.certificate_signature"
                />
                <ImageUpload
                    id="certificate_verifier_signature"
                    v-model="form.certificate_verifier_signature"
                    v-model:removed="form.remove_certificate_verifier_signature"
                    label="Verifier signature"
                    hint="Signature on the left side."
                    :current-url="settings.verifier_signature_url"
                    :error="form.errors.certificate_verifier_signature"
                />
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                <div class="flex items-center gap-3">
                    <span class="inline-flex size-10 items-center justify-center rounded-xl bg-sky-500/15 text-sky-700 dark:text-sky-300">
                        <Type class="size-5" />
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-900 dark:text-white">Text & labels</h2>
                        <p class="text-sm text-slate-500">Badge, titles, email, and web.</p>
                    </div>
                </div>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2">
                <FormField
                    v-if="isTestimonial"
                    label="Badge title (Bangla)"
                    for="title_bn"
                    :error="form.errors.title_bn"
                    hint="Pass certificates always print as Certificate."
                >
                    <input id="title_bn" v-model="form.title_bn" type="text" class="input" maxlength="80" placeholder="প্রশংসা পত্র">
                </FormField>
                <p v-else class="sm:col-span-2 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600 dark:bg-white/5 dark:text-slate-300">
                    Pass certificate title prints as <strong>Certificate</strong>. Background and signatures are shared with testimonials.
                </p>
                <FormField label="Principal name" for="principal_name" :error="form.errors.principal_name" hint="Name is not shown on print — reference only.">
                    <input id="principal_name" v-model="form.principal_name" type="text" class="input" maxlength="120" placeholder="Optional">
                </FormField>
                <FormField label="Title (English)" for="principal_title" :error="form.errors.principal_title">
                    <input id="principal_title" v-model="form.principal_title" type="text" class="input" maxlength="80" placeholder="Principal">
                </FormField>
                <FormField label="Verifier label (English)" for="verifier_label" :error="form.errors.verifier_label">
                    <input id="verifier_label" v-model="form.verifier_label" type="text" class="input" maxlength="80" placeholder="Verifier's Signature">
                </FormField>
                <FormField label="Email" for="email" :error="form.errors.email" hint="Leave empty to use the website settings email.">
                    <input id="email" v-model="form.email" type="text" class="input" maxlength="120" placeholder="info@school.edu.bd">
                </FormField>
                <FormField label="Website address" for="website" :error="form.errors.website" hint="Leave empty to use the site URL.">
                    <input id="website" v-model="form.website" type="text" class="input" maxlength="160" placeholder="www.school.edu.bd">
                </FormField>
            </div>
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 dark:border-white/10 dark:bg-white/[0.03]">
            <div class="flex items-center gap-2 text-sm text-slate-500">
                <FileBadge class="size-4 text-brand-600" />
                Updates appear on new generates after save.
            </div>
            <button class="btn btn-primary" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-4 animate-spin" />
                <Save v-else class="size-4" />
                Save settings
            </button>
        </div>
    </form>
</template>
