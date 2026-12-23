<script setup>
import { Head, router } from '@inertiajs/vue3';
import PlatformLayout from '../../../Layouts/PlatformLayout.vue';

defineOptions({ layout: PlatformLayout });
defineProps({ orders: Object, filters: Object });

function approve(id) { router.post(`/platform/orders/${id}/approve`); }
function reject(id) { router.post(`/platform/orders/${id}/reject`); }
</script>

<template>
    <Head title="Orders" />
    <h1 class="text-2xl font-black">Package orders</h1>
    <div class="mt-6 overflow-x-auto rounded-2xl bg-white shadow-sm dark:bg-slate-900">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b text-xs uppercase text-slate-500">
                <tr><th class="px-4 py-3">Order</th><th>School</th><th>Buyer</th><th>Amount</th><th>Method</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                <tr v-for="o in orders.data" :key="o.id" class="border-b border-slate-100 dark:border-white/5">
                    <td class="px-4 py-3 font-mono text-xs">{{ o.order_number }}</td>
                    <td>{{ o.school_name }}</td>
                    <td>{{ o.buyer_name }}<div class="text-xs text-slate-400">{{ o.buyer_email }}</div></td>
                    <td>৳{{ Number(o.amount).toLocaleString() }}</td>
                    <td>{{ o.payment_method }}</td>
                    <td class="capitalize">{{ o.status }}</td>
                    <td class="space-x-2 px-4 py-3 text-right">
                        <button v-if="['pending','paid'].includes(o.status) && !o.school_id" class="text-emerald-700" @click="approve(o.id)">Approve</button>
                        <button v-if="o.status === 'pending'" class="text-rose-600" @click="reject(o.id)">Reject</button>
                        <span v-if="o.school" class="text-xs text-slate-500">{{ o.school.slug }}</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
