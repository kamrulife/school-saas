<script setup>
defineProps({
    school: { type: Object, required: true },
    cards: { type: Array, required: true },
});
</script>

<template>
    <div v-if="!cards.length" class="empty">No students for this registration card.</div>
    <div v-else class="deck">
        <article v-for="card in cards" :key="card.serial" class="sheet">
            <div class="frame">
            <div class="frame-inner">
            <div class="mark" aria-hidden="true">
                <img v-if="school.watermark" :src="school.watermark" alt="" class="watermark">
                <p v-if="school.name" class="mark-name">{{ school.name }}</p>
            </div>
            <header class="head">
                <div class="school-row">
                    <img v-if="school.logo" :src="school.logo" alt="" class="logo">
                    <div v-else class="logo logo-fallback">{{ card.initial }}</div>
                    <div class="school-text">
                        <h1>{{ school.name }}</h1>
                        <p v-if="school.address" class="addr">{{ school.address }}</p>
                        <p class="contact">
                            <span v-if="school.eiin">EIIN: {{ school.eiin }}</span>
                            <span v-if="school.college_code">College code: {{ school.college_code }}</span>
                            <span v-if="school.phone">Phone: {{ school.phone }}</span>
                            <span v-if="school.email">E-mail: {{ school.email }}</span>
                        </p>
                    </div>
                </div>
                <div class="badge-line">
                    <span class="badge-outline">REGISTRATION CARD</span>
                </div>
                <div class="badge-line">
                    <span class="badge-fill">{{ card.level }}</span>
                </div>
            </header>

            <p class="serial"><strong>Serial No.</strong> {{ card.serial }}</p>

            <div class="identity">
                <div class="fields">
                    <div class="line split">
                        <span class="lbl">Registration No.</span><span class="colon">:</span>
                        <span><b class="box">{{ card.registration_no }}</b></span>
                        <span class="lbl">Session</span><span class="colon">:</span>
                        <span><b class="box">{{ card.session }}</b></span>
                    </div>
                    <div class="line">
                        <span class="lbl">Student's Name</span><span class="colon">:</span>
                        <strong>{{ card.name }}</strong>
                    </div>
                    <div class="line">
                        <span class="lbl">Father's Name</span><span class="colon">:</span>
                        <span>{{ card.father }}</span>
                    </div>
                    <div class="line">
                        <span class="lbl">Mother's Name</span><span class="colon">:</span>
                        <span>{{ card.mother }}</span>
                    </div>
                    <div class="line">
                        <span class="lbl">Gender</span><span class="colon">:</span>
                        <span>{{ card.gender }}</span>
                    </div>
                    <div class="line split">
                        <span class="lbl">Class</span><span class="colon">:</span>
                        <span>{{ card.class_label }}</span>
                        <span class="lbl">Class Roll</span><span class="colon">:</span>
                        <span>{{ card.roll }}</span>
                    </div>
                    <div class="line split">
                        <span class="lbl">Group</span><span class="colon">:</span>
                        <span>{{ card.group }}</span>
                        <span class="lbl">Section</span><span class="colon">:</span>
                        <span>{{ card.section }}</span>
                    </div>
                    <div class="line">
                        <span class="lbl">EIIN</span><span class="colon">:</span>
                        <span>{{ card.eiin }}</span>
                    </div>
                    <div class="line">
                        <span class="lbl">Name of the Institute</span><span class="colon">:</span>
                        <strong>{{ card.institute }}</strong>
                    </div>
                    <div class="line">
                        <span class="lbl">Thana/Upazilla</span><span class="colon">:</span>
                        <span>{{ card.thana }}</span>
                    </div>
                    <div class="line">
                        <span class="lbl">District</span><span class="colon">:</span>
                        <span>{{ card.district }}</span>
                    </div>
                </div>
                <aside class="aside">
                    <div class="photo">
                        <img v-if="card.photo_url" :src="card.photo_url" alt="">
                        <span v-else>{{ card.initial }}</span>
                    </div>
                    <div class="qr" v-html="card.qr" />
                </aside>
            </div>

            <section class="panel">
                <h2>Information of SSC/Equivalent Examination</h2>
                <div class="ssc">
                    <span>Roll : <b>{{ card.ssc_roll }}</b></span>
                    <span>Registration No : <b>{{ card.ssc_registration_no }}</b></span>
                    <span>Passing Year : <b>{{ card.ssc_year }}</b></span>
                    <span>Board : <b>{{ card.ssc_board }}</b></span>
                </div>
            </section>

            <section class="panel subjects">
                <h2>Subject Code and Subject Name</h2>
                <div class="cols">
                    <div>
                        <p v-for="(line, i) in card.subjects_left" :key="'l'+i">{{ line }}</p>
                    </div>
                    <div>
                        <p v-for="(line, i) in card.subjects_right" :key="'r'+i">{{ line }}</p>
                    </div>
                </div>
                <p class="optional">OPTIONAL SUBJECT : {{ card.optional }}</p>
            </section>

            <footer class="foot">
                <div class="signs">
                    <div><span class="sign-line">Student's Signature</span></div>
                    <div><span class="sign-line">Head of the Institute</span></div>
                    <div>
                        <span v-if="school.inspector" class="who">{{ school.inspector }}</span>
                        <span class="sign-line">Inspector of Colleges</span>
                    </div>
                </div>
                <p class="note"><strong>Note :</strong> This registration card is valid up to {{ card.valid_until }} . Examinee must bring this card in the examination hall.</p>
                <p class="printed">Print Date: {{ card.printed_on }}</p>
            </footer>
            </div>
            </div>
        </article>
    </div>
</template>

