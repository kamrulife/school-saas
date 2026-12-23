<script setup>
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import SiteLink from '../Components/SiteLink.vue';

const props = defineProps({ title: String, notices: Array, categories: Array });
const search = ref('');
const current = ref(1);
const perPage = 20;

const filtered = computed(() => {
    const term = search.value.toLowerCase().trim();
    return (props.notices || []).filter((n) => !term || String(n.title || '').toLowerCase().includes(term));
});
watch(search, () => { current.value = 1; });
const totalPages = computed(() => Math.max(1, Math.ceil(filtered.value.length / perPage) || 1));
const rows = computed(() => filtered.value.slice((current.value - 1) * perPage, current.value * perPage));

function fmtDate(value) {
    if (!value) return '—';
    const d = new Date(value);
    if (Number.isNaN(d.getTime())) return value;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    return `${String(d.getDate()).padStart(2, '0')}.${months[d.getMonth()]}.${d.getFullYear()}`;
}

function noticeUrl(n) {
    return n.viewUrl || n.url || '#';
}

/** Prefer attached file; fall back to notice page so the Download control always matches school2. */
function downloadUrl(n) {
    return n.file || n.download || noticeUrl(n);
}
</script>

<template>
    <Head :title="title" />
    <div class="archive-page">
        <div class="row">
            <div class="col-lg-12 col-md-12">
                <div class="video-p-title">
                    {{ title || 'নোটিশ' }}
                    <div class="icon-class">
                        <img src="/site/theme4/assets/images/icon-image.png" alt="">
                    </div>
                </div>
                <div class="mb-3">
                    <input v-model="search" type="search" class="form-control" placeholder="নোটিশ খুঁজুন...">
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th scope="col">Date</th>
                                <th scope="col">Title</th>
                                <th scope="col">View</th>
                                <th scope="col">Download</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(n, i) in rows" :key="noticeUrl(n) + i">
                                <th class="wrpper" scope="row">{{ fmtDate(n.date || n.published_at) }}</th>
                                <td class="wrpper">{{ n.title }}</td>
                                <td class="wrpper archive-btn view-btn">
                                    <SiteLink :href="noticeUrl(n)">View <span><i class="las la-eye"></i></span></SiteLink>
                                </td>
                                <td class="wrpper archive-btn view-btn">
                                    <a :href="downloadUrl(n)" target="_blank" rel="noopener" :download="n.file || n.download ? '' : undefined">
                                        Download <span><i class="las la-download"></i></span>
                                    </a>
                                </td>
                            </tr>
                            <tr v-if="!filtered.length">
                                <td class="wrpper" colspan="4">কোনো নোটিশ পাওয়া যায়নি।</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="totalPages > 1" class="text-center" style="margin-top: 16px;">
                    <button type="button" class="btn btn-sm btn-dark" :disabled="current <= 1" @click="current--">পূর্ববর্তী</button>
                    <span style="margin: 0 12px;">{{ current }} / {{ totalPages }}</span>
                    <button type="button" class="btn btn-sm btn-dark" :disabled="current >= totalPages" @click="current++">পরবর্তী</button>
                </div>
            </div>
        </div>
    </div>
</template>
