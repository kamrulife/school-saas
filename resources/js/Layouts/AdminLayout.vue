<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { storeToRefs } from 'pinia';
import { Link, router, usePage } from '@inertiajs/vue3';
import { Bell, CheckCheck, ChevronDown, LogOut, Menu, QrCode, Search, Settings, User, WifiOff, X } from 'lucide-vue-next';
import AppLogo from '../Components/AppLogo.vue';
import BottomNav from '../Components/BottomNav.vue';
import FooterCredit from '../Components/FooterCredit.vue';
import Dropdown from '../Components/Dropdown.vue';
import InstallBanner from '../Components/InstallBanner.vue';
import NetworkBadge from '../Components/NetworkBadge.vue';
import ThemeToggle from '../Components/ThemeToggle.vue';
import ToastContainer from '../Components/ToastContainer.vue';
import MessengerDock from '../Components/MessengerDock.vue';
import { useAdminLang } from '../Utils/adminLang';
import { adminLogoUrl } from '../Utils/site';
import { sidebarNav, isActive, isBranchActive, navCacheHrefs, pageTitles } from '../Utils/navigation';
import { timeAgo } from '../Utils/format';
import { warmPageCache } from '../Services/pwa';
import { useLogout } from '../Utils/useLogout';
import { useLayoutStore } from '../Stores/layout';
import { useThemeStore } from '../Stores/theme';
import { useNetworkStore } from '../Stores/network';
import { useSyncStore } from '../Stores/sync';
import { useToastStore } from '../Stores/toast';

const { lang, setLang, t } = useAdminLang();
const page = usePage();
const layout = useLayoutStore();
const { isDark } = storeToRefs(useThemeStore());
const network = useNetworkStore();
const sync = useSyncStore();
const toast = useToastStore();
const user = computed(() => page.props.auth.user);
const branch = computed(() => page.props.branch ?? {});
const branchLabel = computed(() => branch.value?.name || t('All branches'));
const academicSession = computed(() => page.props.academic_session || '');
const unread = computed(() => page.props.notifications?.unread ?? 0);
const recent = computed(() => page.props.notifications?.recent ?? []);
const openBranches = ref({});

function switchBranch(branchId) {
    closeMobile();
    router.post('/branches/switch', { branch_id: branchId });
}

function themeAllows(item) {
    if (!item.theme) return true;
    return String(item.theme) === String(page.props.site?.frontend_theme || '1');
}

function visibleChildren(children) {
    const items = children.flatMap((child) => {
        if (child.section) return [child];
        if (!themeAllows(child)) return [];
        if (child.children?.length) {
            const nested = child.children.filter((item) => canSee(item) && themeAllows(item));
            return nested.length ? [{ ...child, children: nested }] : [];
        }
        return canSee(child) ? [child] : [];
    });

    // Drop section headers that have no visible items before the next section or end.
    return items.filter((item, idx) => {
        if (!item.section) return true;
        for (let i = idx + 1; i < items.length; i++) {
            if (items[i].section) return false;
            return true;
        }
        return false;
    });
}

function canSee(item) {
    if (item.adminOnly) {
        return !!user.value?.is_admin;
    }
    if (user.value?.is_admin) return true;
    if (item.permission) {
        return (user.value?.permissions || []).includes(item.permission);
    }
    return !item.roles || item.roles.includes(user.value?.role);
}

function getBranchChildren() {
    const current = branch.value;
    const children = [];
    if (current.can_view_all) {
        children.push({ name: 'All branches', switchTo: 'all', active: !current.id });
    }
    for (const campus of current.available || []) {
        children.push({ name: campus.name, switchTo: campus.id, active: current.id === campus.id });
    }
    if (user.value?.is_admin || (user.value?.permissions || []).includes('branches')) {
        children.push({ name: 'Manage branches', href: '/branches' });
    }
    return children;
}

