<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    exam: { type: Object, required: true },
    school: { type: Object, required: true },
    students: { type: Array, required: true },
});

const types = [
    { key: 'monthly', label: 'মাসিক' },
    { key: 'first', label: '১ম সাময়িক' },
    { key: 'second', label: '২য় সাময়িক' },
    { key: 'annual', label: 'বার্ষিক পরীক্ষা' },
];
</script>

<template>
    <Head title="প্রবেশ পত্র">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@500;600;700&display=swap">
    </Head>

    <p v-if="!students.length" class="empty">এই ক্লাসে এডমিট কার্ডের জন্য কোনো শিক্ষার্থী নেই।</p>

    <div v-else class="deck">
        <article v-for="s in students" :key="s.id" class="slip">
            <header class="banner" :class="{ 'has-logo': school.logo }">
                <img v-if="school.logo" :src="school.logo" alt="" class="logo">
                <div class="brand">
                    <h1>{{ school.name }}</h1>
                    <p>
                        <span v-if="school.address">{{ school.address }}</span>
                        <template v-if="school.address && school.phone"> | </template>
                        <span v-if="school.phone" class="phone">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 7a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.4 11.4 0 0 0 .57 3.6 1 1 0 0 1-.25 1L6.6 10.8z" /></svg>
                            {{ school.phone }}
                        </span>
                    </p>
                </div>
                <div class="wave" aria-hidden="true" />
            </header>

            <div class="body">
                <img v-if="school.logo" :src="school.logo" alt="" class="watermark">
                <div class="title">প্রবেশ পত্র</div>

                <div class="types">
                    <span v-for="t in types" :key="t.key" class="type">
                        <span class="box" :class="{ on: exam.type === t.key }" />
                        {{ t.label }}
                    </span>
                </div>
                <p v-if="!exam.type" class="exam-name">{{ exam.name }}</p>

                <div class="main">
                    <div class="fields">
                        <div class="row">
                            <span class="label">নাম</span>
                            <span class="value">{{ s.name }}</span>
                        </div>
                        <div class="row">
                            <span class="label">পিতা</span>
                            <span class="value">{{ s.father }}</span>
                        </div>
                        <div class="row">
                            <span class="label">বিভাগ</span>
                            <span class="value">{{ s.division }}</span>
                        </div>
                        <div class="row">
                            <span class="label">শ্রেণি</span>
                            <span class="value">{{ s.class_name }}</span>
                        </div>
                        <div class="row row-split">
                            <span class="label">রোল</span>
                            <span class="value value-sm">{{ s.roll_no }}</span>
                            <span class="label">শিক্ষাবর্ষ</span>
                            <span class="value value-sm">{{ s.session }}</span>
                        </div>
                    </div>

                    <div class="code">
                        <div class="qr" v-html="s.qr" />
                        <span>{{ s.uid }}</span>
                    </div>
                </div>

                <div class="foot">
                    <div class="barcode-block">
                        <div class="barcode-plate">
                            <span class="barcode-tag">ID</span>
                            <div class="barcode" v-html="s.barcode" />
                            <span class="barcode-uid">{{ s.uid }}</span>
                        </div>
                    </div>
                    <div class="sign">
                        <img v-if="school.signature" :src="school.signature" alt="" class="sign-img">
                        <span class="sign-line" />
                        <span>পরীক্ষা নিয়ন্ত্রক</span>
                    </div>
                    <div class="corner" aria-hidden="true" />
                </div>
            </div>
        </article>
    </div>
</template>

<style>
.deck {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6mm;
    padding: 8mm;
    box-sizing: border-box;
}

.empty {
    padding: 2rem;
    text-align: center;
    color: #475569;
}

