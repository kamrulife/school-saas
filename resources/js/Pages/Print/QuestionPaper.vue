<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';

const props = defineProps({
    paper: { type: Object, required: true },
    school: { type: Object, required: true },
});

const LETTERS = ['ক', 'খ', 'গ', 'ঘ'];

const mcqItems = computed(() =>
    props.paper.items.filter((q) => ['single', 'multi', 'true_false'].includes(q.type) || (q.options?.length ?? 0) > 0),
);

const otherItems = computed(() =>
    props.paper.items.filter((q) => !mcqItems.value.some((m) => m.no === q.no)),
);

const mcqCount = computed(() => mcqItems.value.length);

const perMark = computed(() => {
    if (!mcqCount.value) return 1;
    const marks = mcqItems.value.map((q) => Number(q.mark) || 1);
    const first = marks[0];
    return marks.every((m) => m === first) ? first : null;
});

const marksLine = computed(() => {
    if (!mcqCount.value) return `${props.paper.full_marks}`;
    if (perMark.value !== null) {
        return `${mcqCount.value} × ${perMark.value} = ${mcqCount.value * perMark.value}`;
    }
    return `${props.paper.full_marks}`;
});

function optionsFor(item) {
    if (item.options?.length) return item.options;
    if (item.type === 'true_false') return ['সত্য', 'মিথ্যা'];
    return [];
}
</script>

