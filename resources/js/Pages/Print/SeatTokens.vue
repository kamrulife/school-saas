<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    exam: { type: Object, required: true },
    school: { type: Object, required: true },
    tokens: { type: Array, required: true },
});

const pages = computed(() => {
    const groups = [];
    for (let i = 0; i < props.tokens.length; i += 18) {
        groups.push(props.tokens.slice(i, i + 18));
    }
    return groups;
});

function place(token) {
    return `কক্ষ ${token.room} · সারি ${token.row} · আসন ${token.seat_no}`;
}
</script>

<template>
    <Head title="সিট টোকেন">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@500;600;700&display=swap">
    </Head>

    <p v-if="!tokens.length" class="empty">এই সিট প্লানে কোনো শিক্ষার্থী নেই।</p>

    <section v-for="(group, pageIndex) in pages" :key="pageIndex" class="token-page">
        <article v-for="(token, index) in group" :key="`${pageIndex}-${index}`" class="token">
            <header>
                <img v-if="school.logo" :src="school.logo" alt="">
                <strong>{{ school.name }}</strong>
                <em>সিট টোকেন</em>
            </header>
            <div class="body">
                <div class="photo">
                    <img v-if="token.photo_url" :src="token.photo_url" alt="">
                    <span v-else>{{ token.initial || 'শ' }}</span>
                </div>
                <ul>
                    <li><span>নাম</span><b>{{ token.name }}</b></li>
                    <li><span>রোল</span><b>{{ token.roll_no || '—' }}</b></li>
                    <li><span>শ্রেণি</span><b>{{ token.class_name || '—' }}</b></li>
                    <li><span>অবস্থান</span><b>{{ place(token) }}</b></li>
                </ul>
            </div>
        </article>
    </section>
</template>

<style>
.token-page {
    page: seat-token;
    box-sizing: border-box;
    display: grid;
    grid-template-columns: repeat(3, 66.6mm);
    grid-template-rows: repeat(6, 47.3mm);
    gap: 1.4mm;
    align-content: start;
    width: 204mm;
    height: 291mm;
    margin: 0 auto 8px;
    background: #fff;
}
.token {
    display: flex;
    min-width: 0;
    min-height: 0;
    height: 47.3mm;
    flex-direction: column;
    overflow: hidden;
    border: 1px dashed #0b3d32;
    background: #fff;
    color: #10231c;
    font-family: 'Noto Sans Bengali', 'Nirmala UI', 'Segoe UI', sans-serif;
}
.token header {
    display: flex;
    align-items: center;
    gap: 1.2mm;
    min-height: 0;
    padding: 0.8mm 1.4mm;
    background: #006a4e;
    color: #fff;
}
.token header img {
    width: 4.2mm;
    height: 4.2mm;
    flex: none;
    object-fit: contain;
    background: #fff;
    border-radius: 0.4mm;
}
.token header strong {
    min-width: 0;
    flex: 1;
    overflow: hidden;
    font-size: 7px;
    font-weight: 700;
    line-height: 1.15;
    white-space: nowrap;
    text-overflow: ellipsis;
}
.token header em {
    flex: none;
    font-size: 6.5px;
    font-style: normal;
    font-weight: 700;
}
.token .body {
    display: flex;
    min-height: 0;
    flex: 1;
    gap: 1.4mm;
    align-items: center;
    padding: 1.2mm 1.5mm 1.4mm;
}
.token .photo {
    display: flex;
    width: 16mm;
    height: 20mm;
    flex: none;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 0.3mm solid #c5d5cc;
    background: #f4f7f5;
    color: #006a4e;
    font-size: 12px;
    font-weight: 700;
}
.token .photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.token ul {
    display: flex;
    min-width: 0;
    flex: 1;
    flex-direction: column;
    justify-content: center;
    gap: 0.5mm;
    margin: 0;
    padding: 0;
    list-style: none;
}
.token li {
    display: grid;
    grid-template-columns: 9mm 1fr;
    gap: 1mm;
    align-items: baseline;
    min-width: 0;
}
.token li span {
    color: #52645c;
    font-size: 7px;
}
.token li b {
    overflow: hidden;
    font-size: 8.5px;
    font-weight: 700;
    line-height: 1.15;
    white-space: nowrap;
    text-overflow: ellipsis;
}
.empty {
    padding: 24px;
    text-align: center;
}
@page {
    size: A4 portrait;
    margin: 3mm;
}
@page seat-token {
    size: A4 portrait;
    margin: 3mm;
}
@media print {
    .token-page {
        margin: 0;
        break-after: page;
        page-break-after: always;
    }
    .token-page:last-child {
        break-after: auto;
        page-break-after: auto;
    }
    .token header,
    .token .photo {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>
