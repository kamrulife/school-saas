<script setup>
import { computed, onMounted } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import PrintLayout from '../../../Layouts/PrintLayout.vue';
import { useAdminLang } from '../../../Utils/adminLang';
import { formatMoney } from '../../../Utils/format';

defineOptions({ layout: PrintLayout });

const props = defineProps({
    month: { type: String, required: true },
    month_label: { type: String, required: true },
    rows: { type: Array, required: true },
});

const page = usePage();
const { t } = useAdminLang();
const site = computed(() => page.props.site ?? {});
const school = computed(() => site.value.school_name_bn || site.value.site_name || '');
const logo = computed(() => site.value.header_logo_url || site.value.logo_bn_url || site.value.dark_logo_url || '');

const pages = computed(() => {
    const groups = [];
    for (let i = 0; i < props.rows.length; i += 10) {
        groups.push(props.rows.slice(i, i + 10));
    }
    return groups;
});

function initial(name) {
    const text = String(name || '').trim();
    return text ? text.slice(0, 1) : 'S';
}

function printSlips() {
    window.print();
}

onMounted(() => {
    if (new URLSearchParams(window.location.search).get('print') === '1') {
        setTimeout(printSlips, 400);
    }
});
</script>

<template>
    <Head :title="t('Pay slips')" />
    <div class="slips">
        <div class="no-print slips-tools">
            <Link href="/payroll" class="btn btn-secondary">{{ t('Payroll') }}</Link>
            <Link :href="`/payroll/sheet?month=${month}`" class="btn btn-secondary">{{ t('Salary sheet') }}</Link>
            <button type="button" class="btn btn-primary" @click="printSlips">{{ t('Print') }}</button>
        </div>

        <p v-if="!rows.length" class="no-print empty">{{ t('Generate month') }}</p>

        <section v-for="(group, pageIndex) in pages" :key="pageIndex" class="slip-page">
            <article v-for="row in group" :key="row.id" class="slip">
                <header class="slip-head">
                    <img v-if="logo" :src="logo" alt="" class="slip-logo" />
                    <div class="slip-school">
                        <h1>{{ school }}</h1>
                        <p v-if="site.school_meta">{{ site.school_meta }}</p>
                    </div>
                    <div class="slip-mark">
                        <strong>PAY SLIP</strong>
                        <span>{{ month_label }}</span>
                    </div>
                </header>

                <div class="slip-who">
                    <div class="slip-photo">
                        <img v-if="row.photo_url" :src="row.photo_url" alt="" />
                        <span v-else>{{ initial(row.employee) }}</span>
                    </div>
                    <div class="slip-id">
                        <b>{{ row.employee }}</b>
                        <span>{{ row.designation || '—' }}</span>
                        <span>{{ row.staff_id }}</span>
                    </div>
                    <div class="slip-qr" v-html="row.qr"></div>
                </div>

                <ul class="slip-lines">
                    <li><span>{{ t('Basic') }}</span><b>{{ formatMoney(row.basic, true) }}</b></li>
                    <li><span>{{ t('Allowances') }}</span><b>{{ formatMoney(row.allowances, true) }}</b></li>
                    <li><span>{{ t('Deductions') }}</span><b>{{ formatMoney(row.deductions, true) }}</b></li>
                    <li><span>{{ t('Previous due') }}</span><b>{{ formatMoney(row.previous_due, true) }}</b></li>
                </ul>

                <div class="slip-pay">
                    <span :class="row.status === 'paid' ? 'ok' : 'due'">{{ row.status === 'paid' ? t('Paid') : t('Due') }}</span>
                    <div>
                        <small>{{ t('This month') }}</small>
                        <strong>{{ formatMoney(row.net, true) }}</strong>
                    </div>
                </div>

                <div class="slip-code">
                    <div class="slip-bar" v-html="row.barcode"></div>
                    <em>{{ row.staff_id }}</em>
                </div>

                <footer class="slip-sign">
                    <p><i></i>{{ t('Accountant') }}</p>
                    <p><i></i>{{ t('Employee signature') }}</p>
                </footer>
            </article>
        </section>
    </div>
</template>