<template>
    <Head :title="paper.title">
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Noto+Serif+Bengali:wght@400;500;600;700&family=Source+Serif+4:opsz,wght@8..60,500;8..60,700&display=swap">
    </Head>

    <article class="qp" :class="{ 'qp--key': paper.with_answers }">
        <div class="qp-frame">
            <header class="qp-head">
                <div class="qp-brand">
                    <img v-if="school.logo" :src="school.logo" alt="" class="qp-logo">
                    <div class="qp-brand-text">
                        <p class="qp-eyebrow">প্রশ্নপত্র · Examination Paper</p>
                        <h1>{{ school.name }}</h1>
                        <p v-if="school.address" class="qp-addr">{{ school.address }}</p>
                    </div>
                </div>

                <div class="qp-title-block">
                    <h2>{{ paper.exam || paper.title }}</h2>
                    <p v-if="paper.exam && paper.title !== paper.exam" class="qp-subtitle">{{ paper.title }}</p>
                    <p v-if="paper.with_answers" class="qp-badge">Teacher’s Answer Key</p>
                </div>

                <div class="qp-meta">
                    <div v-if="paper.class_name" class="qp-meta-item">
                        <span class="qp-meta-label">শ্রেণী</span>
                        <strong>{{ paper.class_name }}</strong>
                    </div>
                    <div v-if="paper.subject" class="qp-meta-item">
                        <span class="qp-meta-label">বিষয়</span>
                        <strong>{{ paper.subject }}</strong>
                    </div>
                    <div class="qp-meta-item">
                        <span class="qp-meta-label">সময়</span>
                        <strong>{{ paper.duration_minutes ? `${paper.duration_minutes} মিনিট` : '—' }}</strong>
                    </div>
                    <div class="qp-meta-item">
                        <span class="qp-meta-label">পূর্ণমান</span>
                        <strong>{{ marksLine }}</strong>
                    </div>
                </div>

                <div class="qp-student">
                    <span>নাম: ______________________________</span>
                    <span>রোল: ____________</span>
                    <span>শিক্ষাবর্ষ: ____________</span>
                </div>
            </header>

            <template v-if="mcqCount">
                <section class="qp-block">
                    <div class="qp-block-head">
                        <h3>অংশ ক · বহুনির্বাচনী প্রশ্ন</h3>
                        <span>{{ mcqCount }}টি প্রশ্ন</span>
                    </div>
                    <p class="qp-help">
                        {{ paper.instructions || 'সকল প্রশ্নের উত্তর দাও।' }}
                        <template v-if="perMark !== null"> প্রতিটি প্রশ্নের মান {{ perMark }}।</template>
                        সঠিক উত্তরটি বৃত্তাকার / টিক চিহ্ন দিয়ে চিহ্নিত করো।
                    </p>

                    <div class="qp-columns">
                        <div v-for="item in mcqItems" :key="item.no" class="qp-q">
                            <div class="qp-q-row">
                                <span class="qp-no">{{ item.no }}</span>
                                <div class="qp-q-body">
                                    <p class="qp-text">{{ item.question }}</p>
                                    <ul v-if="optionsFor(item).length" class="qp-opts" :class="{ 'qp-opts--two': optionsFor(item).length <= 2 }">
                                        <li v-for="(opt, i) in optionsFor(item)" :key="i">
                                            <span class="qp-opt-letter">{{ LETTERS[i] }}</span>
                                            <span class="qp-opt-text">{{ opt }}</span>
                                        </li>
                                    </ul>
                                    <p v-if="paper.with_answers && item.answer" class="qp-ans">✓ {{ item.answer }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </template>

            <template v-if="otherItems.length">
                <section class="qp-block">
                    <div class="qp-block-head">
                        <h3>অংশ খ · বর্ণনামূলক প্রশ্ন</h3>
                        <span>{{ otherItems.length }}টি প্রশ্ন</span>
                    </div>
                    <div class="qp-written">
                        <div v-for="item in otherItems" :key="item.no" class="qp-q qp-q-written">
                            <div class="qp-q-row">
                                <span class="qp-no">{{ item.no }}</span>
                                <div class="qp-q-body">
                                    <p class="qp-text">
                                        {{ item.question }}
                                        <em class="qp-mark">[{{ item.mark }}]</em>
                                    </p>
                                    <div v-if="!paper.with_answers" class="qp-lines" aria-hidden="true">
                                        <span /><span /><span /><span /><span />
                                    </div>
                                    <p v-if="paper.with_answers && item.answer" class="qp-ans">✓ {{ item.answer }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </template>

            <footer class="qp-foot">
                <div>
                    <span>পরীক্ষার্থীর স্বাক্ষর</span>
                    <b>____________________</b>
                </div>
                <div>
                    <span>ইনভিজিলেটর</span>
                    <b>____________________</b>
                </div>
                <div>
                    <span>পরীক্ষক</span>
                    <b>____________________</b>
                </div>
            </footer>
        </div>
    </article>
</template>

<style>
.qp {
    --ink: #12263a;
    --muted: #5b6b7c;
    --line: #c5d0db;
    --soft: #f3f6f9;
    --accent: #1a4a72;
    --paper: #fffdf8;
    box-sizing: border-box;
    width: 210mm;
    min-height: 297mm;
    margin: 0 auto;
    padding: 7mm;
    background: #e8eef3;
    color: var(--ink);
    font-family: "Noto Serif Bengali", "Source Serif 4", Georgia, serif;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.qp-frame {
    min-height: calc(297mm - 14mm);
    background: var(--paper);
    border: 1.5px solid var(--ink);
    box-shadow: inset 0 0 0 3px #fff, inset 0 0 0 4.5px var(--ink);
    padding: 8mm 9mm 7mm;
}

.qp-head {
    margin-bottom: 5mm;
}

.qp-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--line);
}

.qp-logo {
    width: 52px;
    height: 52px;
    object-fit: contain;
    border-radius: 50%;
    border: 1px solid var(--line);
    background: #fff;
    flex-shrink: 0;
}

.qp-brand-text {
    flex: 1;
    text-align: center;
    min-width: 0;
}

.qp-eyebrow {
    margin: 0 0 2px;
    font-size: 9.5px;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: var(--muted);
    font-family: "Source Serif 4", Georgia, serif;
}

.qp-brand-text h1 {
    margin: 0;
    font-size: 20px;
    font-weight: 700;
    line-height: 1.25;
    color: var(--accent);
}

.qp-addr {
    margin: 3px 0 0;
    font-size: 10.5px;
    color: var(--muted);
}

.qp-title-block {
    text-align: center;
    margin: 8px 0 10px;
}

.qp-title-block h2 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
}

.qp-subtitle {
    margin: 3px 0 0;
    font-size: 12px;
    color: var(--muted);
}

.qp-badge {
    display: inline-block;
    margin-top: 6px;
    padding: 2px 10px;
    border: 1px solid #b45309;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 700;
    color: #9a3412;
    background: #fff7ed;
    font-family: "Source Serif 4", Georgia, serif;
}

.qp-meta {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 6px;
    margin-bottom: 8px;
}

.qp-meta-item {
    background: var(--soft);
    border: 1px solid var(--line);
    border-radius: 4px;
    padding: 5px 7px;
    text-align: center;
}

