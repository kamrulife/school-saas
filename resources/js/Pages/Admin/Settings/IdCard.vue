<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Save } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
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
    id_card_logo: null,
    remove_id_card_logo: false,
    id_card_signature: null,
    remove_id_card_signature: false,
    tagline: props.settings.tagline || '',
});

function submit() {
    if (!network.online) return toast.info('Saving settings needs an internet connection.');

    form.post('/settings/id-card', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => form.reset(
            'id_card_logo',
            'remove_id_card_logo',
            'id_card_signature',
            'remove_id_card_signature',
        ),
    });
}
</script>

<template>
    <Head title="ID card settings" />
    <PageHeader
        title="ID card settings"
        subtitle="Logo, signature, and tagline for student and staff ID cards."
    >
        <template #actions>
            <Link href="/print" class="btn btn-primary">ID Card Generate</Link>
        </template>
    </PageHeader>

    <form class="mx-auto max-w-3xl space-y-5" @submit.prevent="submit">
        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                <h2 class="font-semibold text-slate-900 dark:text-white">Logo & signature</h2>
                <p class="text-sm text-slate-500">Leave empty to use general branding / marksheet signature.</p>
            </div>
            <div class="grid gap-5 p-5 sm:grid-cols-2">
                <ImageUpload
                    id="id_card_logo"
                    v-model="form.id_card_logo"
                    v-model:removed="form.remove_id_card_logo"
                    label="ID card logo"
                    hint="PNG / JPG / WebP, max 5 MB."
                    :current-url="settings.logo_url"
                    :current-label="settings.has_custom_logo ? 'Uploaded logo' : 'Default logo'"
                    :removable="!!settings.has_custom_logo"
                    :error="form.errors.id_card_logo"
                />
                <ImageUpload
                    id="id_card_signature"
                    v-model="form.id_card_signature"
                    v-model:removed="form.remove_id_card_signature"
                    label="Principal signature"
                    hint="Transparent PNG looks best."
                    :current-url="settings.signature_url"
                    :current-label="settings.has_custom_signature ? 'Uploaded signature' : 'Marksheet signature'"
                    :removable="!!settings.has_custom_signature"
                    :error="form.errors.id_card_signature"
                />
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-white/5 dark:bg-white/[0.03]">
                <h2 class="font-semibold text-slate-900 dark:text-white">Tagline</h2>
                <p class="text-sm text-slate-500">Shown under the school name on the card header.</p>
            </div>
            <div class="p-5">
                <FormField label="Student ID tagline" for="tagline" :error="form.errors.tagline" hint="Leave empty to use website tagline / Student Identity Card.">
                    <input id="tagline" v-model="form.tagline" type="text" class="input" maxlength="120" placeholder="Student Identity Card">
                </FormField>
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
