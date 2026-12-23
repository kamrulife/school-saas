<script setup>
import { computed, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Coins, Image, Info, LoaderCircle, Monitor, Moon, Palette, Save, Sun, Type } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import ImageUpload from '../../../Components/ImageUpload.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import { setCurrency } from '../../../Utils/format';
import { useAdminLang } from '../../../Utils/adminLang';
import { useNetworkStore } from '../../../Stores/network';
import { useThemeStore } from '../../../Stores/theme';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    settings: { type: Object, required: true },
    currencies: { type: Array, required: true },
});

const { lang, setLang, t } = useAdminLang();
const network = useNetworkStore();
const toast = useToastStore();
const theme = useThemeStore();

const themeOptions = [
    { value: 'light', label: 'Light', icon: Sun },
    { value: 'dark', label: 'Dark', icon: Moon },
    { value: 'system', label: 'System', icon: Monitor },
];

const languageOptions = [
    { value: 'bn', label: 'বাংলা' },
    { value: 'en', label: 'English' },
];

const form = useForm({
    site_name: props.settings.site_name,
    currency: props.settings.currency,
    theme: props.settings.theme,
    language: lang.value,
    footer_credit_left: props.settings.footer_credit_left,
    header_logo: null,
    dark_logo: null,
    light_logo: null,
    logo_bn: null,
    logo_en: null,
    favicon: null,
    remove_header_logo: false,
    remove_dark_logo: false,
    remove_light_logo: false,
    remove_logo_bn: false,
    remove_logo_en: false,
    remove_favicon: false,
    admission_form_logo: null,
    admission_watermark: null,
    remove_admission_form_logo: false,
    remove_admission_watermark: false,
    admission_fee_required: props.settings.admission_fee_required === '1',
    admission_fee: props.settings.admission_fee ?? '0',
    admission_min_birth_year: props.settings.admission_min_birth_year ?? '2005',
    admission_max_birth_year: props.settings.admission_max_birth_year ?? '',
});

const selected = computed(() => props.currencies.find((c) => c.code === form.currency) ?? props.currencies[0]);

// Live preview of how amounts will look with the selected currency.
const sample = computed(() => {
    const { symbol, decimals } = selected.value;
    const spaced = /^[A-Za-z]+$/.test(symbol) ? `${symbol} ` : symbol;
    return `${spaced}${new Intl.NumberFormat('en-US', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }).format(12345.678)}`;
});

function chooseTheme(value) {
    form.theme = value;
    theme.set(value);
}

function chooseLanguage(value) {
    form.language = value;
    setLang(value);
}

watch(lang, (value) => {
    form.language = value;
});

function submit() {
    if (!network.online) return toast.info('Saving settings needs an internet connection.');

    form.post('/settings/general', {
        forceFormData: true, // required for file uploads
        preserveScroll: true,
        onSuccess: () => {
            setCurrency(selected.value);
            theme.set(form.theme); // apply the saved theme in this browser right away
            setLang(form.language);
            form.reset('header_logo', 'dark_logo', 'light_logo', 'logo_bn', 'logo_en', 'favicon', 'remove_header_logo', 'remove_dark_logo', 'remove_light_logo', 'remove_logo_bn', 'remove_logo_en', 'remove_favicon', 'admission_form_logo', 'admission_watermark', 'remove_admission_form_logo', 'remove_admission_watermark');
            form.defaults({ site_name: form.site_name, currency: form.currency, theme: form.theme, language: form.language, footer_credit_left: form.footer_credit_left, admission_fee_required: form.admission_fee_required, admission_fee: form.admission_fee, admission_min_birth_year: form.admission_min_birth_year, admission_max_birth_year: form.admission_max_birth_year });
        },
    });
}
</script>

