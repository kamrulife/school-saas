<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ToastContainer from '../Components/ToastContainer.vue';

const page = usePage();
const flash = computed(() => page.props.flash || {});
const c = computed(() => page.props.saasContent || {});
const open = ref(false);
const year = new Date().getFullYear();
const copyright = computed(() => String(c.value.footer_copyright || '').replace('{year}', String(year)));
</script>

<template>
    <div class="saas">
        <header class="saas-header">
            <div class="saas-wrap saas-header-row">
                <Link href="/" class="saas-brand" @click="open = false">
                    <img v-if="c.logo_url" :src="c.logo_url" :alt="c.brand_name || ''" class="saas-logo-img">
                    <span v-else class="saas-logo" aria-hidden="true">
                        <svg viewBox="0 0 48 48" width="42" height="42">
                            <defs>
                                <linearGradient id="lg" x1="0" y1="0" x2="1" y2="1">
                                    <stop offset="0" stop-color="#7c3aed" />
                                    <stop offset="1" stop-color="#ec4899" />
                                </linearGradient>
                            </defs>
                            <rect width="48" height="48" rx="14" fill="url(#lg)" />
                            <path d="M12 32V18l12-7 12 7v14" fill="none" stroke="#fff" stroke-width="2.4" />
                            <path d="M20 32v-8h8v8" fill="none" stroke="#fff" stroke-width="2.2" />
                        </svg>
                    </span>
                    <span v-if="!c.logo_url">
                        <strong>{{ c.brand_name }}</strong>
                        <small>{{ c.brand_tagline }}</small>
                    </span>
                </Link>

                <nav class="saas-nav" :class="{ open }">
                    <Link v-for="(l, i) in (c.nav || [])" :key="i" :href="l.href" @click="open = false">{{ l.label }}</Link>
                    <div class="saas-nav-actions">
                        <Link :href="c.login_href || '/platform/login'" class="btn-ghost" @click="open = false">{{ c.login_label || 'লগইন' }}</Link>
                        <Link :href="c.register_href || '/checkout'" class="btn-solid" @click="open = false">{{ c.register_label || 'রেজিস্ট্রেশন' }}</Link>
                    </div>
                </nav>

                <div class="saas-actions">
                    <Link :href="c.login_href || '/platform/login'" class="btn-ghost">{{ c.login_label || 'লগইন' }}</Link>
                    <Link :href="c.register_href || '/checkout'" class="btn-solid">{{ c.register_label || 'রেজিস্ট্রেশন' }}</Link>
                    <button type="button" class="saas-burger" aria-label="মেনু" @click="open = !open">
                        <span /><span /><span />
                    </button>
                </div>
            </div>
        </header>

        <div v-if="flash.success" class="saas-flash ok">{{ flash.success }}</div>
        <div v-if="flash.error" class="saas-flash bad">{{ flash.error }}</div>

        <main>
            <slot />
        </main>

        <footer class="saas-footer">
            <div class="saas-wrap saas-footer-grid">
                <div>
                    <Link href="/" class="saas-brand light">
                        <img v-if="c.logo_url" :src="c.logo_url" :alt="c.brand_name || ''" class="saas-logo-img">
                        <span v-else class="saas-logo" aria-hidden="true">
                            <svg viewBox="0 0 48 48" width="36" height="36">
                                <rect width="48" height="48" rx="14" fill="#fff" />
                                <path d="M12 32V18l12-7 12 7v14" fill="none" stroke="#7c3aed" stroke-width="2.4" />
                            </svg>
                        </span>
                        <span v-if="!c.logo_url"><strong>{{ c.brand_name }}</strong><small>{{ c.brand_tagline }}</small></span>
                    </Link>
                    <p class="foot-copy">{{ c.footer_about }}</p>
                </div>
                <div>
                    <h4>লিংক</h4>
                    <Link v-for="(l, i) in (c.footer_links || [])" :key="'f'+i" :href="l.href">{{ l.label }}</Link>
                </div>
                <div>
                    <h4>অ্যাকাউন্ট</h4>
                    <Link v-for="(l, i) in (c.footer_account || [])" :key="'a'+i" :href="l.href">{{ l.label }}</Link>
                </div>
                <div>
                    <h4>যোগাযোগ</h4>
                    <p>{{ c.footer_email }}</p>
                    <p>{{ c.footer_phone }}</p>
                </div>
            </div>
            <div class="saas-copy">{{ copyright }}</div>
        </footer>
        <ToastContainer />
    </div>
