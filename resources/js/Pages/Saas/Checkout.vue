<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import SaasLayout from '../../Layouts/SaasLayout.vue';

defineOptions({ layout: SaasLayout });

const props = defineProps({ packages: Array, selected: Object, methods: { type: Array, default: () => [] } });

const form = useForm({
    package_id: props.selected?.id ?? props.packages?.[0]?.id,
    school_name: '',
    school_slug: '',
    buyer_name: '',
    buyer_email: '',
    buyer_phone: '',
    payment_method: props.methods?.[0]?.key || 'manual',
});

watch(() => form.school_name, (v) => {
    if (!form.school_slug || form.school_slug.length < 3) {
        form.school_slug = String(v || '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 40);
    }
});

function submit() {
    form.post('/checkout');
}
</script>

<template>
    <Head title="Checkout" />
    <div class="mx-auto max-w-xl px-4 py-16">
        <h1 class="text-3xl font-black text-indigo-950">স্কুল রেজিস্ট্রেশন</h1>
        <form class="mt-8 space-y-4" @submit.prevent="submit">
            <div>
                <label class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Package</label>
                <select v-model="form.package_id" class="mt-1 w-full rounded-xl border border-violet-200 bg-white px-3 py-2.5 text-slate-900">
                    <option v-for="p in packages" :key="p.id" :value="p.id">{{ p.name }} — ৳{{ Number(p.price).toLocaleString() }}</option>
                </select>
            </div>
            <div>
                <label class="text-xs font-semibold tracking-wide text-slate-400 uppercase">School name</label>
                <input v-model="form.school_name" required class="mt-1 w-full rounded-xl border border-violet-200 bg-white px-3 py-2.5 text-slate-900" />
                <p v-if="form.errors.school_name" class="mt-1 text-sm text-rose-400">{{ form.errors.school_name }}</p>
            </div>
            <div>
                <label class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Subdomain slug</label>
                <input v-model="form.school_slug" class="mt-1 w-full rounded-xl border border-violet-200 bg-white px-3 py-2.5 text-slate-900" placeholder="my-school" />
                <p class="mt-1 text-xs text-slate-500">Your school will open at {slug}.your-domain.com</p>
                <p v-if="form.errors.school_slug" class="mt-1 text-sm text-rose-400">{{ form.errors.school_slug }}</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Your name</label>
                    <input v-model="form.buyer_name" required class="mt-1 w-full rounded-xl border border-violet-200 bg-white px-3 py-2.5 text-slate-900" />
                </div>
                <div>
                    <label class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Phone</label>
                    <input v-model="form.buyer_phone" class="mt-1 w-full rounded-xl border border-violet-200 bg-white px-3 py-2.5 text-slate-900" />
                </div>
            </div>
            <div>
                <label class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Email</label>
                <input v-model="form.buyer_email" type="email" required class="mt-1 w-full rounded-xl border border-violet-200 bg-white px-3 py-2.5 text-slate-900" />
            </div>
            <div>
                <label class="text-xs font-semibold tracking-wide text-slate-400 uppercase">Payment</label>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    <label v-for="method in methods" :key="method.key" class="flex cursor-pointer items-center gap-2 rounded-xl border border-violet-200 bg-white p-3" :class="form.payment_method===method.key && 'border-violet-500'">
                        <input v-model="form.payment_method" type="radio" :value="method.key" /> {{ method.label }}
                    </label>
                </div>
                <p v-if="form.errors.payment_method" class="mt-1 text-sm text-rose-400">{{ form.errors.payment_method }}</p>
            </div>
            <button type="submit" :disabled="form.processing" class="w-full rounded-xl bg-violet-600 py-3 font-bold text-white hover:bg-violet-500 disabled:opacity-60">
                {{ form.processing ? 'Processing…' : 'Continue' }}
            </button>
        </form>
    </div>
</template>
