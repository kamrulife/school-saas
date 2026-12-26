<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    school: { type: Object, required: true },
    students: { type: Array, required: true },
});
</script>

<template>
    <Head title="ID Card">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&family=Pacifico&display=swap">
    </Head>

    <p v-if="!students.length" class="empty">No students match that filter.</p>

    <div v-else class="deck">
        <section v-for="s in students" :key="s.id" class="pair">
            <!-- FRONT -->
            <div class="card-slot">
            <article class="id-card front">
                <header class="head">
                    <img v-if="school.logo" :src="school.logo" alt="" class="logo">
                    <div v-else class="logo logo-mark" aria-hidden="true" />
                    <div class="head-text">
                        <h1 class="school-name">{{ school.full_name }}</h1>
                        <p class="tagline">{{ school.tagline }}</p>
                        <p v-if="school.website" class="web-url">Website: www.{{ school.website.replace(/^www\./i, '') }}</p>
                    </div>
                </header>

                <div class="photo-ring">
                    <img v-if="s.photo_url" :src="s.photo_url" alt="">
                    <span v-else>{{ s.initial }}</span>
                </div>

                <h2 class="person-name">{{ s.name }}</h2>
                <p class="person-role">{{ s.class_label }}</p>

                <dl class="fields">
                    <div>
                        <dt>Name</dt>
                        <dd>{{ s.name }}</dd>
                    </div>
                    <div>
                        <dt>Father's Name</dt>
                        <dd>{{ s.father_name }}</dd>
                    </div>
                    <div>
                        <dt>Blood Group</dt>
                        <dd>{{ s.blood_group }}</dd>
                    </div>
                    <div>
                        <dt>Father's Mobile</dt>
                        <dd>{{ s.father_phone }}</dd>
                    </div>
                    <div>
                        <dt>ID</dt>
                        <dd>{{ s.student_uid }}</dd>
                    </div>
                </dl>

                <div class="barcode-wrap">
                    <div class="barcode" v-html="s.barcode" />
                </div>
            </article>
            </div>

            <!-- BACK -->
            <div class="card-slot">
            <article class="id-card back">
                <header class="head head-light">
                    <img v-if="school.logo" :src="school.logo" alt="" class="logo">
                    <div v-else class="logo logo-mark" aria-hidden="true" />
                    <div class="head-text">
                        <h1 class="school-name">{{ school.full_name }}</h1>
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

                <div class="qr" v-html="s.qr" />

                <div class="sign-block">
                    <img v-if="school.signature" :src="school.signature" alt="" class="sign-img">
                    <span v-else class="sign-script">Principal</span>
                    <span class="sign-caption">Yours Sincerely</span>
                </div>

                <div class="wave" aria-hidden="true" />
            </article>
            </div>
        </section>
    </div>
</template>

<style>
.deck {
    display: flex;
    flex-direction: column;
    gap: 8mm;
    padding: 6mm;
    box-sizing: border-box;
}

.empty {
    padding: 2rem;
    text-align: center;
    color: #64748b;
}

.pair {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 6mm;
    break-inside: avoid;
    page-break-inside: avoid;
}

.id-card {
    --green: #1f6b3a;
    --green-dark: #14532d;
    --yellow: #f5c518;
    --ink: #14532d;
    position: relative;
    display: flex;
    flex-direction: column;
    width: 54mm;
    height: 86mm;
    overflow: hidden;
    background: #fff !important;
    color: var(--ink);
    font-family: Montserrat, "Segoe UI", sans-serif;
    border: 0.25mm solid #d1d5db;
    border-radius: 2.5mm;
    box-shadow: 0 8px 22px rgba(15, 23, 42, 0.14);
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}

