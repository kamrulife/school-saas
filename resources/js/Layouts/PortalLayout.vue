<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    Bell,
    CalendarCheck,
    ChevronDown,
    FileSpreadsheet,
    LayoutDashboard,
    KeyRound,
    LogOut,
    Menu,
    MoreHorizontal,
    QrCode,
    Search,
    User,
    X,
} from 'lucide-vue-next';
import AppLogo from '../Components/AppLogo.vue';
import Dropdown from '../Components/Dropdown.vue';
import FooterCredit from '../Components/FooterCredit.vue';
import OfflineScreen from '../Components/OfflineScreen.vue';
import ThemeToggle from '../Components/ThemeToggle.vue';
import ToastContainer from '../Components/ToastContainer.vue';
import InstallBanner from '../Components/InstallBanner.vue';
import MessengerDock from '../Components/MessengerDock.vue';
import AttendanceCallScreen from '../Components/AttendanceCallScreen.vue';
import { portalActive, portalNav } from '../Utils/portalNav';
import { useLayoutStore } from '../Stores/layout';
import { useNetworkStore } from '../Stores/network';
import { useLogout } from '../Utils/useLogout';

const page = usePage();
const layout = useLayoutStore();
const network = useNetworkStore();
const user = computed(() => page.props.auth.user);
const showOffline = computed(() => !network.online);
const student = computed(() => page.props.student || null);
const logout = useLogout();
const mobileOpen = ref(false);
const flash = computed(() => page.props.flash?.success || page.props.flash?.error || null);
const siteName = computed(() => page.props.site?.site_name || page.props.appName || 'স্কুল');
const hasLogo = computed(() => !!(page.props.site?.dark_logo_url || page.props.site?.header_logo_url || page.props.site?.light_logo_url));
const collapsed = computed(() => layout.sidebarCollapsed);
const roleBn = computed(() => {
    if (user.value?.role === 'parent') return 'অভিভাবক পোর্টাল';
    if (user.value?.role === 'temp_student') return 'ভর্তি পোর্টাল';
    return 'স্টুডেন্ট প্যানেল';
});

const displayName = computed(() => student.value?.name || user.value?.name || 'স্টুডেন্ট');
const roleLabel = computed(() => {
    if (student.value?.class_name) {
        return [student.value.class_name, student.value.section_name].filter(Boolean).join(' · ');
    }
    if (user.value?.role === 'parent') return 'অভিভাবক';
    if (user.value?.role === 'temp_student') return 'ভর্তি আবেদনকারী';
    return 'স্টুডেন্ট';
});
const avatarUrl = computed(() => student.value?.photo_url || user.value?.avatar_url || null);
const avatarInitials = computed(() => {
    if (user.value?.initials) return user.value.initials;
    const name = displayName.value || '';
    return name
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((p) => p[0]?.toUpperCase())
        .join('') || 'S';
});
const profileHref = computed(() => hrefFor({ href: '/portal/profile' }));
const passwordHref = computed(() => `${profileHref.value}#password`);

const studentHint = computed(() => {
    if (!student.value) return user.value?.email || '';
    return `ক্লাস: ${student.value.class_name || '—'}`;
});

const selectedId = computed(() => page.props.selected || null);

const mobileTabs = [
    { key: 'dashboard', name: 'হোম', href: '/portal', icon: LayoutDashboard },
    { key: 'notices', name: 'নোটিশ', href: '/portal/notices', icon: Bell },
    { key: 'attendance', name: 'হাজিরা', href: '/portal/attendance', icon: CalendarCheck },
    { key: 'results', name: 'ফলাফল', href: '/portal/results', icon: FileSpreadsheet },
];

function hrefFor(item) {
    if (!selectedId.value || item.href === '/profile') return item.href;
    const join = item.href.includes('?') ? '&' : '?';
    return `${item.href}${join}student_id=${selectedId.value}`;
}

function closeMobile() {
    mobileOpen.value = false;
}

function onNavClick() {
    closeMobile();
}

function openMobileMenu() {
    mobileOpen.value = true;
}

onMounted(() => network.init());
</script>