// Each user only sees modules their role permissions allow.
const navItems = computed(() => {
    if (user.value?.is_portal) {
        return [];
    }

    return sidebarNav.flatMap((item) => {
        if (item.name === 'Admin' && item.children?.length) {
            const branchChildren = getBranchChildren();
            const expanded = item.children.flatMap((child) =>
                child.section === 'Branch list'
                    ? (branchChildren.length ? [child, ...branchChildren] : [])
                    : [child]
            );
            const children = visibleChildren(expanded);
            return children.length ? [{ ...item, children }] : [];
        }

        if (item.children?.length) {
            const children = visibleChildren(item.children);
            if (!children.length) return [];
            if (item.permission && !canSee(item) && !children.length) return [];
            // Show branch when parent permission OR any child is allowed.
            if (item.permission && !canSee(item) && children.length) {
                return [{ ...item, children }];
            }
            if (!item.permission && !canSee(item)) return [];
            return [{ ...item, children }];
        }

        return canSee(item) ? [item] : [];
    });
});

const navGroups = computed(() => {
    const groups = [];
    let current = { name: null, items: [] };

    for (const item of navItems.value) {
        const name = item.group ?? null;
        if (name !== current.name) {
            if (current.items.length) groups.push(current);
            current = { name, items: [item] };
        } else {
            current.items.push(item);
        }
    }

    if (current.items.length) groups.push(current);
    return groups;
});

function branchKey(item) {
    return item.name;
}

const activeHubName = ref(null);

watch(() => page.url, () => {
    activeHubName.value = null;
});

const activeHub = computed(() => {
    if (!activeHubName.value) return null;
    return navItems.value.find((item) => item.name === activeHubName.value && item.children?.length) ?? null;
});

const hubSections = computed(() => {
    const hub = activeHub.value;
    if (!hub) return [];
    const sections = [];
    let current = { title: hub.name, items: [] };

    for (const child of hub.children) {
        if (child.section) {
            if (current.items.length) sections.push(current);
            current = { title: child.section, items: [] };
        } else if (child.children?.length) {
            for (const nested of child.children) {
                current.items.push({ ...nested, icon: nested.icon || child.icon || hub.icon });
            }
        } else {
            current.items.push({ ...child, icon: child.icon || hub.icon });
        }
    }
    if (current.items.length) sections.push(current);
    return sections;
});

function openHub(item) {
    activeHubName.value = item.name;
    mobileOpen.value = false;
}

function isHubActive(item) {
    if (activeHubName.value) return activeHubName.value === item.name;
    return isBranchActive(page.url, item);
}

const roleLabel = computed(() => t(({ admin: 'Administrator', teacher: 'Teacher', accountant: 'Accountant' })[user.value?.role] ?? 'Staff'));

const siteName = computed(() => page.props.site?.site_name || page.props.appName || '');
const fillLogo = computed(() => {
    const url = adminLogoUrl(page.props.site, { isDark: isDark.value, lang: lang.value });
    return !!url && !layout.sidebarCollapsed;
});

const title = computed(() => {
    const match = Object.keys(pageTitles).find((href) => isActive(page.url, href));
    return match ? t(pageTitles[match]) : page.props.appName;
});
/* ---------------------------- search (desktop) ---------------------------- */
const queryFromUrl = (url) => new URLSearchParams(url.split('?')[1] ?? '').get('q') ?? '';
const search = ref(page.url.startsWith('/students') ? queryFromUrl(page.url) : '');

watch(
    () => page.url,
    (url) => {
        search.value = url.startsWith('/students') ? queryFromUrl(url) : '';
        closeMobile();
    },
);

function submitSearch() {
    if (!network.online) return toast.info('Search is limited while offline.');
    router.get('/students', { q: search.value.trim() || undefined });
}

const logout = useLogout();

const mobileOpen = ref(false);

function closeMobile() {
    mobileOpen.value = false;
}

function toggleMobile() {
    mobileOpen.value = !mobileOpen.value;
}

function onEscape(event) {
    if (event.key === 'Escape') closeMobile();
}

watch(mobileOpen, (open) => {
    document.documentElement.style.overflow = open ? 'hidden' : '';
});

/* --------------------- network / sync / offline cache --------------------- */
const levelDot = { info: 'bg-brand-500', success: 'bg-emerald-500', warning: 'bg-amber-500', danger: 'bg-rose-500' };