<style>
.slips {
    color: #10231c;
    font-family: 'Noto Sans Bengali', 'Nirmala UI', 'Segoe UI', sans-serif;
}
.slips-tools {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-bottom: 16px;
}
.empty {
    padding: 24px;
    text-align: center;
    color: #64748b;
}
.slip-page {
    page: slip-a4;
    box-sizing: border-box;
    display: grid;
    grid-template-columns: 1fr 1fr;
    grid-template-rows: repeat(5, 1fr);
    gap: 1.4mm;
    width: 204mm;
    height: 291mm;
    margin: 0 auto 16px;
    background: #fff;
    box-shadow: 0 12px 40px rgba(15, 23, 42, 0.12);
}
.slip {
    display: flex;
    min-height: 0;
    height: 100%;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid #0b3d32;
    background: #fff;
}
.slip-head {
    display: flex;
    align-items: center;
    gap: 2mm;
    padding: 0.8mm 1.6mm;
    background: #006a4e;
    color: #fff;
}
.slip-logo {
    width: 6mm;
    height: 6mm;
    flex: none;
    object-fit: contain;
    background: #fff;
    border-radius: 1mm;
}
.slip-school {
    min-width: 0;
    flex: 1;
}
.slip-school h1 {
    margin: 0;
    overflow: hidden;
    font-size: 9px;
    line-height: 1.2;
    font-weight: 700;
    white-space: nowrap;
    text-overflow: ellipsis;
}
.slip-school p {
    display: none;
}
.slip-mark {
    flex: none;
    text-align: right;
}
.slip-mark strong {
    display: block;
    font-size: 8px;
    letter-spacing: 0.12em;
}
.slip-mark span {
    display: block;
    font-size: 8px;
}
.slip-who {
    display: grid;
    grid-template-columns: 12mm 1fr 12mm;
    gap: 1.2mm;
    align-items: center;
    padding: 1mm 1.4mm 0;
}
.slip-photo {
    display: flex;
    width: 12mm;
    height: 14mm;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border: 1px solid #c5d5cc;
    background: #e7f2ec;
    color: #006a4e;
    font-size: 14px;
    font-weight: 700;
}
.slip-photo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.slip-id {
    min-width: 0;
}
.slip-id b,
.slip-id span {
    display: block;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
}
.slip-id b {
    font-size: 10px;
    line-height: 1.15;
}
.slip-id span {
    color: #52645c;
    font-size: 8px;
    line-height: 1.2;
}
.slip-qr {
    width: 12mm;
    height: 12mm;
}
.slip-qr svg {
    display: block;
    width: 12mm;
    height: 12mm;
}
.slip-lines {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 2mm;
    margin: 0.6mm 1.4mm 0;
    padding: 0;
    list-style: none;
}
.slip-lines li {
    display: flex;
    justify-content: space-between;
    gap: 1mm;
    padding: 0.2mm 0;
    border-bottom: 1px dotted #c5d5cc;
    font-size: 8px;
}
.slip-pay {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 0.8mm 1.4mm 0;
    padding: 0.6mm 1.4mm;
    background: #f3faf6;
    border: 1px solid #cfe3d8;
}
.slip-pay small {
    display: block;
    color: #5b6b64;
    font-size: 8px;
}
.slip-pay strong {
    font-size: 11px;
    line-height: 1.1;
    color: #06382c;
}
.slip-pay .ok,
.slip-pay .due {
    padding: 0.6mm 2mm;
    border-radius: 99px;
    font-size: 8px;
    font-weight: 700;
}
.slip-pay .ok {
    background: #006a4e;
    color: #fff;
}
.slip-pay .due {
    background: #f42a41;
    color: #fff;
}
.slip-code {
    margin: 0.6mm 1.4mm 0;
}
.slip-bar {
    height: 5.5mm;
}
.slip-bar svg {
    display: block;
    width: 100%;
    height: 5.5mm;
}
.slip-code em {
    display: block;
    margin-top: 0.3mm;
    color: #52645c;
    font-size: 8px;
    font-style: normal;
    letter-spacing: 0.08em;
    text-align: center;
}
.slip-sign {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3mm;
    margin-top: auto;
    padding: 0.4mm 3mm 1mm;
}
.slip-sign p {
    margin: 0;
    text-align: center;
    font-size: 8px;
}
.slip-sign i {
    display: block;
    height: 4mm;
    border-bottom: 1px solid #10231c;
}
@page {
    size: A4 portrait;
    margin: 3mm;
}
@page slip-a4 {
    size: A4 portrait;
    margin: 3mm;
}
@media print {
    .no-print {
        display: none !important;
    }
    .slip-page {
        width: 204mm;
        height: 291mm;
        margin: 0;
        padding: 0;
        box-shadow: none;
        break-after: page;
        page-break-after: always;
    }
    .slip-page:last-child {
        break-after: auto;
        page-break-after: auto;
    }
}
</style>
