<script setup>
import { Head, useForm, router } from '@inertiajs/vue3';

const props = defineProps({ school: Object, cname_target: String });

const form = useForm({
    custom_domain: props.school.custom_domain || '',
});
</script>

<template>
    <Head title="Custom domain" />
    <div class="mx-auto max-w-2xl space-y-6">
        <div>
            <h1 class="text-2xl font-black text-slate-900 dark:text-white">Custom domain</h1>
            <p class="mt-1 text-sm text-slate-500">Default URL: <a :href="school.url" class="text-emerald-700" target="_blank">{{ school.url }}</a></p>
        </div>

        <form class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5 dark:border-white/10 dark:bg-slate-900" @submit.prevent="form.post('/settings/domain')">
            <div>
                <label class="text-xs font-semibold uppercase text-slate-500">Custom domain</label>
                <input v-model="form.custom_domain" placeholder="www.myschool.edu.bd" class="mt-1 w-full rounded-xl border border-slate-200 px-3 py-2.5 dark:border-white/10 dark:bg-slate-800" />
                <p v-if="form.errors.custom_domain" class="mt-1 text-sm text-rose-600">{{ form.errors.custom_domain }}</p>
            </div>
            <ol class="list-decimal space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-300">
                <li>Create a CNAME record pointing to <code class="rounded bg-slate-100 px-1 dark:bg-slate-800">{{ cname_target }}</code></li>
                <li>Optional: host verify file at <code class="rounded bg-slate-100 px-1 dark:bg-slate-800">/saas-domain-verify.txt</code> with token <code class="break-all">{{ school.domain_verify_token }}</code></li>
                <li>Click Verify after DNS propagates</li>
            </ol>
            <div class="flex flex-wrap gap-3">
                <button class="rounded-xl bg-emerald-600 px-4 py-2.5 font-semibold text-white" :disabled="form.processing">Save domain</button>
                <button type="button" class="rounded-xl border border-slate-200 px-4 py-2.5 font-semibold dark:border-white/10" @click="router.post('/settings/domain/verify')">Verify now</button>
            </div>
            <p v-if="school.domain_verified_at" class="text-sm text-emerald-700">Verified at {{ school.domain_verified_at }}</p>
            <p v-else-if="school.custom_domain" class="text-sm text-amber-600">Saved but not verified yet.</p>
        </form>
    </div>
</template>
