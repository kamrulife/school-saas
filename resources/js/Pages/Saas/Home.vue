<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import SaasLayout from '../../Layouts/SaasLayout.vue';

defineOptions({ layout: SaasLayout });
defineProps({ packages: { type: Array, default: () => [] } });

const c = computed(() => usePage().props.saasContent || {});
const apkToast = ref('');

const videoEmbed = computed(() => c.value.landing_video_embed || {});
const hasLandingVideo = computed(() => Boolean(c.value.landing_video_enabled && videoEmbed.value?.embed_url));
const videoSectionRef = ref(null);
const videoIframeRef = ref(null);
const videoTagRef = ref(null);
const iframeSrc = ref('');
const isMuted = ref(true);
let observer = null;

function postYouTubeCommand(func) {
    const win = videoIframeRef.value?.contentWindow;
    if (!win) return;
    win.postMessage(JSON.stringify({ event: 'command', func, args: '' }), '*');
}

function toggleVideoSound() {
    if (videoEmbed.value?.provider === 'upload' && videoTagRef.value) {
        videoTagRef.value.muted = !videoTagRef.value.muted;
        isMuted.value = videoTagRef.value.muted;
        return;
    }
    if (videoEmbed.value?.provider !== 'youtube') return;
    if (isMuted.value) {
        postYouTubeCommand('unMute');
        isMuted.value = false;
    } else {
        postYouTubeCommand('mute');
        isMuted.value = true;
    }
}

function unlockAudioOnInteraction() {
    if (videoEmbed.value?.provider === 'upload' && videoTagRef.value) {
        videoTagRef.value.muted = false;
        isMuted.value = false;
        videoTagRef.value.play().catch(() => {});
    } else if (videoEmbed.value?.provider === 'youtube') {
        postYouTubeCommand('unMute');
        isMuted.value = false;
    }
    window.removeEventListener('click', unlockAudioOnInteraction);
    window.removeEventListener('touchstart', unlockAudioOnInteraction);
    window.removeEventListener('keydown', unlockAudioOnInteraction);
}

onMounted(() => {
    if (!hasLandingVideo.value || !videoSectionRef.value) return;

    const provider = videoEmbed.value?.provider;

    if (provider === 'upload' && videoTagRef.value) {
        videoTagRef.value.muted = false;
        isMuted.value = false;
        videoTagRef.value.play().catch(() => {
            // Browser blocked unmuted autoplay: fall back to muted and unmute on first interaction
            if (!videoTagRef.value) return;
            videoTagRef.value.muted = true;
            isMuted.value = true;
            videoTagRef.value.play().catch(() => {});
            window.addEventListener('click', unlockAudioOnInteraction, { once: true });
            window.addEventListener('touchstart', unlockAudioOnInteraction, { once: true });
            window.addEventListener('keydown', unlockAudioOnInteraction, { once: true });
        });
    } else if (provider === 'youtube') {
        iframeSrc.value = videoEmbed.value.embed_url;
        setTimeout(() => {
            postYouTubeCommand('playVideo');
            postYouTubeCommand('unMute');
            isMuted.value = false;
        }, 600);
    }

    observer = new IntersectionObserver(
        (entries) => {
            const entry = entries[0];
            if (!entry) return;

            const isVisible = entry.isIntersecting && entry.intersectionRatio >= 0.5;

            if (provider === 'upload' && videoTagRef.value) {
                if (isVisible) {
                    videoTagRef.value.play().catch(() => {});
                } else {
                    videoTagRef.value.pause();
                }
                return;
            }

            if (isVisible) {
                if (!iframeSrc.value) {
                    iframeSrc.value = videoEmbed.value.embed_url;
                }
                if (provider === 'youtube') {
                    postYouTubeCommand('playVideo');
                }
            } else if (provider === 'youtube' && iframeSrc.value) {
                postYouTubeCommand('pauseVideo');
            }
        },
        { threshold: [0, 0.5] }
    );

    observer.observe(videoSectionRef.value);
});

