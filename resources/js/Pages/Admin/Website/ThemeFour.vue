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
    t4_name: props.values.t4_name,
    t4_address: props.values.t4_address,
    t4_phone: props.values.t4_phone,
    t4_email: props.values.t4_email,
    t4_eiin: props.values.t4_eiin,
    t4_college_code: props.values.t4_college_code,
    t4_primary: props.values.t4_primary,
    t4_accent: props.values.t4_accent,
    t4_show_slider: props.values.t4_show_slider,
    t4_show_teachers: props.values.t4_show_teachers,
    t4_show_messages: props.values.t4_show_messages,
    t4_show_gallery: props.values.t4_show_gallery,
    t4_show_videos: props.values.t4_show_videos,
    t4_logo: null,
    t4_mobile_logo: null,
    t4_promo: null,
    t4_ticker_title: props.values.t4_ticker_title,
    t4_about_title: props.values.t4_about_title,
    t4_about_body: props.values.t4_about_body,
    t4_about_url: props.values.t4_about_url,
    t4_about_image: null,
    t4_footer_note: props.values.t4_footer_note,
    t4_footer_name: props.values.t4_footer_name,
    t4_footer_url: props.values.t4_footer_url,
    t4_copyright: props.values.t4_copyright,
    t4_title_teachers: props.values.t4_title_teachers,
    t4_title_videos: props.values.t4_title_videos,
    t4_title_photos: props.values.t4_title_photos,
    t4_title_important: props.values.t4_title_important,
    t4_title_official: props.values.t4_title_official,
    t4_title_notices: props.values.t4_title_notices,
    t4_footer_menu1_title: props.values.t4_footer_menu1_title,
    t4_footer_menu2_title: props.values.t4_footer_menu2_title,
    t4_footer_contact_title: props.values.t4_footer_contact_title,
    t4_facebook_url: props.values.t4_facebook_url,
    remove_about_image: false,
    remove_logo: false,
    remove_mobile_logo: false,
    remove_promo: false,
    ...Object.fromEntries(props.boxes.map((n) => [`t4_box_${n}_title`, props.values[`t4_box_${n}_title`] || ''])),
});

