<script setup>
import { ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { CalendarCheck, Plus, UserPlus, Wallet, X } from 'lucide-vue-next';
import { useAdminLang } from '../Utils/adminLang';
import { bottomNav, isBranchActive, sidebarNav } from '../Utils/navigation';

const props = defineProps({
    menuOpen: { type: Boolean, default: false },
    activeHub: { type: String, default: null },
});

defineEmits(['menu', 'hub']);

const { t } = useAdminLang();
const page = usePage();
const plusOpen = ref(false);

watch(() => page.url, () => {
    plusOpen.value = false;
});

const quickActions = [
    { name: 'Attendance', href: '/attendance', icon: CalendarCheck },
    { name: 'Admit student', href: '/students/create', icon: UserPlus },
    { name: 'Collect fee', href: '/fees', icon: Wallet },
];

function isHubItemActive(hubName) {
    if (props.activeHub) return props.activeHub === hubName;
    const item = sidebarNav.find((i) => i.name === hubName);
    return item ? isBranchActive(page.url, item) : false;
}
</script>

<template>
    <div v-if="plusOpen" class="fixed inset-0 z-30 lg:hidden" @click="plusOpen = false" />

    <nav class="pb-safe fixed inset-x-0 bottom-0 z-40 border-t-4 border-[#F42A41] bg-[#06382c] lg:hidden" aria-label="Primary">
        <div
            v-if="plusOpen"
            class="absolute right-3 bottom-full mb-2 w-48 overflow-hidden rounded-xl border border-[#d5e0d8] bg-white shadow-xl dark:border-white/15 dark:bg-[#13201b]"
        >
            <Link
                v-for="action in quickActions"
                :key="action.href"
                :href="action.href"
                class="flex items-center gap-3 px-4 py-3 text-sm font-medium text-slate-800 transition hover:bg-[#006a4e]/10 dark:text-slate-100 dark:hover:bg-emerald-500/15"
                @click="plusOpen = false"
            >
                <component :is="action.icon" class="size-4 text-[#006a4e] dark:text-emerald-400" />
                <span>{{ t(action.name) }}</span>
            </Link>
        </div>

        <div class="mx-auto flex items-center justify-around px-1 py-1">
            <button
                v-for="item in bottomNav"
                :key="item.hub"
                type="button"
                class="group relative flex min-w-0 flex-1 flex-col items-center gap-0.5 py-1.5 text-[11px] font-medium transition"
                :class="isHubItemActive(item.hub) ? 'text-white' : 'text-emerald-50/70'"
                @click="plusOpen = false; $emit('hub', item.hub)"
            >
                <span class="relative inline-flex h-8 w-full max-w-12 items-center justify-center">
                    <component :is="item.icon" class="size-5" :stroke-width="isHubItemActive(item.hub) ? 2.4 : 1.9" />
                </span>
                <span class="truncate">{{ t(item.name) }}</span>
            </button>

            <button
                type="button"
                class="group relative flex min-w-0 flex-1 flex-col items-center gap-0.5 py-1.5 text-[11px] font-medium transition"
                :class="plusOpen ? 'text-white' : 'text-emerald-50/70'"
                aria-label="Quick actions"
                :aria-expanded="plusOpen"
                @click="plusOpen = !plusOpen"
            >
                <span class="relative inline-flex h-8 w-full max-w-12 items-center justify-center">
                    <component :is="plusOpen ? X : Plus" class="size-5" :stroke-width="2.2" />
                </span>
                <span class="truncate">{{ t('Add') }}</span>
            </button>
        </div>
    </nav>
</template>
