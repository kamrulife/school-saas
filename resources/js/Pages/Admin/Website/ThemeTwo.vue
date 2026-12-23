<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Save } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import ToggleSwitch from '../../../Components/ToggleSwitch.vue';
import { useAdminLang } from '../../../Utils/adminLang';

const props = defineProps({
    values: { type: Object, required: true },
    boxes: { type: Array, default: () => [] },
});
const { t } = useAdminLang();
const form = useForm({
    t2_name: props.values.t2_name,
    t2_address: props.values.t2_address,
    t2_map: props.values.t2_map,
    t2_phone: props.values.t2_phone,
    t2_email: props.values.t2_email,
    t2_tagline: props.values.t2_tagline,
    t2_hero_title: props.values.t2_hero_title,
    t2_hero_text: props.values.t2_hero_text,
    t2_primary: props.values.t2_primary,
    t2_accent: props.values.t2_accent,
    t2_show_slider: props.values.t2_show_slider,
    t2_show_events: props.values.t2_show_events,
    t2_show_teachers: props.values.t2_show_teachers,
    t2_show_messages: props.values.t2_show_messages,
    t2_logo: null,
    t2_banner: null,
    t2_hotline: null,
    t2_hotline_title: props.values.t2_hotline_title,
    t2_anthem: null,
    t2_anthem_label: props.values.t2_anthem_label,
    t2_about_title: props.values.t2_about_title,
    t2_about_body: props.values.t2_about_body,
    t2_about_image: null,
    remove_about_image: false,
    remove_logo: false,
    remove_banner: false,
    remove_hotline: false,
    remove_anthem: false,
    ...Object.fromEntries(props.boxes.map((n) => [`t2_box_${n}_title`, props.values[`t2_box_${n}_title`] || ''])),
});

