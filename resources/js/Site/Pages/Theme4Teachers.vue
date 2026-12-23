<script setup>
import { computed, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import SiteLink from '../Components/SiteLink.vue';

const props = defineProps({ title: String, teachers: Array });
const AVATAR = '/icons/icon.svg';
const PER_PAGE = 20;
const page = ref(1);
const lastPage = computed(() => Math.max(1, Math.ceil((props.teachers?.length || 0) / PER_PAGE)));
const rows = computed(() => (props.teachers || []).slice((page.value - 1) * PER_PAGE, page.value * PER_PAGE));
watch(() => props.teachers, () => { page.value = 1; });
function goTo(n) {
    if (n < 1 || n > lastPage.value) return;
    page.value = n;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}
</script>

<template>
    <Head :title="title" />
    <div class="archive-page">
        <div class="row">
            <div class="col-lg-12 col-md-12">
                <div class="video-p-title">
                    {{ title || 'শিক্ষক মণ্ডলী' }}
                    <div class="icon-class">
                        <img src="/site/theme4/assets/images/icon-image.png" alt="">
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th scope="col">Teacher Name</th>
                                <th scope="col">Mobile Number</th>
                                <th scope="col">Designation</th>
                                <th scope="col">Image</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(t, i) in rows" :key="t.url || i">
                                <td class="wrpper" scope="row" width="25%">
                                    <SiteLink :href="t.url || '#'">{{ t.name }}</SiteLink>
                                </td>
                                <td class="wrpper" width="25%">
                                    <a v-if="t.phone" :href="`tel:${t.phone}`">{{ t.phone }}</a>
                                    <span v-else>—</span>
                                </td>
                                <td class="wrpper" width="25%">{{ t.designation || '—' }}</td>
                                <td class="wrpper" width="15%">
                                    <div class="image">
                                        <SiteLink :href="t.url || '#'">
                                            <img :src="t.photo || AVATAR" :alt="t.name">
                                        </SiteLink>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="!teachers?.length">
                                <td class="wrpper" colspan="4">কোনো শিক্ষক পাওয়া যায়নি।</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="lastPage > 1" class="text-center" style="margin-top: 16px;">
                    <button type="button" class="btn btn-sm btn-dark" :disabled="page <= 1" @click="goTo(page - 1)">পূর্ববর্তী</button>
                    <span style="margin: 0 12px;">{{ page }} / {{ lastPage }}</span>
                    <button type="button" class="btn btn-sm btn-dark" :disabled="page >= lastPage" @click="goTo(page + 1)">পরবর্তী</button>
                </div>
            </div>
        </div>
    </div>
</template>
