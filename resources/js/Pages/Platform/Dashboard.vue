<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Building2, Clock3, Package, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';
import PlatformLayout from '../../Layouts/PlatformLayout.vue';

defineOptions({ layout: PlatformLayout });

const props = defineProps({
    stats: { type: Object, required: true },
    recent_orders: { type: Array, default: () => [] },
    recent_schools: { type: Array, default: () => [] },
});

const user = computed(() => usePage().props.auth?.user);
const today = new Date().toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });

const cards = computed(() => [
    { label: 'Schools', value: props.stats.schools, hint: `${props.stats.trial_schools || 0} on trial`, icon: Building2, tone: 'bg-violet-50 text-violet-700' },
    { label: 'Active', value: props.stats.active_schools, hint: `${props.stats.packages || 0} packages`, icon: Package, tone: 'bg-emerald-50 text-emerald-700' },
    { label: 'Pending orders', value: props.stats.pending_orders, hint: 'Waiting for review', icon: Clock3, tone: 'bg-amber-50 text-amber-700' },
    { label: 'Collected', value: money(props.stats.revenue), hint: 'Paid and approved', icon: Wallet, tone: 'bg-indigo-50 text-indigo-700' },
]);

function money(amount) {
    return `৳${Number(amount || 0).toLocaleString('en-BD')}`;
}

function when(value) {
    if (!value) return '';
    return new Date(value).toLocaleDateString('en-GB', { day: 'numeric', month: 'short' });
}

function badge(status) {
    const key = String(status || '').toLowerCase();
    if (['active', 'approved', 'paid'].includes(key)) return 'bg-emerald-50 text-emerald-700';
    if (['trial', 'pending'].includes(key)) return 'bg-amber-50 text-amber-700';
    if (['suspended', 'rejected', 'cancelled'].includes(key)) return 'bg-rose-50 text-rose-700';
    return 'bg-slate-100 text-slate-600';
}
</script>

<template>
    <Head title="Platform dashboard" />

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-medium text-violet-700">{{ today }}</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 dark:text-white">{{ user?.name || 'Super Admin' }}</h1>
            <p class="mt-1 text-sm text-slate-500">স্কুল, প্যাকেজ এবং অর্ডার এক নজরে।</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <Link href="/platform/orders" class="rounded-xl bg-violet-700 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-800">Review orders</Link>
            <Link href="/" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50" target="_blank">View site</Link>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article v-for="card in cards" :key="card.label" class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-white/10 dark:bg-slate-900">
            <div class="flex items-start justify-between">
                <p class="text-sm font-medium text-slate-500">{{ card.label }}</p>
                <span class="flex h-9 w-9 items-center justify-center rounded-xl" :class="card.tone">
                    <component :is="card.icon" class="size-4" />
                </span>
            </div>
            <p class="mt-3 text-3xl font-bold tracking-tight">{{ card.value }}</p>
            <p class="mt-1 text-xs text-slate-400">{{ card.hint }}</p>
        </article>
    </div>

    <div v-if="stats.pending_orders > 0" class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <span>{{ stats.pending_orders }} order{{ stats.pending_orders === 1 ? '' : 's' }} still need approval.</span>
        <Link href="/platform/orders" class="font-semibold underline">Open orders</Link>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/10">
                <h2 class="font-semibold">Recent schools</h2>
                <Link href="/platform/schools" class="text-sm font-semibold text-violet-700">View all</Link>
            </div>
            <ul v-if="recent_schools.length" class="divide-y divide-slate-100 dark:divide-white/10">
                <li v-for="school in recent_schools" :key="school.id" class="flex items-center justify-between gap-3 px-5 py-3.5">
                    <div class="min-w-0">
                        <div class="truncate font-semibold">{{ school.name }}</div>
                        <div class="truncate text-xs text-slate-400">{{ school.slug }} · {{ school.package || 'No package' }}</div>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize" :class="badge(school.status)">{{ school.status }}</span>
                        <div class="mt-1 text-[11px] text-slate-400">{{ when(school.created_at) }}</div>
                    </div>
                </li>
            </ul>
            <p v-else class="px-5 py-10 text-center text-sm text-slate-400">No schools yet.</p>
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4 dark:border-white/10">
                <h2 class="font-semibold">Recent orders</h2>
                <Link href="/platform/orders" class="text-sm font-semibold text-violet-700">View all</Link>
            </div>
            <ul v-if="recent_orders.length" class="divide-y divide-slate-100 dark:divide-white/10">
                <li v-for="order in recent_orders" :key="order.id" class="flex items-center justify-between gap-3 px-5 py-3.5">
                    <div class="min-w-0">
                        <div class="truncate font-semibold">{{ order.school_name }}</div>
                        <div class="truncate text-xs text-slate-400">{{ order.order_number }} · {{ order.package || order.buyer_name }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm font-semibold">{{ money(order.amount) }}</div>
                        <span class="mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-semibold capitalize" :class="badge(order.status)">{{ order.status }}</span>
                    </div>
                </li>
            </ul>
            <p v-else class="px-5 py-10 text-center text-sm text-slate-400">No orders yet.</p>
        </section>
    </div>
</template>
