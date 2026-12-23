<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, Plus } from 'lucide-vue-next';
import { useAdminLang } from '../Utils/adminLang';
import { bottomNav, isActive } from '../Utils/navigation';

defineProps({
    menuOpen: { type: Boolean, default: false },
});

defineEmits(['menu']);

const { t } = useAdminLang();
const page = usePage();
const unread = computed(() => page.props.notifications?.unread ?? 0);

const left = bottomNav.slice(0, 2);
const right = bottomNav.slice(2);
</script>

<template>
    <nav class="pb-safe fixed inset-x-0 bottom-0 z-40 border-t-4 border-[#F42A41] bg-[#06382c] lg:hidden" aria-label="Primary">
        <div class="mx-auto flex max-w-md items-end justify-between px-1 py-1">
            <Link
                v-for="item in left"
                :key="item.href"
                :href="item.href"
                preserve-scroll
                class="group relative flex min-w-0 flex-1 flex-col items-center gap-0.5 py-1.5 text-[11px] font-medium transition"
                :class="isActive(page.url, item.href) ? 'text-white' : 'text-emerald-50/70'"
                :aria-current="isActive(page.url, item.href) ? 'page' : undefined"
            >
                <span class="relative inline-flex h-8 w-full max-w-12 items-center justify-center">
                    <component :is="item.icon" class="size-5" :stroke-width="isActive(page.url, item.href) ? 2.4 : 1.9" />
                </span>
                {{ t(item.name) }}
            </Link>

            <Link
                href="/students/create"
                class="relative -mt-5 flex size-12 shrink-0 items-center justify-center rounded-full bg-[#F42A41] text-white shadow-md"
                aria-label="New student"
            >
                <Plus class="size-6" :stroke-width="2.4" />
            </Link>

            <Link
                v-for="item in right"
                :key="item.href"
                :href="item.href"
                preserve-scroll
                class="group relative flex min-w-0 flex-1 flex-col items-center gap-0.5 py-1.5 text-[11px] font-medium transition"
                :class="isActive(page.url, item.href) ? 'text-white' : 'text-emerald-50/70'"
                :aria-current="isActive(page.url, item.href) ? 'page' : undefined"
            >
                <span class="relative inline-flex h-8 w-full max-w-12 items-center justify-center">
                    <component :is="item.icon" class="size-5" :stroke-width="isActive(page.url, item.href) ? 2.4 : 1.9" />
                    <span v-if="item.badge === 'notifications' && unread > 0" class="absolute top-0 right-1 flex min-w-4 items-center justify-center rounded-full bg-[#F42A41] px-1 text-[10px] leading-4 font-bold text-white">
                        {{ unread > 9 ? '9+' : unread }}
                    </span>
                </span>
                {{ t(item.name) }}
            </Link>

            <button
                type="button"
                class="group relative flex min-w-0 flex-1 flex-col items-center gap-0.5 py-1.5 text-[11px] font-medium transition"
                :class="menuOpen ? 'text-white' : 'text-emerald-50/70'"
                aria-label="Menu"
                :aria-expanded="menuOpen"
                @click="$emit('menu')"
            >
                <span class="relative inline-flex h-8 w-full max-w-12 items-center justify-center">
                    <Menu class="size-5" :stroke-width="menuOpen ? 2.4 : 1.9" />
                </span>
                {{ t('Menu') }}
            </button>
        </div>
    </nav>
</template>
