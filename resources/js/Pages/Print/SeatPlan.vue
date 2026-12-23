<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    exam: { type: Object, required: true },
    school: { type: Object, required: true },
    sheets: { type: Array, required: true },
    style: { type: String, default: 'plan1' },
});

const bangla = computed(() => props.style.endsWith('-bn'));
const layout = computed(() => (props.style.startsWith('small') ? 'small' : props.style.startsWith('plan2') ? 'list' : 'grid'));
const labels = computed(() => bangla.value
    ? {
        title: layout.value === 'small' ? 'ছোট সিট প্লান' : (layout.value === 'list' ? 'আসন পরিকল্পনা ২' : 'শিক্ষার্থী সিট প্লান'),
        room: 'কক্ষ',
        class: 'শ্রেণি',
        page: 'পৃষ্ঠা',
        board: 'ব্ল্যাকবোর্ড / শিক্ষক',
        front: '← কক্ষের সামনে →',
        vacant: 'খালি',
        col: 'কলাম',
        seated: 'বসেছে',
        total: 'মোট শিক্ষার্থী',
        order: 'রোল ক্রমে · সামনে থেকে পেছনে',
    }
    : {
        title: layout.value === 'small' ? 'Small seat plan' : (layout.value === 'list' ? 'Seat arrangement 2' : 'Student seat plan'),
        room: 'Room',
        class: 'Class',
        page: 'Page',
        board: 'Blackboard / Teacher',
        front: '← Front of room →',
        vacant: 'Vacant',
        col: 'Col',
        seated: 'Seated',
        total: 'Total students',
        order: 'Roll order · Front → back · Left → right',
    });
</script>

<template>
    <Head title="Seat plan">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@500;600;700&family=Source+Serif+4:wght@600;700&display=swap">
    </Head>

    <div class="deck">
        <div v-for="sheet in sheets" :key="sheet.meta.room + '-' + sheet.meta.page" class="sheet" :class="layout">
            <header class="head">
                <img v-if="school.logo" :src="school.logo" alt="" class="logo">
                <div class="brand">
                    <h1>{{ school.name }}</h1>
                    <p v-if="school.address || school.phone" class="addr">
                        <span v-if="school.address">{{ school.address }}</span>
                        <template v-if="school.address && school.phone"> · </template>
                        <span v-if="school.phone">{{ school.phone }}</span>
                    </p>
                </div>
            </header>

            <div class="title-bar">
                <div>
                    <h2>{{ labels.title }}</h2>
                    <p>{{ exam.name }}</p>
                </div>
                <div class="meta-box">
                    <div><span>{{ labels.room }}</span><strong>{{ sheet.meta.room }}</strong></div>
                    <div v-if="sheet.meta.class_name"><span>{{ labels.class }}</span><strong>{{ sheet.meta.class_name }}</strong></div>
                    <div><span>{{ labels.page }}</span><strong>{{ sheet.meta.page }} / {{ sheet.meta.total_pages }}</strong></div>
                </div>
            </div>

            <div class="board" aria-hidden="true">
                <span>{{ labels.board }}</span>
            </div>
            <p class="front-note">{{ labels.front }}</p>

            <table v-if="layout === 'list'" class="list">
                <thead>
                    <tr>
                        <th v-for="ci in sheet.meta.cols" :key="ci">{{ labels.col }} {{ ci }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(line, ri) in sheet.grid" :key="ri">
                        <td v-for="(seat, ci) in line" :key="`${ri}-${ci}`">
                            <template v-if="seat">
                                <b>{{ seat.roll_no || '—' }}</b>
                                <span>{{ seat.name }}</span>
                                <small>{{ seat.class_name }}{{ seat.section_name ? `-${seat.section_name}` : '' }}</small>
                            </template>
                            <em v-else>{{ labels.vacant }}</em>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div v-else class="hall" :style="{ '--cols': sheet.meta.cols }">
                <div v-for="(line, ri) in sheet.grid" :key="ri" class="row">
                    <span class="row-tag">R{{ ri + 1 }}</span>
                    <div
                        v-for="(seat, ci) in line"
                        :key="`${ri}-${ci}`"
                        class="desk"
                        :class="{ empty: !seat }"
                    >
                        <template v-if="seat">
                            <span class="roll">{{ seat.roll_no || '—' }}</span>
                            <span class="name">{{ seat.name }}</span>
                            <span class="cls">
                                {{ seat.class_name }}{{ seat.section_name ? `-${seat.section_name}` : '' }}
                            </span>
                        </template>
                        <template v-else>
                            <span class="vacant">{{ labels.vacant }}</span>
                        </template>
                    </div>
                </div>
            </div>

            <footer class="foot">
                <span>{{ labels.seated }} {{ sheet.meta.seated }} / {{ sheet.meta.capacity }} · {{ labels.total }} {{ sheet.meta.total_students }}</span>
                <span>{{ labels.order }}</span>
            </footer>
        </div>
    </div>
</template>

<style>
@page {
    size: A4 portrait;
    margin: 10mm;
}

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    background: #e8edf2;
}

