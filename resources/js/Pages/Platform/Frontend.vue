<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import PlatformLayout from '../../Layouts/PlatformLayout.vue';

defineOptions({ layout: PlatformLayout });

const props = defineProps({ content: { type: Object, required: true } });

const form = useForm({
    content: JSON.parse(JSON.stringify(props.content)),
    logo: null,
    remove_logo: false,
    favicon: null,
    remove_favicon: false,
    hero: null,
    remove_hero: false,
});

function add(list, item) { form.content[list].push(item); }
function remove(list, i) { form.content[list].splice(i, 1); }
function pickLogo(event) {
    form.logo = event.target.files?.[0] || null;
    form.remove_logo = false;
}
function pickFavicon(event) {
    form.favicon = event.target.files?.[0] || null;
    form.remove_favicon = false;
}
function pickHero(event) {
    form.hero = event.target.files?.[0] || null;
    form.remove_hero = false;
}
function save() {
    form.post('/platform/frontend', { forceFormData: true });
}
</script>

<template>
    <Head title="SaaS frontend" />
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-black">SaaS frontend</h1>
            <p class="text-sm text-slate-500">হোম, মেনু, ফিচার, মডিউল, FAQ, ফুটার — সব এখান থেকে। প্যাকেজের দাম Packages থেকে।</p>
        </div>
        <div class="flex gap-2">
            <Link href="/" class="rounded-lg border px-3 py-2 text-sm font-semibold" target="_blank">সাইট দেখুন</Link>
            <button type="button" class="rounded-lg bg-violet-700 px-4 py-2 text-sm font-bold text-white" :disabled="form.processing" @click="save">সেভ</button>
        </div>
    </div>

    <form class="space-y-6" @submit.prevent="save">
        <p v-if="Object.keys(form.errors).length" class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-700">লোগো বা ফ্যাভআইকন সেভ হয়নি। PNG, JPG বা WebP দিন। ফ্যাভআইকন সর্বোচ্চ ৫১২ KB, লোগো ২ MB।</p>
        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">ব্র্যান্ড</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <label class="text-sm">নাম<input v-model="form.content.brand_name" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
                <label class="text-sm">ট্যাগলাইন<input v-model="form.content.brand_tagline" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
                <label class="text-sm sm:col-span-2">
                    লোগো
                    <div class="mt-2 flex flex-wrap items-center gap-4">
                        <img v-if="form.content.logo_url && !form.remove_logo" :src="form.content.logo_url" alt="" class="h-14 w-14 rounded-xl border object-contain bg-white">
                        <span v-else class="flex h-14 w-14 items-center justify-center rounded-xl bg-violet-100 text-xs text-violet-700">লোগো নেই</span>
                        <div>
                            <input type="file" accept="image/png,image/jpeg,image/webp" class="text-sm" @change="pickLogo">
                            <p class="mt-1 text-xs text-slate-500">PNG, JPG বা WebP — সর্বোচ্চ ২ MB। সাইডবার, হেডার ও ফুটারে বসবে।</p>
                            <label v-if="form.content.logo_url" class="mt-2 flex items-center gap-2 text-xs text-rose-600">
                                <input v-model="form.remove_logo" type="checkbox"> লোগো সরিয়ে ডিফল্ট আইকন রাখুন
                            </label>
                            <p v-if="form.errors.logo" class="mt-1 text-xs text-rose-600">{{ form.errors.logo }}</p>
                        </div>
                    </div>
                </label>
                <label class="text-sm sm:col-span-2">
                    ফ্যাভআইকন
                    <div class="mt-2 flex flex-wrap items-center gap-4">
                        <img v-if="form.content.favicon_url && !form.remove_favicon" :src="form.content.favicon_url" alt="" class="h-10 w-10 rounded-lg border object-contain bg-white">
                        <span v-else class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-100 text-[10px] text-slate-500">নেই</span>
                        <div>
                            <input type="file" accept="image/png,image/jpeg,image/webp,image/x-icon,.ico" class="text-sm" @change="pickFavicon">
                            <p class="mt-1 text-xs text-slate-500">ব্রাউজার ট্যাবের ছোট আইকন। PNG, JPG, WebP বা ICO — সর্বোচ্চ ৫১২ KB।</p>
                            <label v-if="form.content.favicon_url" class="mt-2 flex items-center gap-2 text-xs text-rose-600">
                                <input v-model="form.remove_favicon" type="checkbox"> ফ্যাভআইকন সরিয়ে দিন
                            </label>
                            <p v-if="form.errors.favicon" class="mt-1 text-xs text-rose-600">{{ form.errors.favicon }}</p>
                        </div>
                    </div>
                </label>
                <label class="text-sm">লগইন লেবেল<input v-model="form.content.login_label" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
                <label class="text-sm">লগইন লিংক<input v-model="form.content.login_href" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
                <label class="text-sm">রেজিস্ট্রেশন লেবেল<input v-model="form.content.register_label" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
                <label class="text-sm">রেজিস্ট্রেশন লিংক<input v-model="form.content.register_href" class="mt-1 w-full rounded-lg border px-3 py-2"></label>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between"><h2 class="font-bold">মেনু</h2><button type="button" class="text-sm font-bold text-violet-700" @click="add('nav', { label: '', href: '/' })">+ যোগ</button></div>
            <div v-for="(row, i) in form.content.nav" :key="i" class="mt-2 grid grid-cols-[1fr_1fr_auto] gap-2">
                <input v-model="row.label" placeholder="লেবেল" class="rounded-lg border px-3 py-2">
                <input v-model="row.href" placeholder="/features" class="rounded-lg border px-3 py-2">
                <button type="button" class="text-rose-600" @click="remove('nav', i)">মুছুন</button>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">হিরো</h2>
            <div class="mt-3 grid gap-3">
                <input v-model="form.content.hero_badge" class="rounded-lg border px-3 py-2" placeholder="ব্যাজ">
                <input v-model="form.content.hero_title" class="rounded-lg border px-3 py-2" placeholder="শিরোনাম">
                <textarea v-model="form.content.hero_text" rows="3" class="rounded-lg border px-3 py-2" />
                <div class="grid gap-3 sm:grid-cols-2">
                    <input v-model="form.content.hero_primary_label" class="rounded-lg border px-3 py-2" placeholder="প্রাইমারি বাটন">
                    <input v-model="form.content.hero_primary_href" class="rounded-lg border px-3 py-2" placeholder="লিংক">
                    <input v-model="form.content.hero_secondary_label" class="rounded-lg border px-3 py-2" placeholder="সেকেন্ডারি বাটন">
                    <input v-model="form.content.hero_secondary_href" class="rounded-lg border px-3 py-2" placeholder="লিংক">
                </div>
            </div>
            <label class="mt-4 block text-sm">
                হিরো ছবি
                <div class="mt-2 flex flex-wrap items-center gap-4">
                    <img v-if="form.content.hero_image_url && !form.remove_hero" :src="form.content.hero_image_url" alt="" class="h-24 w-40 rounded-xl border object-cover">
                    <input type="file" accept="image/png,image/jpeg,image/webp" class="text-sm" @change="pickHero">
                </div>
                <p class="mt-1 text-xs text-slate-500">হোমপেজের ডান পাশের ছবি। PNG, JPG বা WebP — সর্বোচ্চ ৪ MB।</p>
                <label v-if="form.content.hero_image_url" class="mt-2 flex items-center gap-2 text-xs text-rose-600">
                    <input v-model="form.remove_hero" type="checkbox"> ডিফল্ট স্কুল ছবিতে ফিরে যান
                </label>
                <p v-if="form.errors.hero" class="mt-1 text-xs text-rose-600">{{ form.errors.hero }}</p>
            </label>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">ফিচার (হোম)</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <input v-model="form.content.features_eyebrow" class="rounded-lg border px-3 py-2">
                <input v-model="form.content.features_title" class="rounded-lg border px-3 py-2">
            </div>
            <button type="button" class="mt-3 text-sm font-bold text-violet-700" @click="add('features', { title: '', text: '' })">+ ফিচার</button>
            <div v-for="(row, i) in form.content.features" :key="i" class="mt-2 grid gap-2 sm:grid-cols-[1fr_2fr_auto]">
                <input v-model="row.title" class="rounded-lg border px-3 py-2">
                <input v-model="row.text" class="rounded-lg border px-3 py-2">
                <button type="button" class="text-rose-600" @click="remove('features', i)">মুছুন</button>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">মডিউল</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <input v-model="form.content.modules_eyebrow" class="rounded-lg border px-3 py-2">
                <input v-model="form.content.modules_title" class="rounded-lg border px-3 py-2">
            </div>
            <button type="button" class="mt-3 text-sm font-bold text-violet-700" @click="add('modules', '')">+ মডিউল</button>
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                <div v-for="(m, i) in form.content.modules" :key="i" class="flex gap-2">
                    <input v-model="form.content.modules[i]" class="w-full rounded-lg border px-3 py-2">
                    <button type="button" class="text-rose-600" @click="remove('modules', i)">×</button>
                </div>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">ধাপ</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <input v-model="form.content.steps_eyebrow" class="rounded-lg border px-3 py-2">
                <input v-model="form.content.steps_title" class="rounded-lg border px-3 py-2">
            </div>
            <button type="button" class="mt-3 text-sm font-bold text-violet-700" @click="add('steps', { num: '', title: '', text: '' })">+ ধাপ</button>
            <div v-for="(row, i) in form.content.steps" :key="i" class="mt-2 grid gap-2 sm:grid-cols-[80px_1fr_2fr_auto]">
                <input v-model="row.num" class="rounded-lg border px-3 py-2">
                <input v-model="row.title" class="rounded-lg border px-3 py-2">
                <input v-model="row.text" class="rounded-lg border px-3 py-2">
                <button type="button" class="text-rose-600" @click="remove('steps', i)">মুছুন</button>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">ওয়েবসাইট ডেমো</h2>
            <p class="text-xs text-slate-500">হোমপেজে চারটি ডিজাইনের লাইভ প্রিভিউ। লিংক সাধারণত /demo/1 … /demo/4।</p>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <input v-model="form.content.demos_eyebrow" class="rounded-lg border px-3 py-2" placeholder="আইব্রো">
                <input v-model="form.content.demos_title" class="rounded-lg border px-3 py-2" placeholder="শিরোনাম">
                <input v-model="form.content.demos_preview_label" class="rounded-lg border px-3 py-2" placeholder="প্রিভিউ বাটন">
            </div>
            <button type="button" class="mt-3 text-sm font-bold text-violet-700" @click="add('demos', { theme: '', title: '', text: '', image: '', href: '' })">+ ডেমো</button>
            <div v-for="(row, i) in (form.content.demos || [])" :key="i" class="mt-2 grid gap-2 sm:grid-cols-[70px_1fr_1fr_1fr_1fr_auto]">
                <input v-model="row.theme" class="rounded-lg border px-3 py-2" placeholder="1">
                <input v-model="row.title" class="rounded-lg border px-3 py-2" placeholder="নাম">
                <input v-model="row.text" class="rounded-lg border px-3 py-2" placeholder="বর্ণনা">
                <input v-model="row.image" class="rounded-lg border px-3 py-2" placeholder="ছবি URL">
                <input v-model="row.href" class="rounded-lg border px-3 py-2" placeholder="/demo/1">
                <button type="button" class="text-rose-600" @click="remove('demos', i)">মুছুন</button>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">প্রাইসিং টেক্সট</h2>
            <p class="text-xs text-slate-500">দাম ও প্ল্যান Packages মেনু থেকে।</p>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <input v-model="form.content.pricing_eyebrow" class="rounded-lg border px-3 py-2" placeholder="হোম আইব্রো">
                <input v-model="form.content.pricing_title" class="rounded-lg border px-3 py-2" placeholder="হোম শিরোনাম">
                <input v-model="form.content.pricing_page_title" class="rounded-lg border px-3 py-2" placeholder="প্রাইসিং পেজ শিরোনাম">
                <input v-model="form.content.buy_label" class="rounded-lg border px-3 py-2" placeholder="কিনুন বাটন">
                <input v-model="form.content.pricing_page_text" class="rounded-lg border px-3 py-2 sm:col-span-2" placeholder="প্রাইসিং পেজ বর্ণনা">
                <input v-model="form.content.pricing_empty" class="rounded-lg border px-3 py-2" placeholder="খালি অবস্থা">
                <input v-model="form.content.pricing_more_label" class="rounded-lg border px-3 py-2" placeholder="আরও লিংক">
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">FAQ</h2>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <input v-model="form.content.faq_eyebrow" class="rounded-lg border px-3 py-2">
                <input v-model="form.content.faq_title" class="rounded-lg border px-3 py-2">
            </div>
            <button type="button" class="mt-3 text-sm font-bold text-violet-700" @click="add('faqs', { q: '', a: '' })">+ প্রশ্ন</button>
            <div v-for="(row, i) in form.content.faqs" :key="i" class="mt-2 grid gap-2">
                <div class="flex gap-2">
                    <input v-model="row.q" class="w-full rounded-lg border px-3 py-2" placeholder="প্রশ্ন">
                    <button type="button" class="text-rose-600" @click="remove('faqs', i)">মুছুন</button>
                </div>
                <textarea v-model="row.a" rows="2" class="rounded-lg border px-3 py-2" placeholder="উত্তর" />
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">কল টু অ্যাকশন</h2>
            <div class="mt-3 grid gap-3">
                <input v-model="form.content.cta_title" class="rounded-lg border px-3 py-2">
                <textarea v-model="form.content.cta_text" rows="2" class="rounded-lg border px-3 py-2" />
                <div class="grid gap-3 sm:grid-cols-2">
                    <input v-model="form.content.cta_label" class="rounded-lg border px-3 py-2">
                    <input v-model="form.content.cta_href" class="rounded-lg border px-3 py-2">
                </div>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">ফুটার</h2>
            <div class="mt-3 grid gap-3">
                <textarea v-model="form.content.footer_about" rows="2" class="rounded-lg border px-3 py-2" />
                <div class="grid gap-3 sm:grid-cols-2">
                    <input v-model="form.content.footer_email" class="rounded-lg border px-3 py-2" placeholder="ইমেইল">
                    <input v-model="form.content.footer_phone" class="rounded-lg border px-3 py-2" placeholder="ফোন">
                </div>
                <input v-model="form.content.footer_copyright" class="rounded-lg border px-3 py-2" placeholder="কপিরাইট — {year} বসবে">
            </div>
            <div class="mt-4 flex justify-between"><h3 class="font-semibold">ফুটার লিংক</h3><button type="button" class="text-sm font-bold text-violet-700" @click="add('footer_links', { label: '', href: '/' })">+ যোগ</button></div>
            <div v-for="(row, i) in form.content.footer_links" :key="'fl'+i" class="mt-2 grid grid-cols-[1fr_1fr_auto] gap-2">
                <input v-model="row.label" class="rounded-lg border px-3 py-2"><input v-model="row.href" class="rounded-lg border px-3 py-2"><button type="button" class="text-rose-600" @click="remove('footer_links', i)">মুছুন</button>
            </div>
            <div class="mt-4 flex justify-between"><h3 class="font-semibold">অ্যাকাউন্ট লিংক</h3><button type="button" class="text-sm font-bold text-violet-700" @click="add('footer_account', { label: '', href: '/' })">+ যোগ</button></div>
            <div v-for="(row, i) in form.content.footer_account" :key="'fa'+i" class="mt-2 grid grid-cols-[1fr_1fr_auto] gap-2">
                <input v-model="row.label" class="rounded-lg border px-3 py-2"><input v-model="row.href" class="rounded-lg border px-3 py-2"><button type="button" class="text-rose-600" @click="remove('footer_account', i)">মুছুন</button>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">ফিচার পেজ</h2>
            <input v-model="form.content.features_page_title" class="mt-3 w-full rounded-lg border px-3 py-2">
            <button type="button" class="mt-3 text-sm font-bold text-violet-700" @click="add('feature_page_items', { title: '', text: '' })">+ আইটেম</button>
            <div v-for="(row, i) in form.content.feature_page_items" :key="i" class="mt-2 grid gap-2 sm:grid-cols-[1fr_2fr_auto]">
                <input v-model="row.title" class="rounded-lg border px-3 py-2">
                <input v-model="row.text" class="rounded-lg border px-3 py-2">
                <button type="button" class="text-rose-600" @click="remove('feature_page_items', i)">মুছুন</button>
            </div>
        </section>

        <section class="rounded-2xl bg-white p-5 shadow-sm">
            <h2 class="font-bold">যোগাযোগ পেজ</h2>
            <input v-model="form.content.contact_title" class="mt-3 w-full rounded-lg border px-3 py-2">
            <textarea v-model="form.content.contact_body" rows="3" class="mt-3 w-full rounded-lg border px-3 py-2" />
        </section>

        <button type="submit" class="rounded-lg bg-violet-700 px-5 py-2.5 font-bold text-white" :disabled="form.processing">সেভ করুন</button>
    </form>
</template>