</template>

<style>
.saas {
    min-height: 100dvh;
    background: #f7f5ff;
    color: #1e1b4b;
    font-family: "Noto Sans Bengali", "Nirmala UI", "Segoe UI", sans-serif;
}
.saas-wrap { width: min(1180px, calc(100% - 32px)); margin: 0 auto; }
.saas-header {
    position: sticky; top: 0; z-index: 40;
    background: rgba(255,255,255,.92);
    border-bottom: 1px solid #efeafc;
    backdrop-filter: blur(12px);
}
.saas-header-row { display: flex; align-items: center; justify-content: space-between; gap: 16px; min-height: 74px; }
.saas-brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: #312e81; }
.saas-brand strong { display: block; font-size: 16px; line-height: 1.15; }
.saas-brand small { display: block; font-size: 11px; color: #7c3aed; font-weight: 600; }
.saas-brand.light { color: #fff; }
.saas-brand.light small { color: #f5d0fe; }
.saas-logo-img { height: 52px; width: auto; max-width: 240px; object-fit: contain; object-position: left center; }
.saas-nav { display: flex; align-items: center; gap: 18px; }
.saas-nav a { color: #4338ca; font-size: 14px; font-weight: 700; text-decoration: none; }
.saas-nav a:hover { color: #6d28d9; }
.saas-nav-actions { display: none; }
.saas-actions { display: flex; align-items: center; gap: 8px; }
.btn-ghost, .btn-solid {
    display: inline-flex; align-items: center; justify-content: center;
    height: 38px; padding: 0 16px; border-radius: 999px; font-size: 13px; font-weight: 800; text-decoration: none;
}
.btn-ghost { border: 1.5px solid #c4b5fd; color: #6d28d9; background: #fff; }
.btn-solid { background: linear-gradient(90deg, #7c3aed, #a855f7); color: #fff; box-shadow: 0 8px 18px rgba(124,58,237,.25); }
.saas-burger { display: none; width: 40px; height: 40px; border: 0; background: transparent; }
.saas-burger span { display: block; height: 2px; margin: 5px 8px; background: #4c1d95; }
.saas-flash { text-align: center; padding: 8px 12px; font-size: 14px; }
.saas-flash.ok { background: #ecfdf5; color: #047857; }
.saas-flash.bad { background: #fff1f2; color: #be123c; }
.saas-footer {
    margin-top: 40px;
    background: linear-gradient(120deg, #4c1d95 0%, #7c3aed 45%, #db2777 100%);
    color: #fff;
}
.saas-footer-grid { display: grid; grid-template-columns: 1.4fr .7fr .7fr .8fr; gap: 28px; padding: 42px 0 24px; }
.saas-footer h4 { margin: 0 0 10px; font-size: 15px; }
.saas-footer a, .saas-footer p { display: block; color: #f5e9ff; text-decoration: none; font-size: 14px; margin: 0 0 6px; }
.foot-copy { margin-top: 12px !important; max-width: 280px; line-height: 1.6; }
.saas-copy { border-top: 1px solid rgba(255,255,255,.18); text-align: center; padding: 14px; font-size: 13px; color: #f3e8ff; }
@media (max-width: 900px) {
    .saas-nav {
        display: none; position: absolute; left: 0; right: 0; top: 74px;
        flex-direction: column; align-items: flex-start; gap: 12px;
        background: #fff; padding: 16px 20px 20px; border-bottom: 1px solid #efeafc;
    }
    .saas-nav.open { display: flex; }
    .saas-nav-actions { display: flex; gap: 8px; }
    .saas-actions .btn-ghost, .saas-actions .btn-solid { display: none; }
    .saas-burger { display: block; }
    .saas-footer-grid { grid-template-columns: 1fr 1fr; }
}
</style>
