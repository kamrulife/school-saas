<script setup>
import { Head } from '@inertiajs/vue3';
import { Printer } from 'lucide-vue-next';
import PortalShell from '../../Components/PortalShell.vue';

defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    school: { type: Object, default: null },
    card: { type: Object, default: null },
});

const printCard = () => window.print();
</script>

<template>
    <Head title="আইডি কার্ড">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Pacifico&display=swap">
    </Head>

    <PortalShell :children="children" :selected="selected" :student="student" :application="application">
        <div v-if="student && card && school" class="sic">
            <header class="sic-head">
                <div>
                    <h1>আইডি কার্ড</h1>
                    <p>{{ card.class_label }} · শিক্ষার্থীর আইডি কার্ড (এপিট ওপিট)</p>
                </div>
                <button type="button" class="sic-print-btn" @click="printCard">
                    <Printer class="size-4" />
                    প্রিন্ট করুন
                </button>
            </header>

            <div class="sic-pair">
                <!-- FRONT -->
                <div class="sic-slot">
                    <span class="sic-side-label">সামনের দিক (Front)</span>
                    <article class="id-card front">
                        <header class="head">
                            <img v-if="school.logo" :src="school.logo" alt="" class="logo">
                            <div v-else class="logo logo-mark" aria-hidden="true" />
                            <div class="head-text">
                                <h2 class="school-name">{{ school.full_name }}</h2>
                                <p class="tagline">{{ school.tagline }}</p>
                                <p v-if="school.website" class="web-url">Website: www.{{ school.website.replace(/^www\./i, '') }}</p>
                            </div>
                        </header>

                        <div class="photo-ring">
                            <img v-if="card.photo_url" :src="card.photo_url" alt="">
                            <span v-else>{{ card.initial }}</span>
                        </div>

                        <h3 class="person-name">{{ card.name }}</h3>
                        <p class="person-role">{{ card.class_label }}</p>

                        <dl class="fields">
                            <div>
                                <dt>Name</dt>
                                <dd>{{ card.name }}</dd>
                            </div>
                            <div>
                                <dt>Father's Name</dt>
                                <dd>{{ card.father_name }}</dd>
                            </div>
                            <div>
                                <dt>Blood Group</dt>
                                <dd>{{ card.blood_group }}</dd>
                            </div>
                            <div>
                                <dt>Father's Mobile</dt>
                                <dd>{{ card.father_phone }}</dd>
                            </div>
                            <div>
                                <dt>ID</dt>
                                <dd>{{ card.student_uid }}</dd>
                            </div>
                        </dl>

                        <div class="barcode-wrap">
                            <div class="barcode" v-html="card.barcode" />
                        </div>
                    </article>
                </div>

                <!-- BACK -->
                <div class="sic-slot">
                    <span class="sic-side-label">পিছনের দিক (Back)</span>
                    <article class="id-card back">
                        <header class="head head-light">
                            <img v-if="school.logo" :src="school.logo" alt="" class="logo">
                            <div v-else class="logo logo-mark" aria-hidden="true" />
                            <div class="head-text">
                                <h2 class="school-name">{{ school.full_name }}</h2>
                                <p class="tagline">{{ school.tagline }}</p>
                            </div>
                        </header>

                        <div class="terms">
                            <h3>Terms and conditions</h3>
                            <ul>
                                <li>This card is the property of {{ school.full_name }}.</li>
                                <li>If found, please return to the school office / address below.</li>
                                <li>Tampering or misuse of this card is strictly prohibited.</li>
                            </ul>
                            <p v-if="school.address" class="addr">{{ school.address }}</p>
                            <p v-if="school.phone" class="addr">{{ school.phone }}</p>
                        </div>

                        <div class="qr" v-html="card.qr" />

                        <div class="sign-block">
                            <img v-if="school.signature" :src="school.signature" alt="" class="sign-img">
                            <span v-else class="sign-script">Principal</span>
                            <span class="sign-caption">Yours Sincerely</span>
                        </div>

                        <div class="wave" aria-hidden="true" />
                    </article>
                </div>
            </div>
        </div>
    </PortalShell>
</template>

<style scoped>
.sic {
    max-width: 780px;
    margin: 0 auto;
}

.sic-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 18px;
}

.sic-head h1 {
    font-size: 1.25rem;
    font-weight: 700;
    color: #0f172a;
    margin: 0;
}

.sic-head p {
    font-size: 0.85rem;
    color: #64748b;
    margin: 2px 0 0;
}

.sic-print-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    border-radius: 10px;
    background: #0f766e;
    color: #fff;
    font-size: 0.85rem;
    font-weight: 600;
    border: none;
    cursor: pointer;
    transition: background 0.15s;
}

.sic-print-btn:hover {
    background: #0d5e58;
}

.sic-pair {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 24px;
    padding: 20px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
}

.sic-slot {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}

.sic-side-label {
    font-size: 0.78rem;
    font-weight: 600;
    color: #475569;
}

