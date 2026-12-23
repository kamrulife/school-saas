<script setup>
import { computed } from 'vue';

const props = defineProps({
    template: { type: Object, required: true },
    exam: { type: Object, default: null },
    rows: { type: Array, required: true },
});

const width = computed(() => Number(props.template.layout_width) || 297);
const height = computed(() => Number(props.template.layout_height) || 210);
const pageRule = computed(() => `@page { size: ${width.value}mm ${height.value}mm; margin: 0; }`);

function inset(value, minPx) {
    return Math.max(Number(value) || 0, minPx);
}

function sheetStyle() {
    const t = props.template;
        const min = ['id_card', 'admit_card'].includes(t.kind) ? 8 : 72;
    return {
        width: `${width.value}mm`,
        height: `${height.value}mm`,
        padding: `${inset(t.top_space, min)}px ${inset(t.right_space, min)}px ${inset(t.bottom_space, min)}px ${inset(t.left_space, min)}px`,
        backgroundColor: t.background_url ? 'transparent' : '#fff',
        backgroundImage: t.background_url ? `url(${t.background_url})` : 'none',
        backgroundRepeat: 'no-repeat',
        backgroundSize: '100% 100%',
        fontFamily: 'Times New Roman, Times, Arial, Helvetica, sans-serif',
    };
}
</script>

<template>
    <component :is="'style'">{{ pageRule }}</component>

    <div class="print-stack">
        <div
            v-for="row in rows"
            :key="row.id"
            class="certificate"
            :style="sheetStyle()"
        >
            <div class="certificate-inner" v-html="row.body" />
        </div>
    </div>

    <p v-if="!rows.length" class="text-sm text-slate-500">No students match that selection.</p>
</template>

<style>
@font-face {
    font-family: 'Piano Script';
    src: url('/fonts/certificate/piano-script.woff2') format('woff2');
    font-weight: 400;
    font-style: normal;
    font-display: swap;
    unicode-range: U+0000-001F, U+0021-007E, U+00A0-024F;
}
@font-face {
    font-family: 'Pinyon Script';
    src: url('/fonts/certificate/piano-script.woff2') format('woff2');
    font-weight: 400;
    font-style: normal;
    font-display: swap;
    unicode-range: U+0000-001F, U+0021-007E, U+00A0-024F;
}
@font-face {
    font-family: 'Certificate Corsiva';
    src: url('/fonts/certificate/corsiva.woff2') format('woff2');
    font-weight: 400;
    font-style: normal;
    font-display: swap;
}
@font-face {
    font-family: 'Tiro Bangla';
    src: url('/fonts/certificate/tiro-bangla-bengali-400.woff2') format('woff2');
    font-weight: 400;
    font-style: normal;
    font-display: swap;
    unicode-range: U+0980-09FF, U+200C-200D, U+25CC;
}

.print-stack {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 24px;
}

.certificate {
    position: relative;
    box-sizing: border-box;
    overflow: hidden;
    color: #111;
    word-spacing: normal;
    overflow-wrap: break-word;
    word-wrap: break-word;
    break-after: page;
    page-break-after: always;
    box-shadow: 0 12px 40px rgba(15, 23, 42, 0.16);
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}

.certificate-inner {
    width: 100%;
    height: 100%;
    box-sizing: border-box;
    overflow: hidden;
}

.certificate-inner > * {
    max-width: 100%;
    box-sizing: border-box;
}

.certificate img {
    max-width: 88px;
    max-height: 110px;
    width: auto;
    height: auto;
    object-fit: cover;
    display: inline-block;
    vertical-align: middle;
}

.certificate img.rounded {
    border-radius: 50%;
}

.certificate .script-line,
.certificate font[face='Pinyon Script'],
.certificate font[face='Piano Script'],
.certificate font[face='pinyon script'],
.certificate [style*='Pinyon Script'],
.certificate [style*='Piano Script'] {
    font-family: 'Pinyon Script', 'Piano Script', 'Times New Roman', Times, serif !important;
    word-spacing: 0.2em;
    overflow-wrap: break-word;
}

.certificate .script-line {
    font-size: 24px;
    line-height: 1.5;
    text-align: center;
}

.certificate .subject-table,
.certificate table.table {
    width: 100%;
    border-collapse: collapse;
}

.certificate hr {
    height: 0;
    border: 0;
    border-bottom: 1px solid #ddd;
    margin: 10px 0;
}

@media print {
    .print-stack { gap: 0; }
    .certificate {
        box-shadow: none;
        margin: 0;
        background-repeat: no-repeat !important;
        background-size: 100% 100% !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .certificate:last-child {
        break-after: auto;
        page-break-after: auto;
    }
}
</style>