.qp-meta-label {
    display: block;
    font-size: 9.5px;
    color: var(--muted);
    margin-bottom: 1px;
    letter-spacing: 0.04em;
}

.qp-meta-item strong {
    font-size: 12px;
    font-weight: 700;
}

.qp-student {
    display: flex;
    flex-wrap: wrap;
    gap: 10px 18px;
    padding: 7px 8px;
    border: 1px dashed var(--line);
    border-radius: 4px;
    font-size: 11.5px;
    color: var(--muted);
}

.qp-block {
    margin-top: 4mm;
}

.qp-block-head {
    display: flex;
    align-items: baseline;
    justify-content: space-between;
    gap: 10px;
    padding: 5px 8px;
    margin-bottom: 5px;
    background: var(--accent);
    color: #fff;
    border-radius: 3px;
}

.qp-block-head h3 {
    margin: 0;
    font-size: 12.5px;
    font-weight: 700;
}

.qp-block-head span {
    font-size: 10.5px;
    opacity: 0.9;
    font-family: "Source Serif 4", Georgia, serif;
}

.qp-help {
    margin: 0 0 8px;
    font-size: 11px;
    color: var(--muted);
    line-height: 1.4;
}

.qp-columns {
    column-count: 2;
    column-gap: 8mm;
    column-rule: 1px solid var(--line);
}

.qp-q {
    break-inside: avoid;
    page-break-inside: avoid;
    margin: 0 0 8px;
}

.qp-q-row {
    display: flex;
    gap: 7px;
    align-items: flex-start;
}

.qp-no {
    flex-shrink: 0;
    width: 18px;
    height: 18px;
    margin-top: 1px;
    border-radius: 50%;
    border: 1px solid var(--accent);
    color: var(--accent);
    font-size: 10px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-family: "Source Serif 4", Georgia, serif;
}

.qp-q-body {
    flex: 1;
    min-width: 0;
}

.qp-text {
    margin: 0;
    font-size: 12px;
    line-height: 1.45;
    text-align: justify;
}

.qp-opts {
    list-style: none;
    margin: 4px 0 0;
    padding: 0;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3px 8px;
}

.qp-opts--two {
    grid-template-columns: 1fr 1fr;
}

.qp-opts li {
    display: flex;
    gap: 5px;
    align-items: flex-start;
    font-size: 11.5px;
    line-height: 1.35;
}

.qp-opt-letter {
    flex-shrink: 0;
    width: 15px;
    height: 15px;
    border: 1px solid #8aa0b5;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 9.5px;
    font-weight: 700;
    color: var(--accent);
    margin-top: 1px;
}

.qp-opt-text {
    flex: 1;
}

.qp-ans {
    margin: 4px 0 0;
    font-size: 11px;
    font-weight: 700;
    color: #166534;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    border-radius: 3px;
    padding: 2px 6px;
    display: inline-block;
}

.qp-written {
    column-count: 1;
}

.qp-q-written {
    margin-bottom: 10px;
    padding-bottom: 8px;
    border-bottom: 1px dotted var(--line);
}

.qp-mark {
    font-style: normal;
    font-size: 11px;
    color: var(--muted);
    white-space: nowrap;
}

.qp-lines {
    margin-top: 7px;
    display: grid;
    gap: 10px;
}

.qp-lines span {
    display: block;
    border-bottom: 1px solid #d5dee7;
    height: 12px;
}

.qp-foot {
    margin-top: 8mm;
    padding-top: 5mm;
    border-top: 1px solid var(--line);
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 12px;
    text-align: center;
}

.qp-foot span {
    display: block;
    font-size: 9.5px;
    color: var(--muted);
    margin-bottom: 10px;
    letter-spacing: 0.04em;
}

.qp-foot b {
    display: block;
    font-size: 12px;
    font-weight: 500;
    color: var(--ink);
}

.qp--key .qp-frame {
    box-shadow: inset 0 0 0 3px #fff, inset 0 0 0 4.5px #9a3412;
    border-color: #9a3412;
}

@media print {
    .qp {
        width: auto;
        min-height: 0;
        margin: 0;
        padding: 0;
        background: #fff;
    }

    .qp-frame {
        min-height: 0;
        box-shadow: inset 0 0 0 2.5px #fff, inset 0 0 0 4px var(--ink);
    }

    .qp--key .qp-frame {
        box-shadow: inset 0 0 0 2.5px #fff, inset 0 0 0 4px #9a3412;
    }
}
</style>
