<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import PageHeader from '../../../Components/PageHeader.vue';
import { formatDate, formatMoney } from '../../../Utils/format';

const props = defineProps({
    filters: { type: Object, required: true },
    stats: { type: Array, required: true },
    recent: { type: Array, required: true },
});

const from = ref(props.filters.from);
const to = ref(props.filters.to);
watch([from, to], () => router.get('/accounts', { from: from.value, to: to.value }, { preserveState: true, replace: true }));
</script>

<template>
    <Head title="Accounts" />
    <PageHeader title="Accounts" subtitle="Fee collection plus other income and expenses.">
        <template #actions>
            <Link href="/r/transactions" class="btn btn-secondary">Income & expenses</Link>
            <Link href="/fees" class="btn btn-primary">Fees</Link>
        </template>
    </PageHeader>

    <div class="mb-4 flex flex-wrap gap-2">
        <input v-model="from" type="date" class="input w-auto" />
        <input v-model="to" type="date" class="input w-auto" />
    </div>

    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div v-for="s in stats" :key="s.label" class="card p-4">
            <p class="text-xs font-medium text-slate-500 uppercase">{{ s.label }}</p>
            <p class="mt-1 text-xl font-bold">{{ formatMoney(s.value, true) }}</p>
        </div>
    </div>

    <section class="card overflow-hidden">
        <h3 class="px-4 pt-4 font-semibold">Recent ledger</h3>
        <ul class="divide-y divide-slate-100 dark:divide-white/5">
            <li v-for="t in recent" :key="t.id" class="flex justify-between gap-3 px-4 py-3 text-sm">
                <div>
                    <p class="font-medium">{{ t.category }}</p>
                    <p class="text-xs text-slate-400">{{ formatDate(t.date) }}{{ t.note ? ` · ${t.note}` : '' }}</p>
                </div>
                <p :class="t.type === 'income' ? 'text-emerald-600' : 'text-rose-600'">{{ t.type === 'income' ? '+' : '−' }}{{ formatMoney(t.amount, true) }}</p>
            </li>
            <li v-if="!recent.length" class="px-4 py-8 text-center text-slate-400">No movements in this range.</li>
        </ul>
    </section>
</template>
