<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { Package, Receipt, Warehouse } from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatMoney } from '../../../Utils/format';

defineProps({
    stats: { type: Array, required: true },
    stocks: { type: Array, required: true },
    funds: { type: Array, required: true },
});
</script>

<template>
    <Head title="Inventory" />
    <PageHeader title="Inventory" subtitle="Stock, purchases, warehouses, suppliers and fund payments.">
        <template #actions>
            <Link href="/inventory/masters" class="btn btn-secondary"><Warehouse class="size-4" /> Masters</Link>
            <Link href="/inventory/purchases" class="btn btn-secondary"><Receipt class="size-4" /> Purchases</Link>
            <Link href="/inventory/distributions" class="btn btn-primary"><Package class="size-4" /> Distribute</Link>
        </template>
    </PageHeader>

    <section class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
        <div v-for="s in stats" :key="s.label" class="card p-4">
            <p class="text-xs font-semibold tracking-wide text-slate-400 uppercase">{{ s.label }}</p>
            <p class="mt-1 text-xl font-bold text-slate-900 dark:text-white">
                {{ s.money ? formatMoney(s.value, true) : s.value }}
            </p>
        </div>
    </section>

    <div class="grid gap-4 lg:grid-cols-[1.4fr_1fr]">
        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 dark:border-white/5">
                <h2 class="font-semibold text-slate-900 dark:text-white">Stock by warehouse</h2>
                <p class="text-xs text-slate-500">Lines at or below reorder level are highlighted.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-white/[0.03]">
                        <tr>
                            <th class="px-4 py-3">Item</th>
                            <th class="px-4 py-3">Warehouse</th>
                            <th class="px-4 py-3">Qty</th>
                            <th class="px-4 py-3">Reorder</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        <tr v-for="row in stocks" :key="row.id" :class="row.low ? 'bg-amber-50/70 dark:bg-amber-500/5' : ''">
                            <td class="px-4 py-3">
                                <p class="font-medium">{{ row.item }}</p>
                                <p class="text-xs text-slate-400">{{ row.sku || row.category || '—' }} · {{ row.unit }}</p>
                            </td>
                            <td class="px-4 py-3">{{ row.warehouse }}</td>
                            <td class="px-4 py-3 font-semibold">{{ row.quantity }}</td>
                            <td class="px-4 py-3">{{ row.reorder_level }}</td>
                        </tr>
                        <tr v-if="!stocks.length">
                            <td colspan="4" class="px-4 py-10 text-center text-slate-400">No stock yet. Record a purchase to add items.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 dark:border-white/5">
                <h2 class="font-semibold text-slate-900 dark:text-white">Purchase funds</h2>
                <p class="text-xs text-slate-500">Payments deduct from these balances.</p>
            </div>
            <ul class="divide-y divide-slate-100 dark:divide-white/5">
                <li v-for="f in funds" :key="f.id" class="flex items-center justify-between px-5 py-3 text-sm">
                    <div>
                        <p class="font-medium">{{ f.name }}</p>
                        <p class="text-xs text-slate-400">{{ f.is_active ? 'Active' : 'Inactive' }}</p>
                    </div>
                    <p class="font-semibold">{{ formatMoney(f.balance, true) }}</p>
                </li>
                <li v-if="!funds.length" class="px-5 py-8 text-center text-sm text-slate-400">
                    No funds yet.
                    <Link href="/inventory/masters" class="font-semibold text-brand-600">Create a fund</Link>
                </li>
            </ul>
        </section>
    </div>
</template>