<template>
    <div class="portal-app flex min-h-dvh bg-slate-100 dark:bg-slate-950">
        <OfflineScreen v-if="showOffline" variant="student" />
        <div v-if="mobileOpen" class="fixed inset-0 z-40 bg-slate-900/45 backdrop-blur-[2px] lg:hidden" @click="closeMobile" />

        <aside
            class="fixed inset-y-0 left-0 z-50 flex h-dvh max-h-dvh w-[min(300px,88vw)] flex-col border-r border-slate-200 bg-white shadow-xl transition-transform duration-300 dark:border-white/10 dark:bg-slate-900 lg:sticky lg:top-0 lg:z-40 lg:w-auto lg:shrink-0 lg:shadow-none lg:transition-[width,transform]"
            :class="[
                mobileOpen ? 'translate-x-0' : '-translate-x-full',
                collapsed ? 'lg:w-20' : 'lg:w-[270px]',
                'lg:translate-x-0',
            ]"
        >
            <div
                class="flex min-h-14 shrink-0 items-center gap-2 border-b border-slate-100 px-3 py-2.5 pt-[max(0.625rem,env(safe-area-inset-top))] dark:border-white/10"
                :class="collapsed ? 'lg:justify-center lg:px-2' : ''"
            >
                <Link href="/portal" class="min-w-0 flex-1" :class="collapsed ? 'lg:flex-none' : ''" @click="onNavClick">
                    <div v-if="hasLogo" class="h-11 w-full" :class="collapsed ? 'lg:hidden' : ''">
                        <AppLogo :size="44" fill variant="dark" />
                    </div>
                    <div v-if="hasLogo" class="hidden size-10" :class="collapsed ? 'lg:block' : ''">
                        <AppLogo :size="40" :show-text="false" variant="dark" />
                    </div>
                    <div v-if="!hasLogo" class="flex min-w-0 items-center gap-2.5" :class="collapsed ? 'lg:justify-center' : ''">
                        <AppLogo :size="40" :show-text="false" variant="dark" />
                        <div class="min-w-0" :class="collapsed ? 'lg:hidden' : ''">
                            <p class="truncate text-sm font-bold text-slate-900 dark:text-white">{{ siteName }}</p>
                            <p class="truncate text-[11px] text-slate-500">{{ roleBn }}</p>
                        </div>
                    </div>
                </Link>
                <button type="button" class="btn-icon shrink-0 lg:hidden" @click="closeMobile"><X class="size-5" /></button>
            </div>

            <nav class="min-h-0 flex-1 space-y-0.5 overflow-y-auto overscroll-contain px-2.5 py-3" :class="collapsed ? 'lg:px-2' : ''">
                <Link
                    v-for="item in portalNav"
                    :key="item.key"
                    :href="hrefFor(item)"
                    :title="collapsed ? item.name : undefined"
                    class="flex min-h-11 items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium transition active:scale-[0.98]"
                    :class="[
                        portalActive(page.url, item.href)
                            ? 'bg-sky-600 text-white shadow-sm'
                            : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-white/5',
                        collapsed ? 'lg:justify-center lg:px-0' : '',
                    ]"
                    @click="onNavClick"
                >
                    <component :is="item.icon" class="size-[18px] shrink-0 opacity-90" />
                    <span class="min-w-0 flex-1 truncate" :class="collapsed ? 'lg:hidden' : ''">{{ item.name }}</span>
                    <span
                        v-if="item.badge"
                        class="rounded-md px-1.5 py-0.5 text-[10px] font-bold"
                        :class="[
                            portalActive(page.url, item.href) ? 'bg-white/20 text-white' : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
                            collapsed ? 'lg:hidden' : '',
                        ]"
                    >{{ item.badge }}</span>
                </Link>
            </nav>

            <div class="mt-auto shrink-0 border-t border-slate-100 bg-white p-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] dark:border-white/10 dark:bg-slate-900" :class="collapsed ? 'lg:px-2' : ''">
                <button
                    type="button"
                    class="flex min-h-11 w-full items-center gap-2 rounded-xl px-3 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-500/10"
                    :class="collapsed ? 'lg:justify-center lg:px-0' : ''"
                    :title="collapsed ? 'সাইন আউট' : undefined"
                    @click="logout"
                >
                    <LogOut class="size-4 shrink-0" />
                    <span :class="collapsed ? 'lg:hidden' : ''">সাইন আউট</span>
                </button>
            </div>
        </aside>

        <div class="flex min-h-dvh min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 pt-[env(safe-area-inset-top)] backdrop-blur dark:border-white/10 dark:bg-slate-900/95">
                <div class="flex h-14 items-center gap-2 px-3 sm:h-16 sm:gap-3 sm:px-5">
                    <button type="button" class="btn-icon lg:hidden" aria-label="Menu" @click="openMobileMenu">
                        <Menu class="size-5" />
                    </button>

                    <button
                        type="button"
                        class="btn-icon hidden lg:inline-flex"
                        :aria-label="collapsed ? 'সাইডবার খুলুন' : 'সাইডবার বন্ধ করুন'"
                        :title="collapsed ? 'সাইডবার খুলুন' : 'সাইডবার কল্যাপস'"
                        @click="layout.toggleSidebar()"
                    >
                        <Menu class="size-5" />
                    </button>

                    <div class="min-w-0 flex-1 lg:hidden">
                        <p class="truncate text-sm font-bold text-slate-900 dark:text-white">{{ roleBn }}</p>
                        <p class="truncate text-[11px] text-slate-500">{{ studentHint || siteName }}</p>
                    </div>

                    <div class="relative mx-auto hidden w-full max-w-md md:block">
                        <Search class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                        <input type="search" readonly placeholder="সার্চ করুন..." class="input w-full cursor-default bg-slate-50 pl-9 text-sm dark:bg-white/5" />
                    </div>
                    <div class="ml-auto flex items-center gap-1.5 sm:gap-2">
                        <ThemeToggle />

                        <Dropdown width="w-64">
                            <template #trigger="{ toggle }">
                                <button
                                    type="button"
                                    class="flex cursor-pointer items-center gap-2.5 rounded-xl py-1.5 pr-2 pl-1.5 transition hover:bg-slate-100 dark:hover:bg-white/5"
                                    @click="toggle"
                                >
                                    <img
                                        v-if="avatarUrl"
                                        :src="avatarUrl"
                                        :alt="displayName"
                                        class="size-9 rounded-full object-cover object-top"
                                    />
                                    <span
                                        v-else
                                        class="inline-flex size-9 items-center justify-center rounded-full bg-linear-to-br from-sky-500 to-blue-700 text-sm font-bold text-white"
                                    >{{ avatarInitials }}</span>
                                    <span class="hidden text-left sm:block">
                                        <span class="block max-w-36 truncate text-sm leading-tight font-semibold text-slate-900 dark:text-white">{{ displayName }}</span>
                                        <span class="block max-w-36 truncate text-xs leading-tight text-slate-500">{{ roleLabel }}</span>
                                    </span>
                                    <ChevronDown class="hidden size-4 text-slate-400 sm:block" />
                                </button>
                            </template>

                            <div class="px-3.5 py-3">
                                <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ displayName }}</p>
                                <p class="truncate text-xs text-slate-500">{{ user?.email || roleLabel }}</p>
                            </div>
                            <div class="my-1 h-px bg-slate-100 dark:bg-white/5" />
                            <Link
                                :href="profileHref"
                                class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5"
                            >
                                <User class="size-4" /> Profile
                            </Link>
                            <Link
                                href="/portal/app-qr"
                                class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5"
                            >
                                <QrCode class="size-4" /> অ্যাপ QR লগইন
                            </Link>
                            <Link
                                :href="passwordHref"
                                class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5"
                            >
                                <KeyRound class="size-4" /> Change password
                            </Link>
                            <button
                                type="button"
                                class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                @click="logout"
                            >
                                <LogOut class="size-4" /> Sign out
                            </button>
                        </Dropdown>
                    </div>
                </div>
            </header>

            <div v-if="flash" class="px-3 pt-3 sm:px-5">
                <p class="rounded-xl bg-sky-500/10 px-4 py-2.5 text-sm font-medium text-sky-900 dark:text-sky-100">{{ flash }}</p>
            </div>

            <main class="flex-1 px-3 py-3 pb-[calc(4.75rem+env(safe-area-inset-bottom))] sm:px-5 sm:py-6 lg:pb-6">
                <slot />
            </main>

            <footer class="hidden flex-col items-center justify-between gap-1 px-4 pb-6 sm:flex-row sm:px-5 lg:flex">
                <FooterCredit side="left" />
                <FooterCredit side="right" />
            </footer>
        </div>

        <!-- Mobile app bottom tabs -->
        <nav
            class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200/90 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-4px_20px_rgb(15_23_42/0.06)] backdrop-blur dark:border-white/10 dark:bg-slate-900/95 lg:hidden"
            aria-label="মোবাইল মেনু"
        >
            <div class="grid grid-cols-5">
                <Link
                    v-for="tab in mobileTabs"
                    :key="tab.key"
                    :href="hrefFor(tab)"
                    class="flex min-h-[3.35rem] flex-col items-center justify-center gap-0.5 px-1 text-[10px] font-semibold transition active:bg-slate-50 dark:active:bg-white/5"
                    :class="portalActive(page.url, tab.href) ? 'text-sky-600' : 'text-slate-500'"
                >
                    <component
                        :is="tab.icon"
                        class="size-5"
                        :class="portalActive(page.url, tab.href) ? 'stroke-[2.25]' : ''"
                    />
                    <span>{{ tab.name }}</span>
                </Link>
                <button
                    type="button"
                    class="flex min-h-[3.35rem] flex-col items-center justify-center gap-0.5 px-1 text-[10px] font-semibold text-slate-500 transition active:bg-slate-50 dark:active:bg-white/5"
                    :class="mobileOpen ? 'text-sky-600' : ''"
                    @click="openMobileMenu"
                >
                    <MoreHorizontal class="size-5" />
                    <span>মেনু</span>
                </button>
            </div>
        </nav>

        <MessengerDock />
        <AttendanceCallScreen />
        <InstallBanner />
        <ToastContainer />
    </div>
</template>