function save() {
    form.post('/website/theme-4', { forceFormData: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Theme 4 settings')" />
    <PageHeader title="Theme 4 settings" subtitle="Elite Design (school2). Colors, logo, about, box titles and toggles. Menu, slider, notices, messages and links are edited from the menu beside this page. Home notice board items come from Theme 4 notices.">
        <template #actions>
            <button type="submit" form="theme-four" class="btn btn-primary" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" /><Save v-else class="size-[18px]" /> সেভ
            </button>
        </template>
    </PageHeader>

    <form id="theme-four" class="card grid gap-4 p-5 sm:grid-cols-2" @submit.prevent="save">
        <FormField label="প্রতিষ্ঠানের নাম" :error="form.errors.t4_name">
            <input v-model="form.t4_name" class="input" maxlength="190">
        </FormField>
        <FormField label="ফোন" :error="form.errors.t4_phone">
            <input v-model="form.t4_phone" class="input" maxlength="40">
        </FormField>
        <FormField class="sm:col-span-2" label="ঠিকানা" :error="form.errors.t4_address">
            <textarea v-model="form.t4_address" class="input" rows="2" maxlength="300" />
        </FormField>
        <FormField label="ইমেইল" :error="form.errors.t4_email">
            <input v-model="form.t4_email" class="input" maxlength="160">
        </FormField>
        <FormField label="ইআইআইএন" :error="form.errors.t4_eiin">
            <input v-model="form.t4_eiin" class="input" maxlength="80">
        </FormField>
        <FormField label="কলেজ কোড" :error="form.errors.t4_college_code">
            <input v-model="form.t4_college_code" class="input" maxlength="80">
        </FormField>
        <FormField label="টিকার শিরোনাম" :error="form.errors.t4_ticker_title">
            <input v-model="form.t4_ticker_title" class="input" maxlength="80">
        </FormField>
        <FormField label="মূল রং" :error="form.errors.t4_primary">
            <div class="flex items-center gap-2">
                <input v-model="form.t4_primary" type="color" class="h-10 w-14 rounded-lg border border-slate-200 bg-white p-1">
                <input v-model="form.t4_primary" class="input font-mono" maxlength="9">
            </div>
        </FormField>
        <FormField label="অ্যাকসেন্ট রং" :error="form.errors.t4_accent">
            <div class="flex items-center gap-2">
                <input v-model="form.t4_accent" type="color" class="h-10 w-14 rounded-lg border border-slate-200 bg-white p-1">
                <input v-model="form.t4_accent" class="input font-mono" maxlength="9">
            </div>
        </FormField>
        <FormField label="লোগো / হেডার ব্যানার" :error="form.errors.t4_logo">
            <img v-if="values.logo_url && !form.remove_logo" :src="values.logo_url" alt="" class="mb-2 max-h-24 rounded-lg object-contain">
            <input type="file" accept="image/*" class="input" @change="form.t4_logo = $event.target.files?.[0] || null">
            <label v-if="values.logo_custom" class="mt-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_logo" type="checkbox"> আপলোড করা লোগো সরিয়ে দিন
            </label>
        </FormField>
        <FormField label="মোবাইল লোগো" :error="form.errors.t4_mobile_logo">
            <img v-if="values.mobile_logo_url && !form.remove_mobile_logo" :src="values.mobile_logo_url" alt="" class="mb-2 h-16 rounded-lg object-contain">
            <input type="file" accept="image/*" class="input" @change="form.t4_mobile_logo = $event.target.files?.[0] || null">
            <label v-if="values.mobile_logo_custom" class="mt-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_mobile_logo" type="checkbox"> আপলোড করা ছবি সরিয়ে দিন
            </label>
        </FormField>
        <FormField class="sm:col-span-2" label="প্রোমো ব্যানার (ঐচ্ছিক)" :error="form.errors.t4_promo">
            <img v-if="values.promo_url && !form.remove_promo" :src="values.promo_url" alt="" class="mb-2 max-h-40 w-full rounded-lg border border-slate-200 object-contain">
            <input type="file" accept="image/*" class="input" @change="form.t4_promo = $event.target.files?.[0] || null">
            <label v-if="values.promo_url" class="mt-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_promo" type="checkbox"> প্রোমো ছবি সরিয়ে দিন
            </label>
        </FormField>
        <FormField class="sm:col-span-2" label="প্রতিষ্ঠানের ইতিহাস" :error="form.errors.t4_about_title || form.errors.t4_about_body || form.errors.t4_about_image">
            <input v-model="form.t4_about_title" class="input mb-2" maxlength="190" placeholder="শিরোনাম">
            <input v-model="form.t4_about_url" class="input mb-2" maxlength="500" placeholder="বিস্তারিত লিংক">
            <img v-if="values.about_image_url && !form.remove_about_image" :src="values.about_image_url" alt="" class="mb-2 max-h-48 rounded-lg border border-slate-200 object-contain">
            <input type="file" accept="image/*" class="input mb-2" @change="form.t4_about_image = $event.target.files?.[0] || null">
            <label v-if="values.about_image_custom" class="mb-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_about_image" type="checkbox"> আপলোড করা ছবি সরিয়ে দিন
            </label>
            <textarea v-model="form.t4_about_body" rows="8" class="input" />
        </FormField>
        <FormField v-for="n in boxes" :key="n" :label="`বক্স ${n} শিরোনাম`" :error="form.errors[`t4_box_${n}_title`]">
            <input v-model="form[`t4_box_${n}_title`]" class="input" maxlength="120">
        </FormField>
        <FormField label="শিক্ষক শিরোনাম" :error="form.errors.t4_title_teachers">
            <input v-model="form.t4_title_teachers" class="input" maxlength="120">
        </FormField>
        <FormField label="ভিডিও শিরোনাম" :error="form.errors.t4_title_videos">
            <input v-model="form.t4_title_videos" class="input" maxlength="120">
        </FormField>
        <FormField label="হোম নোটিশ শিরোনাম" :error="form.errors.t4_title_photos" hint="ফটো গ্যালারির জায়গায় নোটিশ কার্ড সেকশনের শিরোনাম (যেমন Notice)">
            <input v-model="form.t4_title_photos" class="input" maxlength="120">
        </FormField>
        <FormField label="গুরুত্বপূর্ণ লিংক শিরোনাম" :error="form.errors.t4_title_important">
            <input v-model="form.t4_title_important" class="input" maxlength="120">
        </FormField>
        <FormField label="অফিসিয়াল লিংক শিরোনাম" :error="form.errors.t4_title_official">
            <input v-model="form.t4_title_official" class="input" maxlength="120">
        </FormField>
        <FormField label="নোটিশ বোর্ড শিরোনাম" :error="form.errors.t4_title_notices">
            <input v-model="form.t4_title_notices" class="input" maxlength="120">
        </FormField>
        <FormField label="ফুটার মেনু ১ শিরোনাম" :error="form.errors.t4_footer_menu1_title">
            <input v-model="form.t4_footer_menu1_title" class="input" maxlength="120">
        </FormField>
        <FormField label="ফুটার মেনু ২ শিরোনাম" :error="form.errors.t4_footer_menu2_title">
            <input v-model="form.t4_footer_menu2_title" class="input" maxlength="120">
        </FormField>
        <FormField label="ফুটার যোগাযোগ শিরোনাম" :error="form.errors.t4_footer_contact_title">
            <input v-model="form.t4_footer_contact_title" class="input" maxlength="120">
        </FormField>
        <FormField label="ফেসবুক পেজ URL" :error="form.errors.t4_facebook_url">
            <input v-model="form.t4_facebook_url" class="input" maxlength="500" placeholder="https://facebook.com/...">
        </FormField>
        <FormField label="ফুটার নোট" :error="form.errors.t4_footer_note">
            <input v-model="form.t4_footer_note" class="input" maxlength="190">
        </FormField>
        <FormField label="ফুটার নাম" :error="form.errors.t4_footer_name">
            <input v-model="form.t4_footer_name" class="input" maxlength="190">
        </FormField>
        <FormField label="ফুটার লিংক" :error="form.errors.t4_footer_url">
            <input v-model="form.t4_footer_url" class="input" maxlength="500">
        </FormField>
        <FormField class="sm:col-span-2" label="কপিরাইট" :error="form.errors.t4_copyright" hint="{school} ও {year} ব্যবহার করা যায়।">
            <input v-model="form.t4_copyright" class="input" maxlength="300">
        </FormField>
        <div class="grid content-start gap-3 sm:col-span-2 sm:grid-cols-2">
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>স্লাইডার</span><ToggleSwitch v-model="form.t4_show_slider" label="স্লাইডার" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>বাণী</span><ToggleSwitch v-model="form.t4_show_messages" label="বাণী" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>শিক্ষক</span><ToggleSwitch v-model="form.t4_show_teachers" label="শিক্ষক" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>হোম নোটিশ কার্ড</span><ToggleSwitch v-model="form.t4_show_gallery" label="হোম নোটিশ কার্ড" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>ভিডিও</span><ToggleSwitch v-model="form.t4_show_videos" label="ভিডিও" /></div>
        </div>
    </form>
</template>