function save() {
    form.post('/website/theme-2', { forceFormData: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Theme 2 settings')" />
    <PageHeader title="Theme 2 settings" subtitle="Colors, logo, banner and box titles for Design 2. School name, menu, slider, notices, messages and links are edited from the menu beside this page.">
        <template #actions>
            <button type="submit" form="theme-two" class="btn btn-primary" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" /><Save v-else class="size-[18px]" /> সেভ
            </button>
        </template>
    </PageHeader>

    <form id="theme-two" class="card grid gap-4 p-5 sm:grid-cols-2" @submit.prevent="save">
        <FormField label="প্রতিষ্ঠানের নাম" :error="form.errors.t2_name">
            <input v-model="form.t2_name" class="input" maxlength="190">
        </FormField>
        <FormField label="ফোন" :error="form.errors.t2_phone">
            <input v-model="form.t2_phone" class="input" maxlength="40">
        </FormField>
        <FormField class="sm:col-span-2" label="ঠিকানা" :error="form.errors.t2_address">
            <textarea v-model="form.t2_address" class="input" rows="2" maxlength="300" />
        </FormField>
        <FormField class="sm:col-span-2" label="গুগল ম্যাপ" :error="form.errors.t2_map" hint="খালি থাকলে উপরের ঠিকানার ম্যাপ দেখায়। গুগল ম্যাপের লিংক বা এম্বেড কোডও বসানো যায়।">
            <textarea v-model="form.t2_map" class="input" rows="2" maxlength="2000" placeholder="ঠিকানা বা https://maps.google.com/..." />
        </FormField>
        <FormField label="ইমেইল" :error="form.errors.t2_email">
            <input v-model="form.t2_email" class="input" maxlength="160">
        </FormField>
        <FormField label="ট্যাগলাইন" :error="form.errors.t2_tagline">
            <input v-model="form.t2_tagline" class="input" maxlength="180">
        </FormField>
        <FormField label="হিরো শিরোনাম" :error="form.errors.t2_hero_title">
            <input v-model="form.t2_hero_title" class="input" maxlength="180" placeholder="খালি থাকলে স্কুলের নাম">
        </FormField>
        <FormField class="sm:col-span-2" label="হিরো বিবরণ" :error="form.errors.t2_hero_text">
            <textarea v-model="form.t2_hero_text" class="input" rows="3" maxlength="500" />
        </FormField>
        <FormField label="মূল রং" :error="form.errors.t2_primary">
            <div class="flex items-center gap-2">
                <input v-model="form.t2_primary" type="color" class="h-10 w-14 rounded-lg border border-slate-200 bg-white p-1">
                <input v-model="form.t2_primary" class="input font-mono" maxlength="9">
            </div>
        </FormField>
        <FormField label="অ্যাকসেন্ট রং" :error="form.errors.t2_accent">
            <div class="flex items-center gap-2">
                <input v-model="form.t2_accent" type="color" class="h-10 w-14 rounded-lg border border-slate-200 bg-white p-1">
                <input v-model="form.t2_accent" class="input font-mono" maxlength="9">
            </div>
        </FormField>
        <FormField label="লোগো" :error="form.errors.t2_logo">
            <img v-if="values.logo_url && !form.remove_logo" :src="values.logo_url" alt="" class="mb-2 h-16 rounded-lg object-contain">
            <input type="file" accept="image/*" class="input" @change="form.t2_logo = $event.target.files?.[0] || null">
            <label v-if="values.logo_url" class="mt-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_logo" type="checkbox"> লোগো সরিয়ে দিন
            </label>
        </FormField>
        <FormField class="sm:col-span-2" label="হোম ব্যানার" :error="form.errors.t2_banner" hint="হোমপেইজের উপরের এই ছবি। নতুন ছবি আপলোড করে সেভ করলে বদলে যাবে।">
            <img v-if="values.banner_url && !form.remove_banner" :src="values.banner_url" alt="" class="mb-2 max-h-80 w-full rounded-lg border border-slate-200 bg-white object-contain">
            <input type="file" accept="image/*" class="input" @change="form.t2_banner = $event.target.files?.[0] || null">
            <label v-if="values.banner_custom" class="mt-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_banner" type="checkbox"> আপলোড করা ছবি সরিয়ে আগের ব্যানার ফিরিয়ে দিন
            </label>
        </FormField>
        <FormField label="জাতীয় সংগীত" :error="form.errors.t2_anthem">
            <input v-model="form.t2_anthem_label" class="input mb-2" maxlength="80" placeholder="জাতীয় সংগীত">
            <audio v-if="values.anthem_url && !form.remove_anthem" :src="values.anthem_url" controls class="mb-2 w-full"></audio>
            <input type="file" accept="audio/*" class="input" @change="form.t2_anthem = $event.target.files?.[0] || null">
            <label v-if="values.anthem_url" class="mt-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_anthem" type="checkbox"> আপলোড করা সংগীত সরিয়ে দিন
            </label>
        </FormField>
        <FormField class="sm:col-span-2" label="জরুরি হটলাইন" :error="form.errors.t2_hotline || form.errors.t2_hotline_title" hint="সাইডবারের হটলাইন পোস্টার। নতুন ছবি আপলোড করে সেভ করলে সাইটে বদলে যাবে।">
            <input v-model="form.t2_hotline_title" class="input mb-2" maxlength="80" placeholder="জরুরি হটলাইন">
            <img v-if="values.hotline_url && !form.remove_hotline" :src="values.hotline_url" alt="" class="mb-2 max-h-80 rounded-lg border border-slate-200 bg-white object-contain">
            <input type="file" accept="image/*" class="input" @change="form.t2_hotline = $event.target.files?.[0] || null">
            <label v-if="values.hotline_custom" class="mt-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_hotline" type="checkbox"> আপলোড করা ছবি সরিয়ে আগের পোস্টার ফিরিয়ে দিন
            </label>
        </FormField>
        <FormField class="sm:col-span-2" label="প্রতিষ্ঠান সম্পর্কে" :error="form.errors.t2_about_title || form.errors.t2_about_body || form.errors.t2_about_image" hint="প্রতিষ্ঠানের ইতিহাস পেইজের শিরোনাম, ছবি ও লেখা। সেভ করলে সাইটে বদলে যাবে।">
            <input v-model="form.t2_about_title" class="input mb-2" maxlength="190" placeholder="প্রতিষ্ঠান সম্পর্কে">
            <img v-if="values.about_image_url && !form.remove_about_image" :src="values.about_image_url" alt="" class="mb-2 max-h-48 rounded-lg border border-slate-200 bg-white object-contain">
            <input type="file" accept="image/*" class="input mb-2" @change="form.t2_about_image = $event.target.files?.[0] || null">
            <label v-if="values.about_image_custom" class="mb-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_about_image" type="checkbox"> আপলোড করা ছবি সরিয়ে আগের ছবি ফিরিয়ে দিন
            </label>
            <textarea v-model="form.t2_about_body" rows="12" class="input"></textarea>
        </FormField>
        <FormField v-for="n in boxes" :key="n" :label="`বক্স ${n} শিরোনাম`" :error="form.errors[`t2_box_${n}_title`]">
            <input v-model="form[`t2_box_${n}_title`]" class="input" maxlength="120">
        </FormField>
        <div class="grid content-start gap-3">
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>স্লাইডার</span><ToggleSwitch v-model="form.t2_show_slider" label="স্লাইডার" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>ইভেন্ট</span><ToggleSwitch v-model="form.t2_show_events" label="ইভেন্ট" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>শিক্ষক</span><ToggleSwitch v-model="form.t2_show_teachers" label="শিক্ষক" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>বাণী</span><ToggleSwitch v-model="form.t2_show_messages" label="বাণী" /></div>
        </div>
    </form>
</template>
