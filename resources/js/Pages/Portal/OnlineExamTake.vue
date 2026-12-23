<script setup>
import { computed, onBeforeUnmount, reactive, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import PortalShell from '../../Components/PortalShell.vue';

const props = defineProps({
    children: { type: Array, required: true },
    selected: { type: [Number, null], default: null },
    student: { type: Object, default: null },
    application: { type: Object, default: null },
    mode: { type: String, required: true },
    exam: { type: Object, required: true },
    questions: { type: Array, default: () => [] },
    answers: { type: Object, default: () => ({}) },
});

const chosen = reactive({});
for (const question of props.questions) {
    const saved = props.answers?.[question.id] || props.answers?.[String(question.id)] || [];
    chosen[question.id] = Array.isArray(saved) ? saved.map(Number) : [];
}

const form = useForm({ answers: {} });
const now = ref(Date.now());
let timer;
let sent = false;

const remaining = computed(() => {
    if (!props.exam.deadline_at) return 0;
    return Math.max(0, Math.floor((new Date(props.exam.deadline_at).getTime() - now.value) / 1000));
});
const clock = computed(() => {
    const m = String(Math.floor(remaining.value / 60)).padStart(2, '0');
    const s = String(remaining.value % 60).padStart(2, '0');
    return `${m}:${s}`;
});

function query() {
    return props.selected ? `?student_id=${props.selected}` : '';
}

function pick(question, option) {
    if (props.mode !== 'exam') return;
    if (question.type === 'multi') {
        const list = chosen[question.id] || [];
        chosen[question.id] = list.includes(option)
            ? list.filter((n) => n !== option)
            : [...list, option];
        return;
    }
    chosen[question.id] = [option];
}

function submit() {
    if (sent || props.mode !== 'exam') return;
    sent = true;
    form.answers = { ...chosen };
    form.post(`/portal/online-exams/${props.exam.id}/submit${query()}`);
}

if (props.mode === 'exam') {
    timer = setInterval(() => {
        now.value = Date.now();
        if (remaining.value <= 0) submit();
    }, 1000);
}

onBeforeUnmount(() => clearInterval(timer));
</script>

<template>
    <Head :title="exam.title" />
    <PortalShell :title="exam.title" :subtitle="exam.subject" :children="children" :selected="selected" :student="student" :application="application">
        <div class="space-y-4">
            <div v-if="mode === 'intro'" class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                <p class="text-sm text-slate-500">{{ exam.paper }} · {{ exam.questions_count }} প্রশ্ন · {{ exam.total_marks }} নম্বর · {{ exam.duration_minutes }} মিনিট</p>
                <p class="mt-1 text-xs text-slate-400">{{ exam.starts_at }} – {{ exam.ends_at }}</p>
                <p v-if="exam.instructions" class="mt-4 whitespace-pre-line text-sm text-slate-700 dark:text-slate-200">{{ exam.instructions }}</p>
                <p class="mt-4 text-sm text-slate-500">জমা দেওয়ার পর নম্বর এই পরীক্ষার MCQ মার্ক হিসেবে মার্কশিটে যোগ হবে।</p>
                <Link
                    v-if="exam.open"
                    :href="`/portal/online-exams/${exam.id}/start${query()}`"
                    method="post"
                    as="button"
                    class="btn btn-primary mt-5"
                >পরীক্ষা শুরু করুন</Link>
                <p v-else class="mt-5 text-sm font-semibold text-amber-700">এই পরীক্ষা এখন খোলা নেই।</p>
                <Link href="/portal/online-exams" class="mt-4 inline-block text-sm font-semibold text-sky-700">সব পরীক্ষা</Link>
            </div>

            <template v-else-if="mode === 'exam'">
                <div class="sticky top-16 z-10 flex items-center justify-between rounded-2xl bg-slate-900 px-4 py-3 text-white">
                    <span class="text-sm">বাকি সময়</span>
                    <span class="font-mono text-lg font-bold" :class="remaining < 60 ? 'text-rose-300' : ''">{{ clock }}</span>
                </div>
                <form class="space-y-3" @submit.prevent="submit">
                    <article v-for="(question, i) in questions" :key="question.id" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                        <p class="font-semibold text-slate-900 dark:text-white">{{ i + 1 }}. {{ question.question }}</p>
                        <p class="mt-0.5 text-xs text-slate-400">{{ question.mark }} নম্বর</p>
                        <div class="mt-3 space-y-2">
                            <button
                                v-for="option in question.options"
                                :key="option.n"
                                type="button"
                                class="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left text-sm ring-1 transition"
                                :class="(chosen[question.id] || []).includes(option.n) ? 'bg-sky-500/10 ring-sky-500 text-sky-900' : 'ring-slate-200 text-slate-700'"
                                @click="pick(question, option.n)"
                            >
                                <span class="mt-0.5 inline-flex size-5 shrink-0 items-center justify-center rounded-full border text-[11px] font-bold">{{ option.n }}</span>
                                <span>{{ option.text }}</span>
                            </button>
                        </div>
                    </article>
                    <button type="submit" class="btn btn-primary w-full" :disabled="form.processing">জমা দিন</button>
                </form>
            </template>

            <div v-else class="space-y-3">
                <div class="rounded-2xl bg-white p-5 text-center shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                    <p class="text-sm text-slate-500">আপনার নম্বর</p>
                    <p class="mt-1 text-3xl font-bold text-slate-900 dark:text-white">{{ exam.score }} <span class="text-lg font-medium text-slate-400">/ {{ exam.total }}</span></p>
                    <p class="mt-2 text-sm text-slate-500">এই নম্বর {{ exam.paper }} পরীক্ষার {{ exam.subject }} বিষয়ের MCQ মার্ক হিসেবে সেভ হয়েছে।</p>
                    <p v-if="!exam.paper_published" class="mt-1 text-xs text-slate-400">মার্কশিট তখন দেখা যাবে, যখন স্কুল ফলাফল প্রকাশ করবে।</p>
                    <Link :href="`/portal/results${query()}`" class="mt-4 inline-block text-sm font-semibold text-sky-700">ফলাফল দেখুন</Link>
                </div>
                <article v-for="(question, i) in questions" :key="question.id" class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200/80 dark:bg-slate-900 dark:ring-white/10">
                    <p class="font-semibold" :class="question.right ? 'text-emerald-700' : 'text-rose-700'">{{ i + 1 }}. {{ question.question }}</p>
                    <ul class="mt-2 space-y-1 text-sm">
                        <li v-for="option in question.options" :key="option.n" :class="question.correct.includes(option.n) ? 'font-semibold text-emerald-700' : 'text-slate-600'">
                            {{ option.n }}. {{ option.text }}
                            <span v-if="question.given.includes(option.n)" class="text-xs text-slate-400"> · আপনার উত্তর</span>
                        </li>
                    </ul>
                </article>
            </div>
        </div>
    </PortalShell>
</template>