.slip {
    display: flex;
    flex-direction: column;
    width: 194mm;
    height: 118mm;
    box-sizing: border-box;
    overflow: hidden;
    background: #d7ebf8;
    color: #16325c;
    font-family: "Noto Sans Bengali", SolaimanLipi, Kalpurush, sans-serif;
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.14);
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.banner {
    position: relative;
    display: flex;
    flex: 0 0 auto;
    align-items: center;
    justify-content: center;
    min-height: 22mm;
    padding: 2.2mm 7mm 7mm;
    text-align: center;
    color: #fff;
    background: repeating-linear-gradient(-58deg, #082e78 0 9px, #143f92 9px 18px);
}

.banner.has-logo {
    padding-left: 26mm;
    padding-right: 8mm;
}

.wave {
    position: absolute;
    left: 0;
    right: 0;
    bottom: -1px;
    height: 8mm;
    background: #d7ebf8;
    clip-path: ellipse(78% 100% at 50% 100%);
}

.logo {
    position: absolute;
    left: 3.5mm;
    top: 48%;
    width: 17mm;
    height: 17mm;
    transform: translateY(-58%);
    object-fit: contain;
    border-radius: 50%;
    background: #fff;
    border: 0.8mm solid #fff;
    box-shadow: 0 0 0 0.35mm #0a327f;
    z-index: 1;
}

.brand {
    position: relative;
    z-index: 1;
}

.brand h1 {
    margin: 0;
    font-size: 17px;
    font-weight: 700;
    line-height: 1.15;
    text-shadow: 0 1px 0 rgba(0, 0, 0, 0.25);
}

.brand p {
    display: -webkit-box;
    margin: 0.8mm 0 0;
    overflow: hidden;
    font-size: 9px;
    font-weight: 500;
    line-height: 1.25;
    -webkit-box-orient: vertical;
    -webkit-line-clamp: 2;
}

.phone {
    white-space: nowrap;
}

.phone svg {
    display: inline-block;
    width: 9px;
    height: 9px;
    margin-right: 0.6mm;
    vertical-align: -1px;
    fill: #fff;
}

.body {
    position: relative;
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    min-height: 0;
    padding: 0.5mm 6mm 2.5mm;
    box-sizing: border-box;
}

.watermark {
    position: absolute;
    left: 50%;
    top: 44%;
    width: 42mm;
    height: 42mm;
    object-fit: contain;
    transform: translate(-50%, -50%);
    opacity: 0.09;
    pointer-events: none;
}

.title {
    position: relative;
    z-index: 1;
    align-self: center;
    margin: 0 0 2mm;
    padding: 0.4mm 6mm 0.7mm;
    border: 1.1px solid #2a6cb3;
    background: #fff;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.2;
}

.types {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: center;
    flex-wrap: wrap;
    gap: 4mm;
    margin-bottom: 2.4mm;
    font-size: 10px;
    font-weight: 600;
}

.type {
    display: inline-flex;
    align-items: center;
    gap: 1.2mm;
}

.box {
    position: relative;
    width: 3mm;
    height: 3mm;
    box-sizing: border-box;
    border: 1.1px solid #243044;
    background: #fff;
}

.box.on::after {
    content: "";
    position: absolute;
    left: 0.7mm;
    top: 0;
    width: 0.95mm;
    height: 1.7mm;
    border: solid #16325c;
    border-width: 0 1.4px 1.4px 0;
    transform: rotate(45deg);
}

.exam-name {
    position: relative;
    z-index: 1;
    margin: -1mm 0 2mm;
    text-align: center;
    font-size: 9px;
    font-weight: 600;
}

.main {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: minmax(0, 1fr) 30mm;
    gap: 3mm;
    align-items: start;
}

.fields {
    display: flex;
    flex-direction: column;
    gap: 1.6mm;
}

.row {
    display: grid;
    grid-template-columns: 18mm minmax(0, 1fr);
    gap: 1.6mm;
    align-items: stretch;
}

.row-split {
    grid-template-columns: 18mm minmax(0, 1fr) 24mm minmax(0, 1fr);
}

.label,
.value {
    display: flex;
    align-items: center;
    min-height: 5.8mm;
    box-sizing: border-box;
    border: 1px solid #7eb6df;
    border-radius: 1.2px;
    font-size: 11px;
    font-weight: 600;
    line-height: 1.15;
}

.label {
    justify-content: center;
    padding: 0 1mm;
    background: #cfe7f8;
    text-align: center;
}

.value {
    padding: 0 2.4mm;
    background: #fff;
}

.code {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.8mm;
    padding-top: 0.5mm;
}

.qr {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 28mm;
    height: 28mm;
    background: #fff;
    border: 1px solid #9ec4e4;
    border-radius: 1.5px;
    padding: 1.2mm;
    box-sizing: border-box;
    overflow: hidden;
}

.qr :deep(svg) {
    display: block;
    width: 100%;
    height: 100%;
    max-width: 100%;
    max-height: 100%;
    shape-rendering: crispEdges;
}

.code span {
    display: block;
    font-size: 9px;
    font-weight: 700;
    letter-spacing: 0.4px;
    line-height: 1.2;
    white-space: nowrap;
    color: #16325c;
}

.foot {
    position: relative;
    z-index: 1;
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-top: auto;
    min-height: 24mm;
    padding: 0;
    overflow: visible;
}

.barcode-block {
    position: relative;
    z-index: 2;
    flex: 0 0 auto;
    margin: 0 0 0.8mm 0;
}

.barcode-plate {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1mm;
    width: 88mm;
    padding: 2.2mm 3mm 1.8mm;
    box-sizing: border-box;
    background:
        linear-gradient(#fff, #fff) padding-box,
        linear-gradient(135deg, #0a327f, #3b82c4, #0a327f) border-box;
    border: 1.4px solid transparent;
    border-radius: 3px;
    box-shadow:
        inset 0 0 0 0.6mm #e8f3fb,
        0 1px 3px rgba(10, 50, 127, 0.12);
}

.barcode-tag {
    position: absolute;
    top: -2.2mm;
    left: 3mm;
    padding: 0.2mm 2.2mm 0.35mm;
    border-radius: 1.5px;
    background: #0a327f;
    color: #fff;
    font-size: 7px;
    font-weight: 700;
    letter-spacing: 0.8px;
    line-height: 1.1;
}

.barcode {
    display: block;
    width: 100%;
    height: 11.5mm;
    padding: 1mm 1.5mm;
    box-sizing: border-box;
    background: #fff;
    border: 1px solid #c5dff0;
    border-radius: 2px;
}

.barcode :deep(svg) {
    display: block;
    width: 100%;
    height: 100%;
    shape-rendering: crispEdges;
}

.barcode-uid {
    display: block;
    min-width: 100%;
    padding: 0.3mm 0 0;
    text-align: center;
    font-family: "Courier New", Consolas, monospace;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.6px;
    line-height: 1.15;
    white-space: nowrap;
    color: #0a327f;
}

.sign {
    position: relative;
    z-index: 2;
    margin: 0 8mm 2.5mm 0;
    text-align: center;
    color: #fff;
    font-size: 10px;
    font-weight: 700;
}

.sign-img {
    display: block;
    max-width: 24mm;
    max-height: 7mm;
    margin: 0 auto 0.6mm;
    object-fit: contain;
}

.sign-line {
    display: block;
    width: 26mm;
    height: 0;
    margin: 0 auto 0.8mm;
    border-top: 1.1px solid rgba(255, 255, 255, 0.95);
}

.corner {
    position: absolute;
    right: 0;
    bottom: 0;
    width: 68mm;
    height: 20mm;
    background: #0a327f;
    clip-path: polygon(28% 0, 100% 0, 100% 100%, 0 100%);
}

@media print {
    @page {
        size: A4 portrait;
        margin: 8mm;
    }

    .deck {
        display: block;
        padding: 0;
        gap: 0;
    }

    .slip {
        width: 100%;
        max-width: none;
        height: 118mm;
        margin: 0 0 6mm;
        box-shadow: none;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .slip:last-child {
        margin-bottom: 0;
    }
}
</style>
