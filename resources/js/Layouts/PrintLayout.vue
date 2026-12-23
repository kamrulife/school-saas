<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { useAdminLang } from '../Utils/adminLang';

const page = usePage();
const { t } = useAdminLang();
const isDocument = computed(() => page.component === 'Print/Document');
const isAdmit = computed(() => page.component === 'Print/AdmitCards');
const isRegistrationCard = computed(() => page.component === 'Print/RegistrationCard');
const isIdCards = computed(() => page.component === 'Print/IdCards');
const isCertificate = computed(() => page.component === 'Print/Certificate');
const isQuestionPaper = computed(() => page.component === 'Print/QuestionPaper');
const isPaySlip = computed(() => page.component === 'Admin/Payroll/Slips');
const isSalarySheet = computed(() => page.component === 'Admin/Payroll/Sheet');
const isResultSheet = computed(() => page.component === 'Print/ResultSheet');
const wide = computed(() => isDocument.value || isAdmit.value || isIdCards.value || isCertificate.value || isQuestionPaper.value || isRegistrationCard.value || isResultSheet.value);
const sheetLabel = computed(() => {
    if (isAdmit.value) return 'Admit card · small card + barcode';
    if (isRegistrationCard.value) return 'Registration card · A4';
    if (isIdCards.value) return 'ID Card · Front & Back';
    if (isPaySlip.value) return 'Pay slip · A4 · 10 per page';
    if (isSalarySheet.value) return 'Salary sheet · A4 landscape';
    if (isResultSheet.value) return 'Result sheet · A4 landscape';
    if (isQuestionPaper.value) {
        return page.props.paper?.with_answers ? 'Question paper · with answers · A4' : 'Question paper · A4';
    }
    if (isCertificate.value) {
        return page.props.kind === 'tc' ? 'Transfer certificate · A4 Landscape' : 'Testimonial · A4 Landscape';
    }
    const t = page.props.template;
    if (!t) return '';
    const w = t.layout_width || (t.page_layout === 'portrait' ? 210 : 297);
    const h = t.layout_height || (t.page_layout === 'portrait' ? 297 : 210);
    return `${t.kind_label || t.kind} · ${w} × ${h} mm`;
});

function printPage() {
    window.print();
}
</script>

<template>
    <div class="print-shell min-h-dvh bg-slate-100 text-slate-900">
        <div class="print-chrome mx-auto flex items-center justify-between gap-3 px-4 py-3" :class="wide ? 'max-w-[320mm]' : 'max-w-5xl'">
            <p class="text-sm text-slate-500">{{ page.props.appName }}<template v-if="sheetLabel"> · {{ sheetLabel }}</template></p>
            <button type="button" class="btn btn-primary" @click="printPage">{{ t('Print') }}</button>
        </div>
        <main class="print-body mx-auto px-4 pb-10" :class="wide ? 'max-w-none' : 'max-w-5xl'">
            <slot />
        </main>
    </div>
</template>

<style>
@media print {
    @page {
        margin: 8mm;
    }

    html, body {
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
        color-scheme: light !important;
    }

    .print-shell {
        min-height: 0;
        background: #fff !important;
        color: #0f172a !important;
        color-scheme: light !important;
    }

    .print-chrome {
        display: none !important;
    }

    .print-body {
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
    }
}
</style>
