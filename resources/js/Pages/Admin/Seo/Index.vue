<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ExternalLink, Image as ImageIcon, LoaderCircle, Save, Search } from 'lucide-vue-next';
import FormField from '../../../Components/FormField.vue';
import PageHeader from '../../../Components/PageHeader.vue';
import { useAdminLang } from '../../../Utils/adminLang';

const props = defineProps({
    pages: { type: Array, required: true },
    sitemap_url: { type: String, required: true },
    sitemap_count: { type: Number, required: true },
    google_verification: { type: String, default: '' },
});

const { t } = useAdminLang();
const query = ref('');
const current = ref(props.pages[0]?.path || '/');
const selected = computed(() => props.pages.find((page) => page.path === current.value) || props.pages[0]);
const filtered = computed(() => {
    const q = query.value.trim().toLowerCase();
    if (!q) return props.pages;
    return props.pages.filter((page) => t(page.label).toLowerCase().includes(q) || page.path.toLowerCase().includes(q));
});
const host = computed(() => {
    try {
        return new URL(props.sitemap_url).host;
    } catch {
        return props.sitemap_url;
    }
});

const form = useForm({
    path: '',
    meta_title: '',
    meta_description: '',
    meta_keywords: '',
    og_title: '',
    og_description: '',
    og_image: null,
    remove_image: false,
});

const previewUrl = ref('');

function fill(page) {
    form.path = page?.path || '';
    form.meta_title = page?.meta_title || '';
    form.meta_description = page?.meta_description || '';
    form.meta_keywords = page?.meta_keywords || '';
    form.og_title = page?.og_title || '';
    form.og_description = page?.og_description || '';
    form.og_image = null;
    form.remove_image = false;
    previewUrl.value = '';
    form.clearErrors();
}

watch(selected, (page) => fill(page), { immediate: true });

function onImage(event) {
    const file = event.target.files?.[0] || null;
    form.og_image = file;
    form.remove_image = false;
    previewUrl.value = file ? URL.createObjectURL(file) : '';
}

const shownImage = computed(() => {
    if (form.remove_image) return '';
    return previewUrl.value || selected.value?.og_image_url || '';
});

const sitemap = useForm({});
const verify = useForm({ google_verification: props.google_verification || '' });

function save() {
    form.post('/seo', { forceFormData: true, preserveScroll: true });
}

function filled(page) {
    return Boolean(page.meta_title || page.meta_description || page.og_image_url);
}
</script>

<template>
    <Head :title="t('SEO')" />
    <PageHeader title="SEO" subtitle="Meta title, description, keywords and share preview for each public page.">
        <template #actions>
            <a :href="sitemap_url" target="_blank" rel="noopener" class="btn btn-secondary"><ExternalLink class="size-[18px]" /> {{ t('Sitemap') }}</a>
            <button type="button" class="btn btn-primary" :disabled="sitemap.processing" @click="sitemap.post('/seo/sitemap', { preserveScroll: true })">
                <LoaderCircle v-if="sitemap.processing" class="size-[18px] animate-spin" />
                {{ t('Create sitemap') }}
            </button>
        </template>
    </PageHeader>

    <form class="card verify" @submit.prevent="verify.post('/seo/verification', { preserveScroll: true })">
        <div>
            <h2>{{ t('Search Console verification') }}</h2>
            <p>Google Search Console-এ HTML tag বেছে নিন। <code>content="..."</code>-এর ভিতরের কোড, অথবা পুরো মেটা ট্যাগ এখানে বসান। সেভের পর Search Console-এ Verify চাপুন। তারপর সাইটম্যাপ হিসেবে {{ sitemap_url }} জমা দিন।</p>
        </div>
        <label>
            <input v-model="verify.google_verification" class="input" maxlength="500" placeholder="google-site-verification code">
            <button type="submit" class="btn btn-primary" :disabled="verify.processing">
                <LoaderCircle v-if="verify.processing" class="size-[18px] animate-spin" />
                {{ t('Save verification') }}
            </button>
        </label>
    </form>

    <div class="seo">
        <aside class="card list">
            <div class="find">
                <Search class="size-4" />
                <input v-model="query" type="search" :placeholder="t('Search')">
            </div>
            <p class="count">{{ sitemap_count }} {{ t('Sitemap') }}</p>
            <button
                v-for="page in filtered"
                :key="page.path"
                type="button"
                class="page"
                :class="{ on: page.path === current }"
                @click="current = page.path"
            >
                <img v-if="page.og_image_url" :src="page.og_image_url" alt="">
                <span v-else class="ph"><ImageIcon class="size-4" /></span>
                <span class="who">
                    <strong>{{ t(page.label) }}</strong>
                    <small>{{ page.path }}</small>
                </span>
                <i v-if="filled(page)" class="dot" />
            </button>
        </aside>

        <form v-if="selected" class="editor" @submit.prevent="save">
            <section class="card fields">
                <header>
                    <div>
                        <h2>{{ t(selected.label) }}</h2>
                        <p>{{ selected.path }}</p>
                    </div>
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        <LoaderCircle v-if="form.processing" class="size-[18px] animate-spin" />
                        <Save v-else class="size-[18px]" />
                        {{ t('Save SEO') }}
                    </button>
                </header>

                <div class="grid">
                    <FormField :label="t('Meta title')" :error="form.errors.meta_title" :hint="`${form.meta_title.length}/180`">
                        <input v-model="form.meta_title" class="input" maxlength="180">
                    </FormField>
                    <FormField :label="t('OG title')" :error="form.errors.og_title" :hint="`${form.og_title.length}/180`">
                        <input v-model="form.og_title" class="input" maxlength="180">
                    </FormField>
                    <FormField :label="t('Meta description')" :error="form.errors.meta_description" :hint="`${form.meta_description.length}/500`">
                        <textarea v-model="form.meta_description" class="input" rows="4" maxlength="500" />
                    </FormField>
                    <FormField :label="t('OG description')" :error="form.errors.og_description" :hint="`${form.og_description.length}/500`">
                        <textarea v-model="form.og_description" class="input" rows="4" maxlength="500" />
                    </FormField>
                </div>
                <FormField :label="t('Meta keywords')" :error="form.errors.meta_keywords">
                    <input v-model="form.meta_keywords" class="input" maxlength="500">
                </FormField>
                <p class="note">খালি রাখলে পাতার নিজের নাম ও লেখা ব্যবহার হবে। শিরোনামে {title} লিখলে সেখানে পাতার নাম বসবে।</p>
            </section>

            <aside class="card preview">
                <p class="eyebrow">{{ t('OG image') }}</p>
                <div class="shot">
                    <img v-if="shownImage" :src="shownImage" alt="">
                    <span v-else><ImageIcon class="size-6" /></span>
                </div>
                <div class="share">
                    <strong>{{ form.og_title || form.meta_title || t(selected.label) }}</strong>
                    <em>{{ form.og_description || form.meta_description || t('Meta description') }}</em>
                    <small>{{ host }}</small>
                </div>
                <label class="file">
                    <input type="file" accept="image/*" @change="onImage">
                    ছবি বদলান
                </label>
                <label v-if="selected.og_image_url" class="remove">
                    <input v-model="form.remove_image" type="checkbox">
                    ছবি সরিয়ে দিন
                </label>
            </aside>
        </form>
    </div>
