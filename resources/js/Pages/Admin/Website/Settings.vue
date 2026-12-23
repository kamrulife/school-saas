<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ExternalLink, LoaderCircle, RotateCcw, Save } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import ToggleSwitch from '../../../Components/ToggleSwitch.vue';
import { useNetworkStore } from '../../../Stores/network';
import { useToastStore } from '../../../Stores/toast';

const props = defineProps({
    sections: { type: Array, required: true },
    values: { type: Object, required: true },
});

const network = useNetworkStore();
const toast = useToastStore();
const active = ref(props.sections[0]?.id);
const isFile = (f) => f.type === 'image' || f.type === 'file';
const allFields = computed(() => props.sections.flatMap((s) => s.fields));

function initial() {
    const data = {};
    for (const f of allFields.value) {
        if (isFile(f)) {
            data[f.key] = null;
            data[`remove_${f.key}`] = false;
            data[`reset_${f.key}`] = false;
        } else if (f.type === 'toggle') {
            data[f.key] = props.values[f.key] === '1';
        } else {
            data[f.key] = props.values[f.key] ?? '';
        }
    }
    return data;
}

const form = useForm(initial());
const fileInputs = ref({});
const formEl = ref(null);

function valuesFrom(source) {
    const data = {};
    for (const f of allFields.value) {
        if (isFile(f)) {
            data[f.key] = null;
            data[`remove_${f.key}`] = false;
            data[`reset_${f.key}`] = false;
        } else if (f.type === 'toggle') {
            data[f.key] = source?.[f.key] === '1' || source?.[f.key] === true;
        } else {
            data[f.key] = source?.[f.key] ?? '';
        }
    }
    return data;
}

function readTypedValues() {
    if (!formEl.value) return;
    const typed = new FormData(formEl.value);
    for (const f of allFields.value) {
        if (isFile(f) || f.type === 'toggle') continue;
        if (typed.has(f.key)) form[f.key] = String(typed.get(f.key) ?? '');
    }
}

function pick(field, event) {
    form[field.key] = event.target.files?.[0] ?? null;
    if (form[field.key]) {
        form[`remove_${field.key}`] = false;
        form[`reset_${field.key}`] = false;
    }
}

function preview(field) {
    const picked = form[field.key];
    if (picked instanceof File) return field.type === 'image' ? URL.createObjectURL(picked) : null;
    if (form[`remove_${field.key}`]) return null;
    if (form[`reset_${field.key}`]) return field.default || null;
    return props.values[field.key];
}

function resetColor(field) {
    form[field.key] = field.default;
}

function submit() {
    if (!network.online && !navigator.onLine) return toast.info('Saving settings needs an internet connection.');
    readTypedValues();
    form.transform((data) => ({ ...data, ...Object.fromEntries(allFields.value.filter((f) => f.type === 'toggle').map((f) => [f.key, data[f.key] ? 1 : 0])) })).post('/website/settings', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: (page) => {
            const saved = page?.props?.values;
            if (!saved) return;
            Object.values(fileInputs.value).forEach((el) => el && (el.value = ''));
            form.defaults(valuesFrom(saved));
            form.reset();
        },
        onError: (errors) => {
            const key = Object.keys(errors)[0];
            const section = props.sections.find((s) => s.fields.some((f) => f.key === key));
            if (section) active.value = section.id;
            toast.error(errors[key] || 'Could not save these settings.');
        },
    });
}
</script>