<style scoped>
.empty { padding: 2rem; color: #64748b; }

.deck { display: flex; flex-direction: column; gap: 16px; align-items: center; }

.sheet {
    position: relative;
    width: 196mm;
    min-height: 281mm;
    box-sizing: border-box;
    padding: 0;
    background: #fff;
    color: #111;
    font-family: "Times New Roman", Times, "Nirmala UI", serif;
    font-size: 12.5px;
    line-height: 1.35;
    display: flex;
    flex-direction: column;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
}

.frame {
    flex: 1;
    display: flex;
    box-sizing: border-box;
    min-height: 281mm;
    padding: 1.4mm;
    border: 2.5px solid #111;
    background: #fff;
}

.frame-inner {
    position: relative;
    flex: 1;
    display: flex;
    flex-direction: column;
    box-sizing: border-box;
    min-height: 0;
    padding: 4mm 5mm 3.5mm;
    border: 1px solid #111;
    background: #fff;
}

.mark {
    position: absolute;
    left: 50%;
    top: 48%;
    width: 120mm;
    transform: translate(-50%, -50%);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    z-index: 0;
}

.watermark {
    width: 72mm;
    height: 72mm;
    object-fit: contain;
    opacity: 0.16;
}

.mark-name {
    margin: 2mm 0 0;
    max-width: 150mm;
    text-align: center;
    font-family: "Noto Serif Bengali", "Nirmala UI", "Times New Roman", serif;
    font-size: 28px;
    font-weight: 800;
    line-height: 1.2;
    color: #111;
    opacity: 0.1;
}

.head, .serial, .identity, .panel, .foot { position: relative; z-index: 1; }

.head {
    margin-bottom: 2mm;
    text-align: center;
}

.school-row {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 4mm;
    text-align: left;
}

.school-text { min-width: 0; }

.addr, .contact {
    margin: 0.6mm 0 0;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.35;
}

.contact { display: flex; flex-wrap: wrap; gap: 1.5mm 4mm; }

.logo {
    width: 24mm;
    height: 24mm;
    object-fit: contain;
    flex: 0 0 auto;
}

.logo-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #1d4ed8;
    color: #1d4ed8;
    font-weight: 800;
    font-size: 18px;
}

h1 {
    margin: 0;
    font-family: "Noto Serif Bengali", "Nirmala UI", "Times New Roman", serif;
    font-size: 26px;
    font-weight: 800;
    line-height: 1.15;
    color: #9f1239;
}

.badge-line { margin-top: 1.5mm; }

.badge-outline {
    display: inline-block;
    border: 2px solid #1d4ed8;
    color: #1d4ed8;
    font-weight: 800;
    letter-spacing: 0.04em;
    padding: 1px 12px 0;
    font-size: 15px;
}

.badge-fill {
    display: inline-block;
    background: #1d4ed8;
    color: #fff;
    font-weight: 800;
    letter-spacing: 0.05em;
    padding: 2px 16px 1px;
    font-size: 14px;
}

.serial { margin: 1mm 0 1.5mm; font-size: 13px; }

.identity {
    display: grid;
    grid-template-columns: 1fr 32mm;
    gap: 3mm;
}

.line {
    display: grid;
    grid-template-columns: 46mm 4mm 1fr;
    align-items: baseline;
    margin: 0.6mm 0;
}

.line.split { grid-template-columns: 46mm 4mm 1fr 28mm 4mm auto; }

.lbl { font-weight: 700; }
.colon { text-align: center; }

.box {
    display: inline-block;
    border: 1.5px solid #111;
    padding: 0 6px 1px;
    min-width: 28mm;
    text-align: center;
    font-weight: 800;
}

.aside { text-align: center; }

.photo {
    width: 28mm;
    height: 34mm;
    margin-left: auto;
    border: 1px solid #7dd3fc;
    background: #e0f2fe;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    font-size: 22px;
    font-weight: 700;
    color: #0369a1;
}

.photo img { width: 100%; height: 100%; object-fit: cover; }

.qr { width: 24mm; height: 24mm; margin: 2mm 0 0 auto; }
.qr :deep(svg) { width: 24mm; height: 24mm; display: block; }

.panel {
    margin-top: 3mm;
    border: 1.5px solid #111;
}

.panel h2 {
    margin: 0;
    text-align: center;
    font-size: 13px;
    font-weight: 800;
    border-bottom: 1px solid #111;
    padding: 1.5px 4px;
}

.ssc {
    display: flex;
    justify-content: space-between;
    gap: 3mm;
    padding: 2px 4mm;
    font-size: 12px;
}

.cols {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 8mm;
    padding: 2mm 5mm 1mm;
    font-size: 12px;
}

.cols p { margin: 0.4mm 0; }

.optional {
    margin: 0;
    text-align: center;
    font-weight: 800;
    padding: 1.5mm 2mm 2mm;
}

.foot { margin-top: auto; }

.signs {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    text-align: center;
    margin-top: 12mm;
    font-size: 12px;
}

.who { display: block; font-weight: 800; font-size: 11px; margin-bottom: 1mm; }

.sign-line {
    display: inline-block;
    min-width: 42mm;
    border-top: 1px solid #111;
    padding-top: 1mm;
}

.note {
    margin: 4mm 0 0;
    border-top: 1px solid #111;
    padding-top: 1mm;
    font-size: 12px;
}

.printed { margin: 0.5mm 0 0; font-size: 11px; }

@media print {
    @page { size: A4 portrait; margin: 6mm; }

    .deck { gap: 0; }
    .sheet {
        width: auto;
        min-height: 0;
        height: 276mm;
        box-shadow: none;
        page-break-after: always;
        break-after: page;
    }
    .frame {
        min-height: 276mm;
        height: 276mm;
    }
    .frame-inner { min-height: 0; height: 100%; }
    .sheet:last-child { page-break-after: auto; break-after: auto; }
}
</style>