onMounted(() => {
    network.init();
    sync.init(user.value?.id);
    document.addEventListener('keydown', onEscape);

    // Cache the main screens so they open offline later.
    setTimeout(() => warmPageCache(navCacheHrefs(navItems.value), page.version), 2500);
});

watch(
    () => user.value?.id,
    (id) => id && sync.init(id),
);

onUnmounted(() => {
    sync.teardown();
    document.removeEventListener('keydown', onEscape);
    document.documentElement.style.overflow = '';
});
</script>

<template>
    <div class="bd-admin min-h-dvh bg-[#f6f7fb] text-slate-900 dark:bg-[#06382c] dark:text-slate-100">
        <!-- ============================ Desktop sidebar ============================ -->
        <aside
            class="fixed inset-y-0 left-0 z-30 hidden flex-col bg-[#06382c] text-white transition-[width] duration-300 ease-out lg:flex"
            :class="layout.sidebarCollapsed ? 'w-20' : 'w-64'"
        >
            <div class="flex h-14 items-center border-b border-white/10 bg-[#006A4E] px-4" :class="[layout.sidebarCollapsed ? 'justify-center px-0' : '', fillLogo ? 'px-2 py-1' : '']">
                <AppLogo :show-text="!layout.sidebarCollapsed" :fill="fillLogo" light />
            </div>

            <nav class="flex-1 space-y-0.5 overflow-y-auto px-2 py-3" aria-label="Primary">
                <template v-for="group in navGroups" :key="group.name ?? 'main'">
                    <p v-if="group.name && !layout.sidebarCollapsed" class="px-3 pt-3 pb-1 text-[10px] font-semibold tracking-wider text-emerald-100/55 uppercase">{{ t(group.name) }}</p>
                    <template v-for="item in group.items" :key="item.href ?? item.name">
                        <template v-if="item.children?.length">
                            <button
                                type="button"
                                :title="layout.sidebarCollapsed ? t(item.name) : undefined"
                                class="group relative flex w-full cursor-pointer items-center gap-3 px-3 py-2 text-[13px] font-medium transition"
                                :class="[
                                    isHubActive(item)
                                        ? 'bg-transparent text-white'
                                        : 'text-emerald-50/80 hover:bg-[#F42A41] hover:text-white',
                                    layout.sidebarCollapsed ? 'justify-center px-0' : '',
                                ]"
                                @click="openHub(item)"
                            >
                                <span v-if="isHubActive(item)" class="absolute top-1 bottom-1 left-0 w-1 bg-[#F42A41]" />
                                <component :is="item.icon" class="size-4 shrink-0" />
                                <span v-if="!layout.sidebarCollapsed" class="flex-1 truncate text-left">{{ t(item.name) }}</span>
                            </button>
                        </template>
                        <Link
                            v-else
                            :href="item.href"
                            :title="layout.sidebarCollapsed ? t(item.name) : undefined"
                            class="group relative flex items-center gap-3 px-3 py-2 text-[13px] font-medium transition"
                            :class="[
                                isActive(page.url, item.href)
                                    ? 'bg-transparent text-white'
                                    : 'text-emerald-50/80 hover:bg-[#F42A41] hover:text-white',
                                layout.sidebarCollapsed ? 'justify-center px-0' : '',
                            ]"
                        >
                            <span v-if="isActive(page.url, item.href)" class="absolute top-1 bottom-1 left-0 w-1 bg-[#F42A41]" />
                            <component :is="item.icon" class="size-4 shrink-0" />
                            <span v-if="!layout.sidebarCollapsed" class="flex-1 truncate">{{ t(item.name) }}</span>
                            <span
                                v-if="item.badge === 'notifications' && unread > 0"
                                class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] leading-none font-bold text-white"
                                :class="layout.sidebarCollapsed ? 'absolute top-1.5 right-3.5' : ''"
                            >
                                {{ unread }}
                            </span>
                        </Link>
                    </template>
                </template>
            </nav>
        </aside>

        <div v-if="mobileOpen" class="fixed inset-0 z-[45] bg-slate-900/45 backdrop-blur-[2px] lg:hidden" @click="closeMobile" />

        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-[min(18rem,88vw)] flex-col bg-[#06382c] text-white transition-transform duration-300 ease-out lg:hidden"
            :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'"
            :inert="!mobileOpen"
            aria-label="Menu"
        >
            <div class="flex shrink-0 items-center gap-2 border-b border-white/10 bg-[#006A4E] px-3 py-2 pt-[max(0.5rem,env(safe-area-inset-top))]">
                <AppLogo :size="32" light class="min-w-0 flex-1" />
                <button type="button" class="btn-icon shrink-0 text-white hover:bg-white/10 hover:text-white" aria-label="Close menu" @click="closeMobile">
                    <X class="size-5" />
                </button>
            </div>

            <nav class="min-h-0 flex-1 space-y-0.5 overflow-y-auto overscroll-contain px-2 py-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]" aria-label="Primary">
                <template v-for="group in navGroups" :key="`m-${group.name ?? 'main'}`">
                    <p v-if="group.name" class="px-3 pt-3 pb-1 text-[10px] font-semibold tracking-wider text-emerald-100/55 uppercase">{{ t(group.name) }}</p>
                    <template v-for="item in group.items" :key="`m-${item.href ?? item.name}`">
                        <template v-if="item.children?.length">
                            <button
                                type="button"
                                class="group relative flex w-full cursor-pointer items-center gap-3 px-3 py-2 text-[13px] font-medium transition"
                                :class="isHubActive(item)
                                    ? 'bg-transparent text-white'
                                    : 'text-emerald-50/80 hover:bg-[#F42A41] hover:text-white'"
                                @click="openHub(item)"
                            >
                                <span v-if="isHubActive(item)" class="absolute top-1 bottom-1 left-0 w-1 bg-[#F42A41]" />
                                <component :is="item.icon" class="size-4 shrink-0" />
                                <span class="flex-1 truncate text-left">{{ t(item.name) }}</span>
                            </button>
                            <div v-if="false" class="mb-1 ml-4 space-y-0.5 border-l border-white/15 pl-2">
                                <template v-for="child in item.children" :key="`m-${child.switchTo ?? child.href}-${child.name}`">
                                    <button
                                        v-if="child.switchTo !== undefined"
                                        type="button"
                                        class="relative flex w-full items-center px-3 py-1.5 text-left text-[13px] font-medium transition"
                                        :class="child.active ? 'bg-transparent font-semibold text-white' : 'text-emerald-50/70 hover:bg-[#F42A41] hover:text-white'"
                                        @click="switchBranch(child.switchTo)"
                                    >
                                        <span class="truncate">{{ t(child.name) }}</span>
                                    </button>
                                    <template v-else-if="child.children?.length">
                                        <button
                                            type="button"
                                            class="flex w-full items-center gap-2 px-3 py-1.5 text-left text-[13px] font-medium transition"
                                            :class="isBranchActive(page.url, child) ? 'bg-transparent font-semibold text-white' : 'text-emerald-50/70 hover:bg-[#F42A41] hover:text-white'"
                                            @click="toggleBranch(child)"
                                        >
                                            <span class="flex-1 truncate">{{ t(child.name) }}</span>
                                            <ChevronDown class="size-3.5 shrink-0 transition-transform" :class="isBranchOpen(child) ? 'rotate-180' : ''" />
                                        </button>
                                        <div v-if="isBranchOpen(child)" class="ml-3 space-y-0.5 border-l border-white/15 pl-2">
                                            <Link
                                                v-for="nested in child.children"
                                                :key="`m-${nested.href}`"
                                                :href="nested.href"
                                                class="flex items-center px-3 py-1.5 text-[13px] font-medium transition"
                                                :class="isActive(page.url, nested.href) ? 'bg-transparent font-semibold text-white' : 'text-emerald-50/70 hover:bg-[#F42A41] hover:text-white'"
                                                @click="closeMobile"
                                            >
                                                <span class="truncate">{{ t(nested.name) }}</span>
                                            </Link>
                                        </div>
                                    </template>
                                    <Link
                                        v-else
                                        :href="child.href"
                                        class="relative flex items-center px-3 py-1.5 text-[13px] font-medium transition"
                                        :class="isActive(page.url, child.href)
                                            ? 'bg-transparent font-semibold text-white'
                                            : 'text-emerald-50/70 hover:bg-[#F42A41] hover:text-white'"
                                        @click="closeMobile"
                                    >
                                        <span class="truncate">{{ t(child.name) }}</span>
                                    </Link>
                                </template>
                            </div>
                        </template>
                        <Link
                            v-else
                            :href="item.href"
                            class="group relative flex items-center gap-3 px-3 py-2 text-[13px] font-medium transition"
                            :class="isActive(page.url, item.href)
                                ? 'bg-transparent text-white'
                                : 'text-emerald-50/80 hover:bg-[#F42A41] hover:text-white'"
                            @click="closeMobile"
                        >
                            <component :is="item.icon" class="size-4 shrink-0" />
                            <span class="flex-1 truncate">{{ t(item.name) }}</span>
                            <span
                                v-if="item.badge === 'notifications' && unread > 0"
                                class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[10px] leading-none font-bold text-white"
                            >
                                {{ unread }}
                            </span>
                        </Link>
                    </template>
                </template>
            </nav>
        </aside>

        <div class="flex min-h-dvh flex-col transition-[padding] duration-300 ease-out" :class="layout.sidebarCollapsed ? 'lg:pl-20' : 'lg:pl-64'">
            <!-- ============================ Desktop top navbar ============================ -->
            <header class="sticky top-0 z-20 hidden h-14 grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-4 border-b-4 border-[#F42A41] bg-[#006A4E] px-4 text-white lg:grid">
                <div class="flex min-w-0 items-center gap-2.5">
                    <Link href="/dashboard" class="shrink-0 transition hover:opacity-90" :aria-label="siteName" @click="activeHubName = null">
                        <AppLogo :size="32" :show-text="false" light />
                    </Link>
                    <div class="min-w-0">
                        <Link href="/dashboard" class="block max-w-52 truncate text-sm leading-tight font-bold tracking-wide text-white hover:underline" @click="activeHubName = null">
                            {{ siteName }}
                        </Link>
                        <div class="flex items-center gap-1.5 truncate text-[11px] leading-tight text-emerald-50/85">
                            <Link href="/branches" class="truncate hover:text-white hover:underline">
                                {{ branchLabel }}
                            </Link>
                            <span v-if="academicSession" class="opacity-60">•</span>
                            <Link v-if="academicSession" href="/academics" class="shrink-0 hover:text-white hover:underline">
                                {{ academicSession }}
                            </Link>
                        </div>
                    </div>
                </div>

                <form class="relative mx-auto w-full max-w-xl" role="search" @submit.prevent="submitSearch">
                    <input v-model="search" type="search" :placeholder="t('Search students…')" class="block h-9 w-full rounded border border-white/40 bg-white px-3 pr-10 text-sm text-slate-800 outline-none placeholder:text-slate-400" aria-label="Search students" />
                    <button type="submit" class="absolute top-1/2 right-1 inline-flex size-7 -translate-y-1/2 cursor-pointer items-center justify-center text-[#006A4E]" aria-label="Search">
                        <Search class="size-4" />
                    </button>
                </form>

                <div class="flex items-center justify-end gap-2">
                    <div class="flex shrink-0 overflow-hidden rounded border border-white/50 text-[11px] font-bold" role="group" aria-label="Language">
                        <button type="button" class="px-2 py-1" :class="lang === 'bn' ? 'bg-white text-[#006A4E]' : 'text-white hover:bg-white/10'" @click="setLang('bn')">বাংলা</button>
                        <button type="button" class="px-2 py-1" :class="lang === 'en' ? 'bg-white text-[#006A4E]' : 'text-white hover:bg-white/10'" @click="setLang('en')">EN</button>
                    </div>
                    <ThemeToggle />

                    <!-- Notifications -->
                    <Dropdown width="w-96">
                        <template #trigger="{ toggle }">
                            <button type="button" class="btn-icon relative" aria-label="Notifications" @click="toggle">
                                <Bell class="size-5" />
                                <span v-if="unread > 0" class="absolute top-2 right-2 size-2.5 rounded-full bg-rose-500 ring-2 ring-white dark:ring-slate-900" />
                            </button>
                        </template>

                        <div class="flex items-center justify-between px-3.5 py-2.5">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ t('Notifications') }}</p>
                            <button v-if="unread > 0 && network.online" type="button" class="inline-flex items-center gap-1 text-xs font-semibold text-brand-600 dark:text-brand-300" @click.stop="router.post('/notifications/read-all', {}, { preserveScroll: true })">
                                <CheckCheck class="size-3.5" /> {{ t('Mark all read') }}
                            </button>
                        </div>
                        <ul class="max-h-80 overflow-y-auto">
                            <li v-for="n in recent" :key="n.id">
                                <Link href="/notifications" class="flex gap-3 rounded-xl px-3.5 py-2.5 transition hover:bg-slate-50 dark:hover:bg-white/5">
                                    <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="n.read ? 'bg-slate-300 dark:bg-white/20' : levelDot[n.level] ?? 'bg-brand-500'" />
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-medium text-slate-900 dark:text-slate-100">{{ n.title }}</span>
                                        <span class="line-clamp-1 block text-xs text-slate-500 dark:text-slate-400">{{ n.body }}</span>
                                        <span class="mt-0.5 block text-[11px] text-slate-400">{{ timeAgo(n.created_at) }}</span>
                                    </span>
                                </Link>
                            </li>
                            <li v-if="recent.length === 0" class="px-4 py-8 text-center text-sm text-slate-500">{{ t("You're all caught up.") }}</li>
                        </ul>
                        <Link href="/notifications" class="mt-1 block rounded-xl py-2.5 text-center text-sm font-semibold text-brand-600 hover:bg-slate-50 dark:text-brand-300 dark:hover:bg-white/5">{{ t('View all') }}</Link>
                    </Dropdown>

                    <!-- Profile -->
                    <Dropdown width="w-64">
                        <template #trigger="{ toggle }">
                            <button type="button" class="flex cursor-pointer items-center gap-2 rounded py-1 pr-2 pl-1 transition hover:bg-white/10" @click="toggle">
                                <img v-if="user.avatar_url" :src="user.avatar_url" :alt="user.name" class="size-8 rounded object-cover" />
                                <span v-else class="inline-flex size-8 items-center justify-center rounded bg-white/20 text-xs font-bold text-white">{{ user.initials }}</span>
                                <span class="hidden text-left xl:block">
                                    <span class="block max-w-32 truncate text-sm leading-tight font-semibold text-white">{{ user.name }}</span>
                                    <span class="block text-xs leading-tight text-emerald-50/80">{{ roleLabel }}</span>
                                </span>
                                <ChevronDown class="size-4 text-emerald-50/80" />
                            </button>
                        </template>

                        <div class="px-3.5 py-3">
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ user.name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ user.email }}</p>
                        </div>
                        <div class="my-1 h-px bg-slate-100 dark:bg-white/5" />
                        <Link href="/profile" class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5"><User class="size-4" /> {{ t('Profile') }}</Link>
                        <Link href="/app-qr" class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5"><QrCode class="size-4" /> {{ t('App QR login') }}</Link>
                        <button v-if="user.is_admin" type="button" class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5" @click="openHub({ name: 'Settings' })"><Settings class="size-4" /> {{ t('Settings') }}</button>
                        <button type="button" class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10" @click="logout"><LogOut class="size-4" /> {{ t('Sign out') }}</button>
                    </Dropdown>
                </div>
            </header>

            <!-- ============================ Mobile app header ============================ -->
            <header class="pt-safe sticky top-0 z-20 border-b-4 border-[#F42A41] bg-[#006A4E] text-white lg:hidden">
                <div class="flex h-14 items-center gap-1 px-2">
                    <button
                        type="button"
                        class="btn-icon hidden shrink-0 text-white hover:bg-white/10 hover:text-white md:inline-flex"
                        aria-label="Open menu"
                        :aria-expanded="mobileOpen"
                        @click="toggleMobile"
                    >
                        <Menu class="size-6" :stroke-width="2.25" />
                    </button>
                    <Link href="/dashboard" class="shrink-0 transition hover:opacity-90" :aria-label="siteName" @click="activeHubName = null">
                        <AppLogo :size="30" :show-text="false" light />
                    </Link>
                    <div class="min-w-0 flex-1 pl-1">
                        <Link href="/dashboard" class="block truncate text-[14px] leading-tight font-bold text-white hover:underline" @click="activeHubName = null">
                            {{ siteName }}
                        </Link>
                        <div class="flex items-center gap-1.5 truncate text-[11px] leading-tight text-emerald-50/85">
                            <Link href="/branches" class="truncate hover:text-white hover:underline">
                                {{ branchLabel }}
                            </Link>
                            <span v-if="academicSession" class="opacity-60">•</span>
                            <Link v-if="academicSession" href="/academics" class="shrink-0 hover:text-white hover:underline">
                                {{ academicSession }}
                            </Link>
                        </div>
                    </div>
                    <div class="flex shrink-0 overflow-hidden rounded border border-white/50 text-[10px] font-bold" role="group" aria-label="Language">
                        <button type="button" class="px-1.5 py-1" :class="lang === 'bn' ? 'bg-white text-[#006A4E]' : 'text-white'" @click="setLang('bn')">বাং</button>
                        <button type="button" class="px-1.5 py-1" :class="lang === 'en' ? 'bg-white text-[#006A4E]' : 'text-white'" @click="setLang('en')">EN</button>
                    </div>
                    <ThemeToggle />
                    <Dropdown width="w-56">
                        <template #trigger="{ toggle }">
                            <button type="button" class="btn-icon shrink-0" aria-label="Account" @click="toggle">
                                <img v-if="user.avatar_url" :src="user.avatar_url" :alt="user.name" class="size-8 rounded-full object-cover" />
                                <span v-else class="inline-flex size-8 items-center justify-center rounded bg-white/20 text-xs font-bold text-white">{{ user.initials }}</span>
                            </button>
                        </template>
                        <div class="px-3.5 py-3">
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ user.name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ user.email }}</p>
                        </div>
                        <div class="my-1 h-px bg-slate-100 dark:bg-white/5" />
                        <Link href="/profile" class="flex items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5"><User class="size-4" /> {{ t('Profile') }}</Link>
                        <button v-if="user.is_admin" type="button" class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-slate-700 transition hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5" @click="openHub({ name: 'Settings' })"><Settings class="size-4" /> {{ t('Settings') }}</button>
                        <button type="button" class="flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-3.5 py-2.5 text-sm text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10" @click="logout"><LogOut class="size-4" /> {{ t('Sign out') }}</button>
                    </Dropdown>
                </div>
            </header>

            <!-- Offline banner -->
            <Transition name="slide-down">
                <div v-if="!network.online" class="border-b border-amber-500/20 bg-amber-500/10 px-4 py-2 text-center text-xs font-medium text-amber-800 lg:px-8 dark:text-amber-200">
                    <WifiOff class="mr-1 inline size-3.5 -translate-y-px" />
                    You're offline. Changes are saved on this device and will sync automatically when you reconnect.
                </div>
            </Transition>

            <!-- ================================ Content ================================ -->
            <main class="flex-1 px-3 pt-3 pb-24 lg:px-5 lg:pt-4 lg:pb-8">
                <div class="mx-auto max-w-7xl">
                    <Transition name="page" mode="out-in">
                        <div v-if="activeHub" :key="`hub-${activeHub.name}`" class="space-y-6">
                            <div class="flex items-center justify-between border-b border-[#d5e0d8] pb-3 dark:border-white/10">
                                <div class="flex items-center gap-3">
                                    <div class="flex size-10 items-center justify-center rounded-xl bg-[#006a4e]/10 text-[#006a4e] dark:bg-emerald-500/15 dark:text-emerald-300">
                                        <component :is="activeHub.icon" class="size-5" />
                                    </div>
                                    <div>
                                        <h1 class="text-lg font-bold text-slate-900 dark:text-white">{{ t(activeHub.name) }}</h1>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ t('Select a module to continue') }}</p>
                                    </div>
                                </div>
                            </div>

                            <div v-for="section in hubSections" :key="section.title" class="space-y-3">
                                <h2 class="text-xs font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                                    {{ t(section.title) }}
                                </h2>
                                <div class="grid grid-cols-3 gap-2 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
                                    <template v-for="card in section.items" :key="`${card.switchTo ?? card.href}-${card.name}`">
                                        <button
                                            v-if="card.switchTo !== undefined"
                                            type="button"
                                            class="group flex cursor-pointer flex-col justify-between rounded-xl border bg-white p-2.5 text-left shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-[#006a4e]/40 hover:shadow-md sm:p-4 dark:bg-[#13201b] dark:hover:border-emerald-500/40"
                                            :class="card.active ? 'border-[#006a4e] ring-1 ring-[#006a4e]/25 dark:border-emerald-500' : 'border-[#d5e0d8] dark:border-white/10'"
                                            @click="switchBranch(card.switchTo); activeHubName = null"
                                        >
                                            <div class="hidden size-8 items-center justify-center rounded-lg bg-[#006a4e]/10 text-[#006a4e] transition duration-200 group-hover:bg-[#006a4e] group-hover:text-white sm:flex sm:size-10 dark:bg-emerald-500/15 dark:text-emerald-300">
                                                <component :is="card.icon" class="size-4 sm:size-5" />
                                            </div>
                                            <div class="sm:mt-3">
                                                <p class="line-clamp-2 text-xs leading-tight font-semibold text-slate-900 sm:text-sm dark:text-white">{{ t(card.name) }}</p>
                                                <p class="mt-1 hidden line-clamp-2 text-xs text-slate-500 sm:block dark:text-slate-400">{{ t(section.title) }}</p>
                                            </div>
                                        </button>
                                        <Link
                                            v-else
                                            :href="card.href"
                                            class="group flex-col justify-between rounded-xl border bg-white p-2.5 text-left shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-[#006a4e]/40 hover:shadow-md sm:p-4 dark:bg-[#13201b] dark:hover:border-emerald-500/40"
                                            :class="[
                                                card.hideOnMobile ? 'hidden md:flex' : 'flex',
                                                isActive(page.url, card.href) ? 'border-[#006a4e] ring-1 ring-[#006a4e]/25 dark:border-emerald-500' : 'border-[#d5e0d8] dark:border-white/10',
                                            ]"
                                            @click="activeHubName = null"
                                        >
                                            <div class="hidden size-8 items-center justify-center rounded-lg bg-[#006a4e]/10 text-[#006a4e] transition duration-200 group-hover:bg-[#006a4e] group-hover:text-white sm:flex sm:size-10 dark:bg-emerald-500/15 dark:text-emerald-300">
                                                <component :is="card.icon" class="size-4 sm:size-5" />
                                            </div>
                                            <div class="sm:mt-3">
                                                <p class="line-clamp-2 text-xs leading-tight font-semibold text-slate-900 sm:text-sm dark:text-white">{{ t(card.name) }}</p>
                                                <p class="mt-1 hidden line-clamp-2 text-xs text-slate-500 sm:block dark:text-slate-400">{{ t(section.title) }}</p>
                                            </div>
                                        </Link>
                                    </template>
                                </div>
                            </div>
                        </div>
                        <div v-else :key="page.component"><slot /></div>
                    </Transition>
                </div>
            </main>

        </div>

        <BottomNav :menu-open="mobileOpen" :active-hub="activeHubName" @menu="toggleMobile" @hub="(name) => { activeHubName = name; mobileOpen = false; }" />
        <MessengerDock />
        <InstallBanner />
        <ToastContainer />
    </div>
</template>