<template>
    <Head title="Website settings" />
    <PageHeader title="Website settings" subtitle="Colours, banner, contact details, home page sections and footer of the public website.">
        <template #actions>
            <a href="/" target="_blank" rel="noopener" class="btn btn-secondary"><ExternalLink class="size-[18px]" /> View website</a>
            <button type="submit" form="website-settings" class="btn btn-primary" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" /><Save v-else class="size-[18px]" /> Save settings
            </button>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-2">
        <button
            v-for="s in sections"
            :key="s.id"
            type="button"
            class="rounded-full border px-4 py-1.5 text-sm font-semibold transition"
            :class="active === s.id ? 'border-brand-500 bg-brand-500 text-white' : 'border-slate-200 text-slate-600 hover:bg-slate-50 dark:border-white/10 dark:text-slate-300 dark:hover:bg-white/5'"
            @click="active = s.id"
        >
            {{ s.title }}
        </button>
    </div>

    <form id="website-settings" ref="formEl" class="grid gap-4" novalidate @submit.prevent="submit">
        <section v-for="s in sections" v-show="s.id === active" :key="s.id" class="card p-5 sm:p-6">
            <div class="grid gap-x-5 gap-y-4 sm:grid-cols-2">
                <template v-for="field in s.fields" :key="field.key">
                    <div v-if="field.type === 'toggle'" class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 px-4 py-3 dark:border-white/5">
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-slate-800 dark:text-slate-100">{{ field.label }}</p>
                            <p v-if="field.hint" class="text-xs text-slate-500">{{ field.hint }}</p>
                        </div>
                        <ToggleSwitch v-model="form[field.key]" :label="field.label" />
                    </div>

                    <FormField v-else-if="field.type === 'color'" :label="field.label" :error="form.errors[field.key]">
                        <div class="flex items-center gap-2">
                            <input v-model="form[field.key]" type="color" class="h-10 w-14 shrink-0 cursor-pointer rounded-lg border border-slate-200 bg-white p-1 dark:border-white/10 dark:bg-white/5" />
                            <input v-model="form[field.key]" :name="field.key" type="text" maxlength="9" class="input font-mono" />
                            <button v-if="form[field.key] !== field.default" type="button" class="btn-icon size-9 shrink-0" title="Back to default" @click="resetColor(field)"><RotateCcw class="size-4" /></button>
                        </div>
                    </FormField>

                    <FormField v-else-if="field.type === 'image' || field.type === 'file'" :label="field.label" :hint="field.hint" :error="form.errors[field.key]" class="sm:col-span-2">
                        <div class="flex items-center gap-3">
                            <img v-if="field.type === 'image' && preview(field)" :src="preview(field)" alt="" class="h-16 max-w-48 shrink-0 rounded-lg border border-slate-200 object-contain dark:border-white/10" />
                            <audio v-else-if="field.type === 'file' && preview(field)" :src="preview(field)" controls class="h-9 shrink-0" />
                            <div class="min-w-0 flex-1">
                                <input :ref="(el) => (fileInputs[field.key] = el)" type="file" :accept="field.type === 'image' ? 'image/*' : 'audio/*,.pdf'" class="input py-1.5 text-sm" @change="pick(field, $event)" />
                                <div class="mt-1.5 flex flex-wrap gap-4 text-xs text-slate-500">
                                    <label v-if="values[field.key]" class="flex items-center gap-1.5"><input v-model="form[`remove_${field.key}`]" type="checkbox" class="size-3.5 accent-brand-600" /> Remove</label>
                                    <label v-if="field.default && values[field.key] !== field.default" class="flex items-center gap-1.5"><input v-model="form[`reset_${field.key}`]" type="checkbox" class="size-3.5 accent-brand-600" /> Use the default</label>
                                </div>
                            </div>
                        </div>
                    </FormField>

                    <FormField v-else :label="field.label" :hint="field.hint" :error="form.errors[field.key]" :class="field.type === 'textarea' ? 'sm:col-span-2' : ''">
                        <textarea v-if="field.type === 'textarea'" v-model="form[field.key]" :name="field.key" rows="3" class="input" />
                        <input v-else v-model="form[field.key]" :name="field.key" :type="field.type === 'number' ? 'number' : 'text'" class="input" />
                    </FormField>
                </template>
            </div>
        </section>

        <div class="sticky bottom-28 z-40 flex justify-end lg:bottom-6 lg:mr-[25rem]">
            <button type="submit" class="btn btn-primary w-full shadow-lg sm:w-auto" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" /><Save v-else class="size-[18px]" /> Save settings
            </button>
        </div>
    </form>
</template>