onBeforeUnmount(() => {
    window.removeEventListener('click', unlockAudioOnInteraction);
    window.removeEventListener('touchstart', unlockAudioOnInteraction);
    window.removeEventListener('keydown', unlockAudioOnInteraction);
    if (observer) {
        observer.disconnect();
        observer = null;
    }
});

function handleMissingApk() {
    apkToast.value = 'APK not available yet.';
    setTimeout(() => {
        apkToast.value = '';
    }, 3000);
}
</script>

<template>
    <Head :title="c.brand_name || 'স্কুল সফটওয়্যার'" />

    <section class="hero">
        <div class="saas-wrap hero-grid" :class="{ 'grid-cols-1': c.hero_image_enabled === false }" :style="c.hero_image_enabled === false ? 'grid-template-columns: 1fr;' : ''">
            <div>
                <span class="pill">{{ c.hero_badge }}</span>
                <h1>{{ c.hero_title }}</h1>
                <p>{{ c.hero_text }}</p>
                <div class="hero-btns">
                    <Link :href="c.hero_primary_href || '/checkout'" class="btn-solid lg">{{ c.hero_primary_label }}</Link>
                    <a :href="c.hero_secondary_href" class="btn-ghost lg">{{ c.hero_secondary_label }}</a>
                    <a v-if="c.apk_path" href="/download/app" class="btn-ghost lg whitespace-nowrap">ডাউনলোড অ্যাপস</a>
                    <button v-else type="button" class="btn-ghost lg whitespace-nowrap opacity-60 cursor-not-allowed" @click="handleMissingApk">ডাউনলোড অ্যাপস</button>
                </div>
                <p v-if="apkToast" class="mt-2 inline-block rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-800 border border-amber-200">{{ apkToast }}</p>
            </div>
            <div v-if="c.hero_image_enabled !== false" class="hero-art">
                <img :src="c.hero_image_url || '/site/images/saas-hero-school.png'" alt="" class="hero-photo">
            </div>
        </div>
    </section>

    <section v-if="hasLandingVideo" ref="videoSectionRef" class="py-8 bg-white">
        <div class="saas-wrap">
            <div class="mx-auto max-w-4xl">
                <div class="relative aspect-video w-full overflow-hidden rounded-2xl bg-slate-950 shadow-lg ring-1 ring-slate-200">
                    <video
                        v-if="videoEmbed.provider === 'upload'"
                        ref="videoTagRef"
                        :src="videoEmbed.embed_url"
                        class="h-full w-full object-contain"
                        controls
                        muted
                        playsinline
                        preload="metadata"
                    />
                    <template v-else>
                        <iframe
                            v-if="iframeSrc"
                            ref="videoIframeRef"
                            :src="iframeSrc"
                            class="h-full w-full border-0"
                            allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
                            allowfullscreen
                            loading="lazy"
                            title="Landing Page Video"
                        />
                        <div v-else class="flex h-full w-full items-center justify-center text-sm text-slate-300">
                            ভিডিও প্রিভিউ লোড হচ্ছে...
                        </div>
                    </template>
                </div>
                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                    <span>অটোপ্লে নীতিমালার কারণে ভিডিওটি শুরুতে মিউট (Muted) অবস্থায় চালু হবে।</span>
                    <button
                        v-if="videoEmbed.provider === 'youtube' || videoEmbed.provider === 'upload'"
                        type="button"
                        class="inline-flex items-center gap-1.5 rounded-full bg-violet-100 px-3 py-1 font-semibold text-violet-800 hover:bg-violet-200 transition"
                        @click="toggleVideoSound"
                    >
                        <span>{{ isMuted ? '🔊 সাউন্ড চালু করুন' : '🔇 মিউট করুন' }}</span>
                    </button>
                    <span v-else class="font-medium text-violet-700">সাউন্ড শুনতে ভিডিওর স্পিকার আইকনে ক্লিক করুন</span>
                </div>
            </div>
        </div>
    </section>

    <section class="band">
        <div class="saas-wrap">
            <p class="eyebrow">{{ c.features_eyebrow }}</p>
            <h2>{{ c.features_title }}</h2>
            <div class="grid-3">
                <article v-for="(item, i) in (c.features || [])" :key="i" class="tile">
                    <span class="dot" />
                    <h3>{{ item.title }}</h3>
                    <p>{{ item.text }}</p>
                </article>
            </div>
        </div>
    </section>

    <section id="modules" class="band soft">
        <div class="saas-wrap">
            <p class="eyebrow">{{ c.modules_eyebrow }}</p>
            <h2>{{ c.modules_title }}</h2>
            <div class="mods">
                <div v-for="(m, i) in (c.modules || [])" :key="i" class="mod">{{ m }}</div>
            </div>
        </div>
    </section>

    <section class="band">
        <div class="saas-wrap">
            <p class="eyebrow">{{ c.steps_eyebrow }}</p>
            <h2>{{ c.steps_title }}</h2>
            <div class="steps">
                <article v-for="(s, i) in (c.steps || [])" :key="i">
                    <em>{{ s.num }}</em>
                    <h3>{{ s.title }}</h3>
                    <p>{{ s.text }}</p>
                </article>
            </div>
        </div>
    </section>

    <section id="demos" class="band soft">
        <div class="saas-wrap">
            <p class="eyebrow">{{ c.demos_eyebrow || 'ওয়েবসাইট ডেমো' }}</p>
            <h2>{{ c.demos_title || 'চারটি ডিজাইন লাইভ দেখুন' }}</h2>
            <div class="demos">
                <article v-for="(d, i) in (c.demos || [])" :key="d.theme || i" class="demo">
                    <a :href="d.href || `/demo/${d.theme}`" target="_blank" rel="noopener" class="demo-shot">
                        <img :src="d.image" :alt="d.title" loading="lazy">
                    </a>
                    <div class="demo-body">
                        <div>
                            <h3>{{ d.title }}</h3>
                            <p>{{ d.text }}</p>
                        </div>
                        <a
                            :href="d.href || `/demo/${d.theme}`"
                            target="_blank"
                            rel="noopener"
                            class="btn-solid demo-btn"
                        >{{ c.demos_preview_label || 'প্রিভিউ' }}</a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section id="pricing" class="band soft">
        <div class="saas-wrap">
            <p class="eyebrow">{{ c.pricing_eyebrow }}</p>
            <h2>{{ c.pricing_title }}</h2>
            <div v-if="packages.length" class="price-grid">
                <article v-for="p in packages" :key="p.id" class="price">
                    <h3>{{ p.name }}</h3>
                    <strong>৳{{ Number(p.price).toLocaleString() }}</strong>
                    <span>/ {{ p.billing_period }}</span>
                    <p>{{ p.description }}</p>
                    <Link :href="`/checkout?package=${p.slug}`" class="btn-solid">{{ c.buy_label || 'কিনুন' }}</Link>
                </article>
            </div>
            <p v-else class="empty">{{ c.pricing_empty }}</p>
            <p class="more"><Link href="/pricing">{{ c.pricing_more_label }}</Link></p>
        </div>
    </section>

    <section id="faq" class="band">
        <div class="saas-wrap narrow">
            <p class="eyebrow">{{ c.faq_eyebrow }}</p>
            <h2>{{ c.faq_title }}</h2>
            <details v-for="(item, i) in (c.faqs || [])" :key="i">
                <summary>{{ item.q }}</summary>
                <p>{{ item.a }}</p>
            </details>
        </div>
    </section>

    <section class="cta">
        <div class="saas-wrap">
            <h2>{{ c.cta_title }}</h2>
            <p>{{ c.cta_text }}</p>
            <Link :href="c.cta_href || '/checkout'" class="btn-solid lg">{{ c.cta_label }}</Link>
        </div>
    </section>
