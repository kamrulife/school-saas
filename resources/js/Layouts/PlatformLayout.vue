<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    Building2,
    CreditCard,
    LayoutDashboard,
    LogOut,
    Menu,
    MonitorPlay,
    Package,
    Receipt,
    PanelsTopLeft,
    X,
} from 'lucide-vue-next';
import ToastContainer from '../Components/ToastContainer.vue';

const page = usePage();
const user = computed(() => page.props.auth?.user);
const brand = computed(() => page.props.saasContent || {});
const tabIcon = computed(() => brand.value.favicon_url || brand.value.logo_url || '');
const flash = computed(() => page.props.flash || {});
const open = ref(false);

const links = [
    { href: '/platform', label: 'Dashboard', icon: LayoutDashboard, exact: true },
    { href: '/platform/schools', label: 'Schools', icon: Building2 },
    { href: '/platform/packages', label: 'Packages', icon: Package },
    { href: '/platform/orders', label: 'Orders', icon: Receipt },
    { href: '/platform/billing', label: 'পেমেন্ট ও এসএমএস', icon: CreditCard },
    { href: '/platform/frontend', label: 'SaaS site', icon: PanelsTopLeft },
    { href: '/platform/demos', label: 'Demos', icon: MonitorPlay },
];

const current = computed(() => page.url.split('?')[0]);

function active(link) {
    if (link.exact) return current.value === link.href;
    return current.value === link.href || current.value.startsWith(`${link.href}/`);
}
</script>

<template>
    <Head v-if="tabIcon">
        <link head-key="icon" rel="icon" :href="tabIcon" />
    </Head>
    <div class="min-h-dvh bg-[#f4f6fb] text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <aside class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-white/5 bg-slate-950 text-slate-300 lg:flex">
            <div class="px-4 py-5">
                <img v-if="brand.logo_url" :src="brand.logo_url" :alt="brand.brand_name || ''" class="h-14 w-full object-contain object-left">
                <div v-else class="flex items-center gap-3">
                    <img v-if="brand.favicon_url" :src="brand.favicon_url" alt="" class="h-10 w-10 rounded-xl bg-white object-contain p-1">
                    <span v-else class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-violet-500 to-indigo-600 text-sm font-black text-white">S</span>
                    <div class="truncate text-sm font-bold text-white">{{ brand.brand_name || 'স্কুল সফটওয়্যার' }}</div>
                </div>
                <div class="mt-2 text-[11px] uppercase tracking-wider text-slate-500">Super Admin</div>
            </div>
            <nav class="mt-2 flex-1 space-y-1 px-3">
                <Link
                    v-for="l in links"
                    :key="l.href"
                    :href="l.href"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                    :class="active(l) ? 'bg-white/10 text-white' : 'hover:bg-white/5 hover:text-white'"
                >
                    <component :is="l.icon" class="size-4 shrink-0" />
                    {{ l.label }}
                </Link>
            </nav>
            <div class="border-t border-white/10 p-4">
                <div class="truncate text-sm font-semibold text-white">{{ user?.name }}</div>
                <div class="truncate text-xs text-slate-500">{{ user?.email }}</div>
                <Link href="/platform/logout" method="post" as="button" class="mt-3 inline-flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-slate-300 hover:bg-white/5 hover:text-white">
                    <LogOut class="size-4" /> Logout
                </Link>
            </div>
        </aside>

        <div v-if="open" class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden" @click="open = false" />
        <aside v-if="open" class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col bg-slate-950 text-slate-300 lg:hidden">
            <div class="flex items-center justify-between gap-3 px-5 py-4">
                <img v-if="brand.logo_url" :src="brand.logo_url" alt="" class="h-10 max-w-[11rem] object-contain object-left">
                <div v-else class="truncate text-sm font-bold text-white">{{ brand.brand_name || 'স্কুল সফটওয়্যার' }}</div>
                <button type="button" class="rounded-lg p-1 text-slate-300" @click="open = false"><X class="size-5" /></button>
            </div>
            <nav class="space-y-1 px-3">
                <Link
                    v-for="l in links"
                    :key="l.href"
                    :href="l.href"
                    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium"
                    :class="active(l) ? 'bg-white/10 text-white' : 'text-slate-300'"
                    @click="open = false"
                >
                    <component :is="l.icon" class="size-4" />
                    {{ l.label }}
                </Link>
            </nav>
        </aside>

        <div class="lg:pl-64">
            <header class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200/80 bg-white/90 px-4 py-3 backdrop-blur dark:border-white/10 dark:bg-slate-900/90 lg:hidden">
                <button type="button" class="rounded-lg p-1.5" @click="open = true"><Menu class="size-5" /></button>
                <div class="text-sm font-bold">Super Admin</div>
                <Link href="/platform/logout" method="post" as="button" class="text-sm text-slate-500">Logout</Link>
            </header>
            <div v-if="flash.success" class="bg-emerald-50 px-4 py-2 text-center text-sm text-emerald-800">{{ flash.success }}</div>
            <div v-if="flash.error" class="bg-rose-50 px-4 py-2 text-center text-sm text-rose-800">{{ flash.error }}</div>
            <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:py-8">
                <slot />
            </main>
        </div>
        <ToastContainer />
    </div>
</template>
