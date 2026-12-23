<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Save } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import ToggleSwitch from '../../../Components/ToggleSwitch.vue';
import { useAdminLang } from '../../../Utils/adminLang';

const props = defineProps({
    values: { type: Object, required: true },
});
const { t } = useAdminLang();
const form = useForm({
    t3_name: props.values.t3_name,
    t3_eiin: props.values.t3_eiin,
    t3_college_code: props.values.t3_college_code,
    t3_address: props.values.t3_address,
    t3_phone: props.values.t3_phone,
    t3_email: props.values.t3_email,
    t3_title_events: props.values.t3_title_events,
    t3_title_important_links: props.values.t3_title_important_links,
    t3_youtube_title: props.values.t3_youtube_title,
    t3_youtube_url: props.values.t3_youtube_url,
    t3_youtube_video: props.values.t3_youtube_video,
    t3_youtube_button: props.values.t3_youtube_button,
    t3_youtube_visit: props.values.t3_youtube_visit,
    t3_footer_menu1_title: props.values.t3_footer_menu1_title,
    t3_footer_menu2_title: props.values.t3_footer_menu2_title,
    t3_footer_contact_title: props.values.t3_footer_contact_title,
    t3_intro_title: props.values.t3_intro_title,
    t3_intro_body: props.values.t3_intro_body,
    t3_intro_image: null,
    remove_intro_image: false,
    t3_donate_banner: null,
    remove_donate_banner: false,
    t3_show_ticker: props.values.t3_show_ticker,
    t3_show_slider: props.values.t3_show_slider,
    t3_show_messages: props.values.t3_show_messages,
    t3_show_events: props.values.t3_show_events,
    t3_show_youtube: props.values.t3_show_youtube,
    t3_show_logins: props.values.t3_show_logins,
    t3_logo: null,
    remove_logo: false,
});

function save() {
    form.post('/website/theme-3', { forceFormData: true, preserveScroll: true });
}
</script>

