<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import { useAdminLang } from '../../../Utils/adminLang';

const props = defineProps({ theme: { type: String, required: true } });
const { t } = useAdminLang();
const form = useForm({ theme: props.theme });
const pending = ref('');

function choose(theme, key) {
    if (form.processing || theme === props.theme) return;
    pending.value = key;
    form.theme = theme;
    form.post('/website/theme', { preserveScroll: true, onFinish: () => { pending.value = ''; } });
}
</script>

<template>
    <Head :title="t('Frontend theme')" />
    <PageHeader title="Frontend theme" subtitle="Design 1–4 are separate frontend options. Activate one at a time." />

    <div class="grid items-start gap-4 lg:grid-cols-2 xl:grid-cols-4">
        <article class="card pick" :class="{ on: theme === '1' }">
            <span class="preview shot">
                <img src="/site/images/theme-previews/design-1.png?v=2" alt="ডিজাইন ১">
            </span>
            <span class="meta">
                <strong>{{ t('Design 1') }}</strong>
                <small>বর্তমান ফ্রন্টএন্ড। মেনু, স্লাইডার, রং ও সেকশন আগের মতোই।</small>
            </span>
            <span class="actions">
                <button type="button" class="state on" :class="{ current: theme === '1' }" :disabled="form.processing" @click="choose('1', '1-on')">
                    <LoaderCircle v-if="pending === '1-on'" class="size-4 animate-spin" />
                    {{ theme === '1' ? t('Activated') : t('Active') }}
                </button>
                <button v-if="theme === '1'" type="button" class="state off" :disabled="form.processing" @click="choose('2', '1-off')">
                    <LoaderCircle v-if="pending === '1-off'" class="size-4 animate-spin" />
                    {{ t('Inactive') }}
                </button>
            </span>
        </article>

        <article class="card pick" :class="{ on: theme === '2' }">
            <span class="preview shot">
                <img src="/site/images/theme-previews/design-2.png?v=20261030" alt="ডিজাইন ২">
            </span>
            <span class="meta">
                <strong>{{ t('Design 2') }}</strong>
                <small>আলাদা হেডার, হিরো ও কার্ড লেআউট। এর সেটিং ডিজাইন ১ থেকে আলাদা।</small>
            </span>
            <span class="actions">
                <button type="button" class="state on" :class="{ current: theme === '2' }" :disabled="form.processing" @click="choose('2', '2-on')">
                    <LoaderCircle v-if="pending === '2-on'" class="size-4 animate-spin" />
                    {{ theme === '2' ? t('Activated') : t('Active') }}
                </button>
                <button v-if="theme === '2'" type="button" class="state off" :disabled="form.processing" @click="choose('1', '2-off')">
                    <LoaderCircle v-if="pending === '2-off'" class="size-4 animate-spin" />
                    {{ t('Inactive') }}
                </button>
            </span>
        </article>

        <article class="card pick" :class="{ on: theme === '3' }">
            <span class="preview shot">
                <img src="/site/images/theme-previews/design-3.png?v=20261030" alt="ডিজাইন ৩">
            </span>
            <span class="meta">
                <strong>{{ t('Design 3') }}</strong>
                <small>শিক্ষালয় ডিজাইন। স্কুলের মেনু, নোটিশ, স্লাইডার ও সেটিংস থেকে চলে।</small>
            </span>
            <span class="actions">
                <button type="button" class="state on" :class="{ current: theme === '3' }" :disabled="form.processing" @click="choose('3', '3-on')">
                    <LoaderCircle v-if="pending === '3-on'" class="size-4 animate-spin" />
                    {{ theme === '3' ? t('Activated') : t('Active') }}
                </button>
                <button v-if="theme === '3'" type="button" class="state off" :disabled="form.processing" @click="choose('1', '3-off')">
                    <LoaderCircle v-if="pending === '3-off'" class="size-4 animate-spin" />
                    {{ t('Inactive') }}
                </button>
            </span>
        </article>

        <article class="card pick" :class="{ on: theme === '4' }">
            <span class="preview shot">
                <img src="/site/images/theme-previews/design-4.png?v=20261030b" alt="ডিজাইন ৪">
            </span>
            <span class="meta">
                <strong>{{ t('Design 4') }}</strong>
                <small>Elite Design (school2)। আলাদা মেনু, স্লাইডার, বক্স ও ফুটার।</small>
            </span>
            <span class="actions">
                <button type="button" class="state on" :class="{ current: theme === '4' }" :disabled="form.processing" @click="choose('4', '4-on')">
                    <LoaderCircle v-if="pending === '4-on'" class="size-4 animate-spin" />
                    {{ theme === '4' ? t('Activated') : t('Active') }}
                </button>
                <button v-if="theme === '4'" type="button" class="state off" :disabled="form.processing" @click="choose('1', '4-off')">
                    <LoaderCircle v-if="pending === '4-off'" class="size-4 animate-spin" />
                    {{ t('Inactive') }}
                </button>
            </span>
        </article>
    </div>
</template>

<style scoped>
.pick {
    display: grid;
    gap: 14px;
    padding: 16px;
    text-align: left;
    border: 2px solid transparent;
}
.pick.on { border-color: #006a4e; }
.preview {
    display: block;
    border-radius: 14px;
    overflow: hidden;
    background: #f4f7f6;
}
.preview.shot img { display: block; width: 100%; height: auto; }
.preview.plain {
    display: grid;
    gap: 8px;
    min-height: 148px;
    padding: 16px;
    background: linear-gradient(160deg, #0f3d4c, #1a6b78);
}
.preview.plain span { display: block; height: 18px; border-radius: 8px; background: rgba(255, 255, 255, 0.85); }
.preview.plain span:first-child { width: 46%; height: 28px; }
.preview.plain span:last-child { width: 72%; background: rgba(255, 255, 255, 0.45); }
.meta { display: grid; gap: 4px; }
.meta strong { color: #06382c; font-size: 16px; }
.meta small { color: #5d6b66; font-size: 13px; line-height: 1.45; }
.actions { display: flex; flex-wrap: wrap; gap: 8px; }
.state {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-width: 124px;
    padding: 8px 14px;
    border-radius: 999px;
    border: 1px solid #c5d5ce;
    background: #fff;
    color: #3d5249;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}
.state:disabled { cursor: default; }
.state.on.current { border-color: #006a4e; background: #006a4e; color: #fff; }
.state.off.current { border-color: #9aa8a2; background: #eef2f0; color: #3d5249; }
</style>