</template>

<style scoped>
.verify {
    display: grid;
    gap: 12px;
    margin-bottom: 16px;
    padding: 16px 18px;
}
.verify h2 { margin: 0; font-size: 16px; color: #06382c; }
.verify p { margin: 4px 0 0; color: #5d6b66; font-size: 13px; line-height: 1.5; }
.verify code { color: #06382c; }
.verify label { display: flex; gap: 10px; align-items: center; }
.verify .input { flex: 1; }
.seo {
    display: grid;
    grid-template-columns: 300px minmax(0, 1fr);
    gap: 16px;
    align-items: start;
}
.list {
    max-height: calc(100dvh - 8.5rem);
    overflow: auto;
    padding: 12px;
}
.find {
    position: sticky;
    top: 0;
    z-index: 1;
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
    padding: 8px 10px;
    border: 1px solid #d7e3db;
    border-radius: 12px;
    background: #fff;
    color: #5d6b66;
}
.find input {
    width: 100%;
    border: 0;
    outline: none;
    background: transparent;
    font-size: 14px;
}
.count { margin: 0 4px 8px; color: #5d6b66; font-size: 12px; }
.page {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    margin-bottom: 4px;
    padding: 8px;
    border: 0;
    border-radius: 12px;
    background: transparent;
    text-align: left;
    cursor: pointer;
}
.page:hover { background: #f4faf7; }
.page.on { background: #006a4e; color: #fff; }
.page img, .ph {
    width: 52px;
    height: 36px;
    flex: none;
    border-radius: 8px;
    object-fit: cover;
    background: #e7f2ec;
}
.ph { display: grid; place-items: center; color: #006a4e; }
.page.on .ph { background: rgba(255,255,255,.16); color: #fff; }
.who { min-width: 0; display: grid; }
.who strong { font-size: 13px; }
.who small { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; opacity: .75; font-size: 11px; }
.dot { width: 8px; height: 8px; margin-left: auto; border-radius: 50%; background: #006a4e; }
.page.on .dot { background: #fff; }
.editor {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 320px;
    gap: 16px;
    align-items: start;
}
.fields { padding: 18px; }
.fields header {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    align-items: center;
    margin-bottom: 16px;
}
.fields h2 { margin: 0; font-size: 18px; color: #06382c; }
.fields header p { margin: 2px 0 0; color: #5d6b66; font-size: 12px; }
.grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
.note { margin: 12px 0 0; color: #5d6b66; font-size: 12px; }
.preview { overflow: hidden; }
.eyebrow { margin: 14px 14px 8px; color: #006a4e; font-size: 12px; font-weight: 700; }
.shot {
    margin: 0 14px;
    aspect-ratio: 1.91 / 1;
    overflow: hidden;
    border-radius: 14px;
    background: #06382c;
    display: grid;
    place-items: center;
    color: #fff;
}
.shot img { width: 100%; height: 100%; object-fit: cover; }
.share { padding: 12px 14px 4px; }
.share strong, .share em, .share small { display: block; }
.share strong { color: #06382c; font-size: 15px; }
.share em {
    margin-top: 4px;
    color: #5d6b66;
    font-style: normal;
    font-size: 13px;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.share small { margin-top: 8px; color: #8a978f; font-size: 12px; text-transform: uppercase; }
.file, .remove { display: flex; align-items: center; gap: 8px; margin: 12px 14px; font-size: 13px; color: #06382c; }
.file {
    justify-content: center;
    padding: 10px;
    border: 1px dashed #9dc7b6;
    border-radius: 12px;
    cursor: pointer;
}
.file input { display: none; }
@media (max-width: 1100px) {
    .seo, .editor, .grid { grid-template-columns: 1fr; }
    .list { max-height: 320px; }
}
</style>