<template>
    <Head :title="t('Theme 3 settings')" />
    <PageHeader title="Theme 3 settings" subtitle="Name, logo, contact and section switches for Design 3. Menu, slider, notices and links are edited from the menu beside this page.">
        <template #actions>
            <button type="submit" form="theme-three" class="btn btn-primary" :disabled="form.processing">
                <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" /><Save v-else class="size-[18px]" /> সেভ
            </button>
        </template>
    </PageHeader>

    <form id="theme-three" class="card grid gap-4 p-5 sm:grid-cols-2" @submit.prevent="save">
        <FormField label="প্রতিষ্ঠানের নাম" :error="form.errors.t3_name">
            <input v-model="form.t3_name" class="input" maxlength="190">
        </FormField>
        <FormField label="ইআইআইএন" :error="form.errors.t3_eiin">
            <input v-model="form.t3_eiin" class="input" maxlength="80">
        </FormField>
        <FormField label="কলেজ কোড" :error="form.errors.t3_college_code">
            <input v-model="form.t3_college_code" class="input" maxlength="80">
        </FormField>
        <FormField label="ফোন" :error="form.errors.t3_phone">
            <input v-model="form.t3_phone" class="input" maxlength="40">
        </FormField>
        <FormField class="sm:col-span-2" label="ঠিকানা" :error="form.errors.t3_address">
            <textarea v-model="form.t3_address" class="input" rows="2" maxlength="300" />
        </FormField>
        <FormField label="ইমেইল" :error="form.errors.t3_email">
            <input v-model="form.t3_email" class="input" maxlength="160">
        </FormField>
        <FormField label="লোগো" :error="form.errors.t3_logo" hint="নামের পাশের ফেভআইকন। খালি থাকলে সাইটের ফেভআইকন দেখায়।">
            <img v-if="values.logo_url && !form.remove_logo" :src="values.logo_url" alt="" class="mb-2 h-16 w-16 rounded-lg border border-slate-200 bg-white object-contain">
            <input type="file" accept="image/*" class="input" @change="form.t3_logo = $event.target.files?.[0] || null">
            <label v-if="values.logo_custom" class="mt-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_logo" type="checkbox"> আপলোড করা লোগো সরিয়ে ফেভআইকন ফিরিয়ে দিন
            </label>
        </FormField>
        <FormField class="sm:col-span-2" label="বিদ্যালয় পরিচিতি শিরোনাম" :error="form.errors.t3_intro_title" hint="হোমপেজের মাঝের সবুজ বক্স। খালি থাকলে থিম ৩ পেজের পরিচিতি পেজ দেখায়।">
            <input v-model="form.t3_intro_title" class="input" maxlength="190" placeholder="বিদ্যালয় পরিচিতি ও ইতিহাস">
        </FormField>
        <FormField class="sm:col-span-2" label="পরিচিতির ছবি" :error="form.errors.t3_intro_image">
            <img v-if="values.intro_image_url && !form.remove_intro_image" :src="values.intro_image_url" alt="" class="mb-2 max-h-40 w-full rounded-lg border border-slate-200 bg-white object-cover">
            <input type="file" accept="image/*" class="input" @change="form.t3_intro_image = $event.target.files?.[0] || null">
            <label v-if="values.intro_image_url" class="mt-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_intro_image" type="checkbox"> ছবি সরিয়ে দিন
            </label>
        </FormField>
        <FormField class="sm:col-span-2" label="দান ব্যানার" :error="form.errors.t3_donate_banner" hint="হোমপেজের ইমেজ ব্যানার। ক্লিক করলে দানের পপআপ খোলে।">
            <img v-if="values.donate_banner_url && !form.remove_donate_banner" :src="values.donate_banner_url" alt="" class="mb-2 max-h-28 w-full rounded-lg border border-slate-200 bg-white object-cover">
            <input type="file" accept="image/*" class="input" @change="form.t3_donate_banner = $event.target.files?.[0] || null">
            <label v-if="values.donate_banner_url" class="mt-2 flex items-center gap-2 text-sm">
                <input v-model="form.remove_donate_banner" type="checkbox"> ব্যানার সরিয়ে ডিফল্ট ছবি ফিরিয়ে দিন
            </label>
        </FormField>
        <FormField class="sm:col-span-2" label="পরিচিতির লেখা" :error="form.errors.t3_intro_body">
            <textarea v-model="form.t3_intro_body" class="input" rows="5" maxlength="5000" placeholder="খালি থাকলে থিম ৩ পেজের লেখা দেখায়" />
        </FormField>
        <FormField label="ইভেন্ট শিরোনাম" :error="form.errors.t3_title_events">
            <input v-model="form.t3_title_events" class="input" maxlength="120">
        </FormField>
        <FormField label="গুরুত্বপূর্ণ লিংক শিরোনাম" :error="form.errors.t3_title_important_links">
            <input v-model="form.t3_title_important_links" class="input" maxlength="120">
        </FormField>
        <FormField label="ইউটিউব শিরোনাম" :error="form.errors.t3_youtube_title">
            <input v-model="form.t3_youtube_title" class="input" maxlength="120">
        </FormField>
        <FormField label="ইউটিউব বাটন" :error="form.errors.t3_youtube_button">
            <input v-model="form.t3_youtube_button" class="input" maxlength="80">
        </FormField>
        <FormField label="চ্যানেল বাটন" :error="form.errors.t3_youtube_visit">
            <input v-model="form.t3_youtube_visit" class="input" maxlength="80">
        </FormField>
        <FormField class="sm:col-span-2" label="ইউটিউব চ্যানেল" :error="form.errors.t3_youtube_url">
            <input v-model="form.t3_youtube_url" class="input" maxlength="300">
        </FormField>
        <FormField class="sm:col-span-2" label="ইউটিউব ভিডিও লিংক" :error="form.errors.t3_youtube_video">
            <input v-model="form.t3_youtube_video" class="input" maxlength="300">
        </FormField>
        <FormField label="ফুটার মেনু ১" :error="form.errors.t3_footer_menu1_title">
            <input v-model="form.t3_footer_menu1_title" class="input" maxlength="120">
        </FormField>
        <FormField label="ফুটার মেনু ২" :error="form.errors.t3_footer_menu2_title">
            <input v-model="form.t3_footer_menu2_title" class="input" maxlength="120">
        </FormField>
        <FormField label="ফুটার ঠিকানা শিরোনাম" :error="form.errors.t3_footer_contact_title">
            <input v-model="form.t3_footer_contact_title" class="input" maxlength="120">
        </FormField>
        <div class="grid content-start gap-3">
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>বিজ্ঞপ্তি বার</span><ToggleSwitch v-model="form.t3_show_ticker" label="বিজ্ঞপ্তি বার" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>স্লাইডার</span><ToggleSwitch v-model="form.t3_show_slider" label="স্লাইডার" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>বাণী</span><ToggleSwitch v-model="form.t3_show_messages" label="বাণী" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>ইভেন্ট</span><ToggleSwitch v-model="form.t3_show_events" label="ইভেন্ট" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>ইউটিউব</span><ToggleSwitch v-model="form.t3_show_youtube" label="ইউটিউব" /></div>
            <div class="flex items-center justify-between rounded-xl border border-slate-100 px-4 py-3"><span>লগইন মেনু</span><ToggleSwitch v-model="form.t3_show_logins" label="লগইন মেনু" /></div>
        </div>
    </form>
</template>