.head {
    display: flex;
    align-items: center;
    gap: 1.6mm;
    min-height: 15mm;
    padding: 2mm 2.2mm;
    background: var(--green-dark);
    color: #fff;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}

.head-light {
    background: #fff;
    border-bottom: 0.35mm solid #e5e7eb;
    color: var(--green-dark);
}

.logo {
    width: 9mm;
    height: 9mm;
    flex: 0 0 9mm;
    object-fit: contain;
    border-radius: 2px;
    background: #fff;
}

.logo-mark {
    background:
        linear-gradient(135deg, var(--yellow) 0 45%, transparent 46%),
        linear-gradient(315deg, var(--yellow) 0 45%, #fff 46%);
    border: 0.4mm solid var(--yellow);
}

.head-text {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 0.5mm;
    flex: 1 1 0;
    min-width: 0;
    text-align: left;
}

.school-name,
.tagline,
.web-url {
    margin: 0;
    letter-spacing: normal;
    word-spacing: normal;
    text-align: left;
}

.school-name {
    font-size: 8.5px;
    font-weight: 800;
    line-height: 1.15;
    word-break: break-word;
}

.head .school-name {
    color: #fff;
}

.head-light .school-name {
    color: var(--green-dark);
}

.tagline {
    font-size: 6.2px;
    font-weight: 700;
    line-height: 1.15;
    color: var(--yellow);
}

.head-light .tagline {
    color: #ca8a04;
}

.web-url {
    font-size: 5.6px;
    font-weight: 600;
    line-height: 1.15;
    color: #fff;
    opacity: 0.95;
    word-break: break-word;
}

.head-light .web-url {
    color: var(--green-dark);
    opacity: 0.85;
}

.photo-ring {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 22mm;
    height: 22mm;
    margin: 3mm auto 1.5mm;
    overflow: hidden;
    border-radius: 50%;
    border: 0.9mm solid var(--yellow);
    background: #eef2f7;
    box-shadow: 0 1mm 2.5mm rgba(15, 23, 42, 0.15);
}

.photo-ring img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.photo-ring span {
    font-size: 12px;
    font-weight: 800;
    color: var(--green-dark);
}

.person-name {
    margin: 0 3mm 0.6mm;
    text-align: center;
    font-size: 9px;
    font-weight: 800;
    line-height: 1.15;
    text-transform: uppercase;
    color: var(--green-dark);
}

.person-role {
    margin: 0 3mm 2mm;
    text-align: center;
    font-size: 6.5px;
    font-weight: 700;
    color: #ca8a04;
}

.fields {
    display: flex;
    flex-direction: column;
    gap: 1mm;
    margin: 0 3.5mm;
    padding: 0;
}

.fields > div {
    display: grid;
    grid-template-columns: 24mm minmax(0, 1fr);
    gap: 1mm;
    align-items: baseline;
}

.fields dt {
    margin: 0;
    font-size: 6.2px;
    font-weight: 800;
    color: var(--green-dark);
}

.fields dd {
    margin: 0;
    font-size: 6.4px;
    font-weight: 600;
    color: #334155;
    word-break: break-word;
}

.barcode-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.6mm;
    margin-top: auto;
    margin-bottom: 2.2mm;
    padding: 0 3mm;
}

.barcode {
    display: block;
    width: 42mm;
    height: 9mm;
    padding: 0.6mm 1.2mm;
    box-sizing: border-box;
    background: #fff;
    border: 0.25mm solid #e2e8f0;
}

.barcode :deep(svg) {
    display: block;
    width: 100%;
    height: 100%;
    shape-rendering: crispEdges;
}

.back {
    padding-bottom: 0;
}

.terms {
    margin: 3mm 3.5mm 0;
}

.terms h3 {
    margin: 0 0 1.2mm;
    font-size: 7.5px;
    font-weight: 800;
    color: var(--green-dark);
}

.terms ul {
    margin: 0;
    padding-left: 3.2mm;
    font-size: 5.6px;
    font-weight: 500;
    line-height: 1.35;
    color: #334155;
}

.terms li {
    margin-bottom: 0.8mm;
}

.addr {
    margin: 1mm 0 0;
    font-size: 5.4px;
    font-weight: 600;
    color: #64748b;
    line-height: 1.25;
}

.qr {
    display: flex;
    align-items: center;
    justify-content: center;
    width: calc(22mm + 24px);
    height: calc(22mm + 24px);
    margin: 0.5mm auto;
}

.qr :deep(svg) {
    display: block;
    width: 100%;
    height: 100%;
    shape-rendering: crispEdges;
}

.sign-block {
    display: flex;
    flex-direction: column;
    align-items: center;
    margin: 0 3mm 2mm;
    z-index: 2;
}

.sign-img {
    display: block;
    max-width: 22mm;
    max-height: 7mm;
    object-fit: contain;
}

.sign-script {
    font-family: Pacifico, cursive;
    font-size: 10px;
    color: #1e3a5f;
    line-height: 1;
}

.sign-caption {
    margin-top: 0.6mm;
    font-size: 5.5px;
    font-weight: 700;
    color: var(--green-dark);
}

.wave {
    margin-top: auto;
    height: 7.5mm;
    background:
        radial-gradient(120% 90% at 50% 120%, var(--green-dark) 0 55%, transparent 56%),
        radial-gradient(90% 80% at 20% 120%, var(--yellow) 0 50%, transparent 51%),
        radial-gradient(90% 80% at 80% 120%, var(--yellow) 0 50%, transparent 51%);
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
}

@media print {
    @page {
        size: A4 portrait;
        margin: 6mm;
    }

    .deck {
        display: block !important;
        padding: 0 !important;
    }

    .pair {
        display: flex !important;
        flex-wrap: nowrap !important;
        justify-content: center !important;
        gap: 4mm !important;
        margin: 0 0 2.5mm !important;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .card-slot {
        position: relative;
        width: 86mm;
        height: 54mm;
        flex: 0 0 86mm;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .id-card {
        flex: 0 0 auto;
        transform: rotate(90deg);
        transform-origin: center center;
        box-shadow: none !important;
        background: #fff !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    .id-card.back {
        transform: rotate(270deg);
        transform-origin: center center;
    }
}
</style>