.deck {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 12px 0 24px;
}

.sheet {
    width: 210mm;
    min-height: 297mm;
    margin: 0 auto;
    padding: 12mm 12mm 10mm;
    background: #fff;
    color: #0f172a;
    font-family: "Noto Sans Bengali", "Segoe UI", sans-serif;
    box-shadow: 0 10px 40px rgba(15, 23, 42, 0.12);
    page-break-after: always;
    break-after: page;
}

.sheet:last-child {
    page-break-after: auto;
    break-after: auto;
}

.head {
    display: flex;
    align-items: center;
    gap: 12px;
    border-bottom: 2px solid #0f3d4c;
    padding-bottom: 10px;
}

.logo {
    width: 52px;
    height: 52px;
    object-fit: contain;
    flex-shrink: 0;
}

.brand h1 {
    margin: 0;
    font-family: "Source Serif 4", Georgia, serif;
    font-size: 20px;
    font-weight: 700;
    color: #0f3d4c;
    line-height: 1.2;
}

.addr {
    margin: 3px 0 0;
    font-size: 11px;
    color: #475569;
}

.title-bar {
    display: flex;
    justify-content: space-between;
    gap: 16px;
    align-items: flex-end;
    margin-top: 12px;
}

.title-bar h2 {
    margin: 0;
    font-size: 15px;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    color: #0f3d4c;
}

.title-bar p {
    margin: 2px 0 0;
    font-size: 13px;
    font-weight: 600;
    color: #334155;
}

.meta-box {
    display: flex;
    gap: 10px;
    flex-shrink: 0;
}

.meta-box > div {
    min-width: 72px;
    max-width: 140px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    padding: 5px 8px;
    background: #f8fafc;
    text-align: center;
}

.meta-box span {
    display: block;
    font-size: 9px;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b;
}

.meta-box strong {
    display: block;
    margin-top: 2px;
    font-size: 12px;
    color: #0f172a;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.board {
    margin-top: 14px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(180deg, #14532d 0%, #166534 100%);
    color: #ecfdf5;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    border-radius: 4px;
    border: 2px solid #052e16;
}

.front-note {
    margin: 4px 0 10px;
    text-align: center;
    font-size: 10px;
    color: #64748b;
    letter-spacing: 0.04em;
}

.hall {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.row {
    display: grid;
    grid-template-columns: 22px repeat(var(--cols), 1fr);
    gap: 6px;
    align-items: stretch;
}

.row-tag {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 9px;
    font-weight: 700;
    color: #64748b;
}

.desk {
    min-height: 48px;
    border: 1.5px solid #334155;
    border-radius: 4px;
    padding: 4px 5px;
    background: #fff;
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 1px;
}

.desk.empty {
    border-style: dashed;
    border-color: #94a3b8;
    background: #f8fafc;
}

.roll {
    font-size: 13px;
    font-weight: 700;
    color: #0f3d4c;
    line-height: 1.1;
}

.name {
    font-size: 10px;
    font-weight: 600;
    color: #1e293b;
    line-height: 1.2;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.cls {
    font-size: 9px;
    color: #64748b;
}

.vacant {
    font-size: 10px;
    color: #94a3b8;
    text-align: center;
    font-style: italic;
}

.list {
    width: 100%;
    border-collapse: collapse;
    margin-top: 8px;
}
.list th,
.list td {
    border: 1px solid #334155;
    padding: 3px 4px;
    vertical-align: top;
    text-align: left;
}
.list th {
    background: #0f3d4c;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
}
.list td b {
    display: block;
    font-size: 12px;
    color: #0f3d4c;
}
.list td span,
.list td small,
.list td em {
    display: block;
    font-size: 9px;
    line-height: 1.2;
}
.list td em {
    color: #94a3b8;
    font-style: italic;
}
.sheet.small {
    padding: 6mm;
}
.sheet.small .logo {
    width: 36px;
    height: 36px;
}
.sheet.small .brand h1 {
    font-size: 16px;
}
.sheet.small .board {
    height: 18px;
    margin-top: 6px;
    font-size: 9px;
}
.sheet.small .hall {
    gap: 3px;
}
.sheet.small .row {
    gap: 3px;
}
.sheet.small .desk {
    min-height: 26px;
    padding: 1px 3px;
}
.sheet.small .roll {
    font-size: 10px;
}
.sheet.small .name {
    font-size: 8px;
    -webkit-line-clamp: 1;
}

.foot {
    margin-top: 12px;
    padding-top: 8px;
    border-top: 1px solid #cbd5e1;
    display: flex;
    justify-content: space-between;
    gap: 12px;
    font-size: 10px;
    color: #64748b;
}

@media print {
    body {
        background: #fff;
    }

    .deck {
        gap: 0;
        padding: 0;
    }

    .sheet {
        width: auto;
        min-height: auto;
        margin: 0;
        padding: 0;
        box-shadow: none;
    }

    .desk,
    .board {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>