</template>

<style scoped>
.hero { padding: 54px 0 30px; background: radial-gradient(900px 420px at 80% 0%, #ede9fe, transparent 70%), linear-gradient(180deg, #fff, #f7f5ff); }
.hero-grid { display: grid; grid-template-columns: 1.05fr .95fr; gap: 36px; align-items: center; }
.pill { display: inline-block; background: #ede9fe; color: #6d28d9; font-weight: 800; font-size: 12px; border-radius: 999px; padding: 6px 12px; }
h1 { margin: 14px 0 10px; font-size: 42px; line-height: 1.25; color: #312e81; }
.hero p { margin: 0; max-width: 520px; color: #4c1d95; font-size: 17px; line-height: 1.7; }
.hero-btns { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 22px; }
.btn-solid.lg, .btn-ghost.lg { height: 46px; padding: 0 18px; }
.hero-art { min-height: 280px; }
.hero-photo { display: block; width: 100%; height: 340px; object-fit: cover; border-radius: 28px; box-shadow: 0 24px 50px rgba(76,29,149,.16); }
.band { padding: 56px 0; }
.band.soft { background: linear-gradient(180deg, #f3e8ff, #fff 40%, #f8fafc); }
.eyebrow { margin: 0; text-align: center; color: #7c3aed; font-weight: 800; letter-spacing: .04em; }
h2 { margin: 8px 0 28px; text-align: center; font-size: 30px; color: #312e81; }
.grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.tile, .price, .steps article { background: #fff; border: 1px solid #efeafc; border-radius: 18px; padding: 18px; box-shadow: 0 10px 30px rgba(76,29,149,.06); }
.tile h3, .price h3, .steps h3 { margin: 8px 0 6px; color: #4c1d95; }
.tile p, .price p, .steps p { margin: 0; color: #64748b; font-size: 14px; line-height: 1.6; }
.dot { width: 12px; height: 12px; border-radius: 50%; display: inline-block; background: linear-gradient(90deg, #7c3aed, #ec4899); }
.mods { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; }
.mod { background: #fff; border-radius: 14px; padding: 16px 10px; text-align: center; font-weight: 800; color: #5b21b6; border: 1px solid #ede9fe; }
.steps { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.steps em { font-style: normal; font-weight: 900; color: #a78bfa; font-size: 22px; }
.demos { display: grid; grid-template-columns: repeat(2, 1fr); gap: 16px; }
.demo { overflow: hidden; background: #fff; border: 1px solid #efeafc; border-radius: 18px; box-shadow: 0 10px 30px rgba(76,29,149,.06); }
.demo-shot { display: block; background: #f8fafc; }
.demo-shot img { display: block; width: 100%; aspect-ratio: 16 / 10; object-fit: cover; object-position: top; }
.demo-body { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 18px; }
.demo-body h3 { margin: 0 0 4px; color: #4c1d95; font-size: 17px; }
.demo-body p { margin: 0; color: #64748b; font-size: 14px; line-height: 1.5; }
.demo-btn { flex-shrink: 0; height: 40px; padding: 0 14px; font-size: 14px; }
.price-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.price strong { display: block; font-size: 28px; color: #4c1d95; }
.price span { color: #94a3b8; font-size: 13px; }
.price .btn-solid { margin-top: 14px; }
.more, .empty { text-align: center; margin-top: 16px; }
.more a, .empty a { color: #6d28d9; font-weight: 800; }
.narrow { max-width: 760px; }
details { background: #fff; border-radius: 14px; padding: 14px 16px; margin-bottom: 10px; border: 1px solid #efeafc; }
summary { cursor: pointer; font-weight: 800; color: #312e81; }
details p { margin: 8px 0 0; color: #64748b; }
.cta { margin: 10px auto 0; width: min(1180px, calc(100% - 32px)); border-radius: 28px; padding: 42px 20px; text-align: center; color: #fff; background: linear-gradient(100deg, #6d28d9, #db2777); }
.cta h2, .cta p { color: #fff; }
.cta .btn-solid { background: #fff; color: #6d28d9; }
@media (max-width: 900px) {
    .hero-grid, .grid-3, .steps, .demos, .price-grid { grid-template-columns: 1fr; }
    .mods { grid-template-columns: repeat(2, 1fr); }
    h1 { font-size: 32px; }
}
</style>