.id-card {
    --green: #007a5e;
    --green-dark: #005844;
    --orange: #e87a1e;
    --ink: #1e293b;
    --muted: #64748b;

    width: 240px;
    height: 378px;
    background: #fff;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 6px 20px rgba(15, 23, 42, 0.12);
    border: 1px solid #e2e8f0;
    position: relative;
    display: flex;
    flex-direction: column;
    font-family: 'Montserrat', sans-serif;
    color: var(--ink);
}

.head {
    background: var(--green-dark);
    color: #fff;
    padding: 12px 10px 30px;
    display: flex;
    align-items: center;
    gap: 8px;
    position: relative;
}

.head::after {
    content: '';
    position: absolute;
    left: -10%;
    right: -10%;
    bottom: -14px;
    height: 28px;
    background: #fff;
    border-radius: 50% 50% 0 0;
}

.head-light {
    background: #fff;
    color: var(--ink);
    padding: 14px 12px 8px;
}

.head-light::after {
    display: none;
}

.logo {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    object-fit: cover;
    background: #fff;
    padding: 2px;
    flex-shrink: 0;
}

.logo-mark {
    background:
        radial-gradient(circle at 50% 38%, var(--orange) 0 42%, transparent 44%),
        linear-gradient(135deg, var(--green) 55%, var(--orange));
}

.head-text {
    min-width: 0;
}

.school-name {
    font-size: 9.5px;
    font-weight: 800;
    line-height: 1.15;
    text-transform: uppercase;
    margin: 0;
}

.tagline {
    font-size: 6.5px;
    font-weight: 600;
    letter-spacing: 0.04em;
    opacity: 0.9;
    margin: 2px 0 0;
}

.web-url {
    font-size: 6px;
    opacity: 0.8;
    margin: 1px 0 0;
}

.photo-ring {
    width: 82px;
    height: 82px;
    border-radius: 50%;
    margin: -18px auto 6px;
    position: relative;
    z-index: 2;
    background: #eef2f7;
    border: 3px solid var(--orange);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.14);
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
    font-weight: 800;
    color: var(--green-dark);
}

.photo-ring img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.person-name {
    text-align: center;
    font-size: 12px;
    font-weight: 800;
    color: var(--green-dark);
    margin: 0 10px;
    line-height: 1.2;
}

.person-role {
    text-align: center;
    font-size: 8px;
    font-weight: 700;
    color: var(--orange);
    text-transform: uppercase;
    letter-spacing: 0.06em;
    margin: 2px 10px 8px;
}

.fields {
    margin: 0 12px;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 3.5px;
    font-size: 7.8px;
}

.fields > div {
    display: grid;
    grid-template-columns: 74px 1fr;
    gap: 4px;
    align-items: baseline;
}

.fields dt {
    color: var(--muted);
    font-weight: 600;
}

.fields dt::after {
    content: ':';
    float: right;
}

.fields dd {
    margin: 0;
    font-weight: 700;
    color: var(--ink);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.barcode-wrap {
    margin: auto 14px 10px;
    padding-top: 6px;
    border-top: 1px dashed #cbd5e1;
    display: flex;
    justify-content: center;
}

.barcode :deep(svg) {
    width: 148px;
    height: 26px;
    display: block;
}

.back {
    padding: 0;
    justify-content: space-between;
}

.terms {
    margin: 4px 14px 0;
    font-size: 7.4px;
    line-height: 1.45;
    color: var(--ink);
}

.terms h3 {
    font-size: 8.5px;
    font-weight: 800;
    color: var(--green-dark);
    text-transform: uppercase;
    margin: 0 0 4px;
    letter-spacing: 0.04em;
}

.terms ul {
    margin: 0;
    padding-left: 12px;
}

.terms li {
    margin-bottom: 2px;
}

.addr {
    margin: 5px 0 0;
    font-weight: 600;
    color: var(--muted);
    font-size: 7px;
}

.qr {
    margin: 6px auto 0;
    width: 72px;
    height: 72px;
    padding: 4px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #fff;
}

.qr :deep(svg) {
    width: 100%;
    height: 100%;
    display: block;
}

.sign-block {
    text-align: center;
    margin: 4px auto 12px;
    position: relative;
    z-index: 2;
}

.sign-img {
    height: 24px;
    max-width: 100px;
    object-fit: contain;
    margin: 0 auto 2px;
    display: block;
}

.sign-script {
    display: block;
    font-family: 'Pacifico', cursive;
    font-size: 13px;
    color: var(--green-dark);
    line-height: 1.1;
}

.sign-caption {
    display: inline-block;
    font-size: 7px;
    font-weight: 700;
    color: var(--muted);
    border-top: 1px solid #94a3b8;
    padding-top: 2px;
    min-width: 82px;
}

.wave {
    height: 26px;
    background: linear-gradient(120deg, var(--green-dark) 0 58%, var(--orange) 58% 100%);
    clip-path: ellipse(75% 100% at 50% 100%);
}

@media print {
    .sic-head,
    .sic-side-label {
        display: none !important;
    }

    .sic-pair {
        border: none;
        background: transparent;
        padding: 0;
    }
}
</style>