<template>
    <Head title="General Settings" />

    <PageHeader title="General Settings" subtitle="Site identity, branding and currency." />

    <form class="mx-auto grid max-w-3xl gap-4 sm:gap-5" novalidate @submit.prevent="submit">
        <!-- Identity -->
        <section class="card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 font-semibold text-slate-900 dark:text-white"><Type class="size-5 text-brand-500" /> Site identity</h2>
            <p class="mb-5 text-sm text-slate-500 dark:text-slate-400">Shown in the browser tab, sidebar and login page.</p>

            <FormField label="Site name" for="site_name" :error="form.errors.site_name">
                <input id="site_name" v-model="form.site_name" type="text" maxlength="60" class="input" :class="{ 'input-error': form.errors.site_name }" />
            </FormField>

            <FormField class="mt-4" label="Footer credit (left)" for="footer_credit_left" :error="form.errors.footer_credit_left" hint="Shown on the left of the footer. {year} is the current year. Leave empty for the default.">
                <input id="footer_credit_left" v-model="form.footer_credit_left" type="text" maxlength="160" :placeholder="settings.default_footer_credit_left" class="input" :class="{ 'input-error': form.errors.footer_credit_left }" />
            </FormField>
        </section>

        <!-- Appearance -->
        <section class="card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 font-semibold text-slate-900 dark:text-white"><Palette class="size-5 text-brand-500" /> Appearance</h2>
            <p class="mb-5 text-sm text-slate-500 dark:text-slate-400">Light keeps the white panel. Save to store the default.</p>

            <div class="grid grid-cols-3 gap-2" role="radiogroup" aria-label="Theme">
                <button
                    v-for="option in themeOptions"
                    :key="option.value"
                    type="button"
                    role="radio"
                    :aria-checked="form.theme === option.value"
                    class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border px-2 py-3.5 text-sm font-semibold transition active:scale-95"
                    :class="form.theme === option.value ? 'border-brand-500 bg-brand-500/10 text-brand-700 dark:text-brand-200' : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5'"
                    @click="chooseTheme(option.value)"
                >
                    <component :is="option.icon" class="size-5" />
                    {{ option.label }}
                </button>
            </div>
            <p v-if="form.errors.theme" class="field-error" role="alert">{{ form.errors.theme }}</p>

            <FormField :label="t('Language')" class="mt-5">
                <div class="flex flex-wrap gap-2" role="radiogroup" :aria-label="t('Language')">
                    <button
                        v-for="option in languageOptions"
                        :key="option.value"
                        type="button"
                        role="radio"
                        :aria-checked="lang === option.value"
                        class="rounded-lg border px-4 py-2 text-sm font-semibold transition"
                        :class="lang === option.value ? 'border-brand-500 bg-brand-500/10 text-brand-700 dark:text-brand-200' : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5'"
                        @click="chooseLanguage(option.value)"
                    >
                        {{ option.label }}
                    </button>
                </div>
            </FormField>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">The sidebar logo follows this language. Save to store the default.</p>
            <p v-if="form.errors.language" class="field-error" role="alert">{{ form.errors.language }}</p>
        </section>

        <!-- Branding -->
        <section class="card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 font-semibold text-slate-900 dark:text-white"><Image class="size-5 text-brand-500" /> Branding</h2>
            <p class="mb-5 text-sm text-slate-500 dark:text-slate-400">Without an upload, the default logo and your site name are used.</p>

            <div class="space-y-5">
                <ImageUpload
                    id="dark_logo"
                    v-model="form.dark_logo"
                    v-model:removed="form.remove_dark_logo"
                    :label="t('Dark logo')"
                    hint="Shown in the admin sidebar when the panel is in dark theme. PNG, JPG or WebP, up to 5 MB."
                    :current-url="settings.dark_logo_url"
                    :error="form.errors.dark_logo"
                />
                <ImageUpload
                    id="light_logo"
                    v-model="form.light_logo"
                    v-model:removed="form.remove_light_logo"
                    :label="t('Light logo')"
                    hint="Shown in the admin sidebar when the panel is in light theme. PNG, JPG or WebP, up to 5 MB."
                    :current-url="settings.light_logo_url"
                    :error="form.errors.light_logo"
                />
                <ImageUpload
                    id="logo_bn"
                    v-model="form.logo_bn"
                    v-model:removed="form.remove_logo_bn"
                    :label="t('Bengali logo')"
                    hint="Shown in the admin sidebar when বাংলা is selected. PNG, JPG or WebP, up to 5 MB."
                    :current-url="settings.logo_bn_url"
                    :error="form.errors.logo_bn"
                />
                <ImageUpload
                    id="logo_en"
                    v-model="form.logo_en"
                    v-model:removed="form.remove_logo_en"
                    :label="t('English logo')"
                    hint="Shown in the admin sidebar when English is selected. PNG, JPG or WebP, up to 5 MB."
                    :current-url="settings.logo_en_url"
                    :error="form.errors.logo_en"
                />
                <ImageUpload
                    id="favicon"
                    v-model="form.favicon"
                    v-model:removed="form.remove_favicon"
                    label="Favicon"
                    hint="Browser tab icon. Square PNG, JPG or WebP (at least 64x64), up to 5 MB. Saved as WebP."
                    accept="image/png,image/jpeg,image/webp"
                    square
                    :current-url="settings.favicon_url"
                    :error="form.errors.favicon"
                />
            </div>
        </section>

        <!-- Currency -->
        <section class="card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 font-semibold text-slate-900 dark:text-white"><Coins class="size-5 text-brand-500" /> Currency</h2>
            <p class="mb-5 text-sm text-slate-500 dark:text-slate-400">Used wherever amounts are displayed.</p>

            <div class="grid items-start gap-4 sm:grid-cols-2">
                <FormField label="Currency" for="currency" :error="form.errors.currency">
                    <select id="currency" v-model="form.currency" class="input" :class="{ 'input-error': form.errors.currency }">
                        <option v-for="c in currencies" :key="c.code" :value="c.code">{{ c.code }} - {{ c.name }} ({{ c.symbol }})</option>
                    </select>
                </FormField>

                <div>
                    <p class="label">Preview</p>
                    <p class="rounded-xl bg-slate-100 px-4 py-2.5 text-lg font-bold text-slate-900 tabular-nums dark:bg-white/5 dark:text-white">{{ sample }}</p>
                </div>
            </div>

            <p class="mt-4 flex items-start gap-2 text-xs text-slate-500 dark:text-slate-400">
                <Info class="mt-0.5 size-4 shrink-0" />
                Changing the currency only changes the symbol and format. Existing amounts are not converted.
            </p>
        </section>

        <section class="card p-5 sm:p-6">
            <h2 class="flex items-center gap-2 font-semibold text-slate-900 dark:text-white"><Coins class="size-5 text-brand-500" /> Admission</h2>
            <p class="mb-5 text-sm text-slate-500 dark:text-slate-400">Used on the public application form and temporary login.</p>
            <label class="mb-4 flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-slate-200 p-4 dark:border-white/10">
                <span>
                    <strong class="block text-sm text-slate-900 dark:text-white">Require online payment</strong>
                    <small class="text-slate-500">Application completes only after a verified gateway payment.</small>
                </span>
                <input v-model="form.admission_fee_required" type="checkbox" class="size-5 accent-brand-600" />
            </label>
            <div class="mb-5 grid gap-5 sm:grid-cols-2">
                <ImageUpload
                    id="admission_form_logo"
                    v-model="form.admission_form_logo"
                    v-model:removed="form.remove_admission_form_logo"
                    label="Form logo"
                    hint="Shown on the printed admission form. Square PNG, JPG or WebP, up to 5 MB."
                    square
                    :current-url="settings.admission_form_logo_url"
                    :error="form.errors.admission_form_logo"
                />
                <ImageUpload
                    id="admission_watermark"
                    v-model="form.admission_watermark"
                    v-model:removed="form.remove_admission_watermark"
                    label="Watermark logo"
                    hint="Faint logo in the middle of the printed form. PNG, JPG or WebP, up to 5 MB."
                    square
                    :current-url="settings.admission_watermark_url"
                    :error="form.errors.admission_watermark"
                />
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <FormField label="Admission fee" for="admission_fee" :error="form.errors.admission_fee">
                    <input id="admission_fee" v-model="form.admission_fee" type="number" min="0" step="0.01" class="input" :disabled="!form.admission_fee_required" />
                </FormField>
                <FormField label="Min birth year" for="min_birth" :error="form.errors.admission_min_birth_year">
                    <input id="min_birth" v-model="form.admission_min_birth_year" type="number" class="input" />
                </FormField>
                <FormField label="Max birth year" for="max_birth" :error="form.errors.admission_max_birth_year">
                    <input id="max_birth" v-model="form.admission_max_birth_year" type="number" class="input" />
                </FormField>
            </div>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="btn btn-primary w-full sm:w-auto" :disabled="form.processing || !form.isDirty">
                <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" /><Save v-else class="size-[18px]" /> Save settings
            </button>
        </div>
    </form>
</template>
