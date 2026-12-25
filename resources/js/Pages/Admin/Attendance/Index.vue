<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ArrowLeft,
    Briefcase,
    Camera,
    CameraOff,
    CheckSquare,
    Clock3,
    Cpu,
    QrCode,
    Settings2,
    UserCheck,
    UserX,
    Users,
} from 'lucide-vue-next';
import PageHeader from '../../../Components/PageHeader.vue';
import { today } from '../../../Utils/format';

const props = defineProps({
    filters: { type: Object, required: true },
    summary: { type: Object, required: true },
    byClass: { type: Array, default: () => [] },
    staffSummary: { type: Object, required: true },
    staffRows: { type: Array, default: () => [] },
    recentPunches: { type: Array, default: () => [] },
    settings: { type: Object, required: true },
    lookups: { type: Object, required: true },
});

const date = ref(props.filters.date || today());
const classId = ref(props.filters.class_id ? Number(props.filters.class_id) : '');
const sectionId = ref(props.filters.section_id ? Number(props.filters.section_id) : '');
const tab = ref(props.filters.tab || 'all');
const view = ref(props.filters.view || 'students');
const activeMode = ref(null); // null = 3-card hub, 'zkteco' | 'manual' | 'qr'
const showSettings = ref(false);
const code = ref('');

// Manual attendance state
const manualStatuses = ref({});
const manualNotify = ref(true);
const manualSaving = ref(false);
const manualMessage = ref('');

const flatStudents = computed(() => {
    const list = [];
    for (const block of props.byClass) {
        for (const row of block.rows) {
            list.push({ ...row, class_label: block.label });
        }
    }
    return list;
});

watch(
    flatStudents,
    (rows) => {
        const next = {};
        for (const r of rows) {
            next[r.id] = ['present', 'late', 'absent', 'leave'].includes(r.status) ? r.status : 'present';
        }
        manualStatuses.value = next;
    },
    { immediate: true },
);

function setManualStatus(studentId, status) {
    manualStatuses.value = { ...manualStatuses.value, [studentId]: status };
}

function markAllManual(status) {
    const next = {};
    for (const r of flatStudents.value) {
        next[r.id] = status;
    }
    manualStatuses.value = next;
}

function saveManualAttendance() {
    if (!flatStudents.value.length || manualSaving.value) return;
    manualSaving.value = true;
    manualMessage.value = '';
    const rows = flatStudents.value.map((r) => ({
        student_id: r.id,
        status: manualStatuses.value[r.id] || 'present',
    }));

    router.post(
        '/attendance',
        { date: date.value, notify: manualNotify.value, rows },
        {
            preserveScroll: true,
            onSuccess: () => {
                manualMessage.value = 'Manual attendance saved.';
            },
            onFinish: () => {
                manualSaving.value = false;
            },
        },
    );
}

// QR / ID Card attendance state
const videoEl = ref(null);
const cameraActive = ref(false);
const cameraError = ref('');
const qrSupported = ref(typeof window !== 'undefined' && 'BarcodeDetector' in window);
const scanLogs = ref([]);
const manualQrCode = ref('');
const qrProcessing = ref(false);
let mediaStream = null;
let scanTimer = null;
const recentScanGuard = new Map();

async function startCamera() {
    cameraError.value = '';
    if (!navigator.mediaDevices?.getUserMedia) {
        cameraError.value = 'Camera access is not supported in this browser.';
        return;
    }
    try {
        mediaStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: 'environment' },
            audio: false,
        });
        cameraActive.value = true;
        if (videoEl.value) {
            videoEl.value.srcObject = mediaStream;
            await videoEl.value.play();
        }
        if (qrSupported.value) {
            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            const loop = async () => {
                if (!cameraActive.value || !videoEl.value) return;
                try {
                    if (videoEl.value.readyState >= 2) {
                        const codes = await detector.detect(videoEl.value);
                        if (codes.length && codes[0].rawValue) {
                            await handleQrDetected(codes[0].rawValue);
                        }
                    }
                } catch {
                    // ignore frame decode errors
                }
                if (cameraActive.value) {
                    scanTimer = window.setTimeout(loop, 350);
                }
            };
            scanTimer = window.setTimeout(loop, 350);
        }
    } catch (err) {
        cameraError.value = err?.message || 'Unable to access camera. Check browser permissions.';
        stopCamera();
    }
}

function stopCamera() {
    cameraActive.value = false;
    if (scanTimer) {
        clearTimeout(scanTimer);
        scanTimer = null;
    }
    if (mediaStream) {
        mediaStream.getTracks().forEach((t) => t.stop());
        mediaStream = null;
    }
    if (videoEl.value) {
        videoEl.value.srcObject = null;
    }
}

async function handleQrDetected(rawCode) {
    const clean = String(rawCode || '').trim();
    if (!clean || qrProcessing.value) return;

    const now = Date.now();
    const last = recentScanGuard.get(clean);
    if (last && now - last < 5000) {
        return;
    }
    recentScanGuard.set(clean, now);

    qrProcessing.value = true;
    try {
        const { data } = await axios.post(
            '/attendance/scan',
            { code: clean, date: date.value },
            { headers: { Accept: 'application/json' } },
        );
        scanLogs.value.unshift({
            id: `${now}-${clean}`,
            code: clean,
            name: data.student?.name || clean,
            student_uid: data.student?.student_uid || clean,
            status: data.status || 'present',
            duplicate: Boolean(data.duplicate),
            message: data.message,
            time: new Date().toLocaleTimeString(),
            ok: true,
        });
        if (scanLogs.value.length > 25) scanLogs.value.pop();
    } catch (err) {
        const msg = err?.response?.data?.message || 'Scan failed.';
        scanLogs.value.unshift({
            id: `${now}-${clean}`,
            code: clean,
            name: 'Unknown',
            student_uid: clean,
            status: 'error',
            duplicate: false,
            message: msg,
            time: new Date().toLocaleTimeString(),
            ok: false,
        });
    } finally {
        qrProcessing.value = false;
    }
}

function submitManualQr() {
    if (!manualQrCode.value.trim()) return;
    const val = manualQrCode.value.trim();
    manualQrCode.value = '';
    handleQrDetected(val);
}

watch(activeMode, (mode) => {
    if (mode !== 'qr') {
        stopCamera();
    }
});

onBeforeUnmount(stopCamera);

const settingsForm = useForm({
    late_after: props.settings.late_after,
    sms_clock_in: props.settings.sms_clock_in,
    sms_clock_out: props.settings.sms_clock_out,
    sms_absent: props.settings.sms_absent,
});

const closeForm = useForm({
    date: props.filters.date,
    class_id: props.filters.class_id || null,
    section_id: props.filters.section_id || null,
    notify: true,
});

const scan = useForm({ code: '', date: props.filters.date || today() });
const sim = useForm({ pin: '', time: '' });

const sections = computed(() =>
    props.lookups.sections.filter((s) => !classId.value || Number(s.parent) === Number(classId.value)),
);

const stats = computed(() => (view.value === 'staff' ? props.staffSummary : props.summary));

const selectedClassLabel = computed(() => {
    if (!classId.value) return 'All classes';
    return props.lookups.classes.find((c) => Number(c.id) === Number(classId.value))?.label || 'Class';
});

function apply() {
    router.get(
        '/attendance',
        {
            date: date.value,
            class_id: view.value === 'students' && classId.value ? Number(classId.value) : undefined,
            section_id: view.value === 'students' && sectionId.value ? Number(sectionId.value) : undefined,
            tab: tab.value,
            view: view.value,
        },
        { preserveState: true, replace: true },
    );
}

watch([date, classId, sectionId], apply);
watch([tab, view], apply);

function setTab(name) {
    tab.value = name;
}

function setView(name) {
    view.value = name;
}

function pickClass(id) {
    classId.value = id === '' || id === null ? '' : Number(id);
    sectionId.value = '';
}

function pickSection(id) {
    sectionId.value = id === '' || id === null ? '' : Number(id);
}

function submitScan() {
    scan.code = code.value;
    scan.date = date.value;
    scan.post('/attendance/scan', { preserveScroll: true, onSuccess: () => (code.value = '') });
}

function closeDay() {
    closeForm.date = date.value;
    closeForm.class_id = classId.value || null;
    closeForm.section_id = sectionId.value || null;
    if (!confirm('Unmarked students will be marked Absent. Continue?')) return;
    closeForm.post('/attendance/close-day', { preserveScroll: true });
}

function statusClass(status) {
    return (
        {
            present: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-200',
            late: 'bg-amber-100 text-amber-900 dark:bg-amber-500/15 dark:text-amber-200',
            absent: 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-200',
            leave: 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-200',
            unmarked: 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300',
        }[status] || 'bg-slate-100 text-slate-600'
    );
}
</script>

<template>
    <Head title="Attendance control" />
    <PageHeader v-if="activeMode !== 'manual'" title="Attendance control" subtitle="Choose ZKTeco device, Manual attendance, or ID Card QR scan.">
        <template #actions>
            <button v-if="activeMode" type="button" class="btn btn-secondary" @click="activeMode = null">
                <ArrowLeft class="size-4" /> Back to Hub
            </button>
            <Link href="/sms/settings" class="btn btn-secondary">SMS credentials</Link>
            <button type="button" class="btn btn-ghost" @click="showSettings = !showSettings">
                <Settings2 class="size-4" /> Settings
            </button>
        </template>
    </PageHeader>

    <!-- 3-Card Attendance Hub -->
    <div v-if="!activeMode" class="mb-6 grid gap-4 md:grid-cols-3">
        <button
            type="button"
            class="card group flex flex-col justify-between p-6 text-left transition hover:-translate-y-0.5 hover:ring-2 hover:ring-brand-500/40"
            @click="activeMode = 'zkteco'"
        >
            <div>
                <div class="mb-4 inline-flex rounded-xl bg-brand-50 p-3 text-brand-700 dark:bg-brand-500/15 dark:text-brand-300">
                    <Cpu class="size-6" />
                </div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">ZKTeco</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Biometric device attendance, live punches, class-wise student &amp; staff logs.
                </p>
            </div>
            <span class="mt-5 text-xs font-semibold text-brand-700 group-hover:underline dark:text-brand-300">
                Open ZKTeco Attendance &rarr;
            </span>
        </button>

        <button
            type="button"
            class="card group flex flex-col justify-between p-6 text-left transition hover:-translate-y-0.5 hover:ring-2 hover:ring-emerald-500/40"
            @click="activeMode = 'manual'"
        >
            <div>
                <div class="mb-4 inline-flex rounded-xl bg-emerald-50 p-3 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">
                    <CheckSquare class="size-6" />
                </div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">Manual Attendance</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Mark Present, Late, Absent, or Leave for students class &amp; section-wise.
                </p>
            </div>
            <span class="mt-5 text-xs font-semibold text-emerald-700 group-hover:underline dark:text-emerald-300">
                Take Manual Attendance &rarr;
            </span>
        </button>

        <button
            type="button"
            class="card group flex flex-col justify-between p-6 text-left transition hover:-translate-y-0.5 hover:ring-2 hover:ring-sky-500/40"
            @click="activeMode = 'qr'"
        >
            <div>
                <div class="mb-4 inline-flex rounded-xl bg-sky-50 p-3 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300">
                    <QrCode class="size-6" />
                </div>
                <h2 class="text-lg font-bold text-slate-900 dark:text-white">ID Card Attendance</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Open camera to scan Student ID Card QR codes with duplicate-scan protection.
                </p>
            </div>
            <span class="mt-5 text-xs font-semibold text-sky-700 group-hover:underline dark:text-sky-300">
                Open QR Scanner &rarr;
            </span>
        </button>
    </div>

    <!-- Manual Attendance Mode -->
    <div v-if="activeMode === 'manual'" class="space-y-3 sm:space-y-4">
        <div class="card p-2.5 sm:p-4">
            <div class="grid grid-cols-4 items-end gap-1.5 sm:flex sm:flex-wrap sm:items-end sm:justify-between sm:gap-3">
                <div class="min-w-0 sm:w-auto">
                    <label class="label text-xs">Date</label>
                    <input v-model="date" type="date" class="input h-9 w-full px-1.5 text-xs sm:w-auto sm:px-3" />
                </div>
                <div class="min-w-0 sm:w-auto">
                    <label class="label text-xs">Class</label>
                    <select v-model="classId" class="input h-9 w-full appearance-none px-2 text-xs sm:w-auto sm:px-3" @change="sectionId = ''">
                        <option value="">All</option>
                        <option v-for="c in lookups.classes" :key="c.id" :value="Number(c.id)">{{ c.label }}</option>
                    </select>
                </div>
                <div class="min-w-0 sm:w-auto">
                    <label class="label text-xs">Section</label>
                    <select
                        v-model="sectionId"
                        :disabled="!classId || !sections.length"
                        class="input h-9 w-full appearance-none px-2 text-xs disabled:opacity-50 sm:w-auto sm:px-3"
                    >
                        <option value="">All</option>
                        <option v-for="s in sections" :key="s.id" :value="Number(s.id)">{{ s.short }}</option>
                    </select>
                </div>
                <button
                    type="button"
                    class="btn btn-primary h-9 w-full px-2 text-xs sm:w-auto sm:px-4"
                    :disabled="manualSaving || !flatStudents.length"
                    @click="saveManualAttendance"
                >
                    {{ manualSaving ? 'Saving...' : 'Save' }}
                </button>
            </div>
            <p v-if="manualMessage" class="mt-2 text-xs font-medium text-emerald-700 dark:text-emerald-300">{{ manualMessage }}</p>
        </div>

        <div class="card overflow-hidden">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-slate-500">
                    <tr>
                        <th class="w-12 px-2 py-2.5 sm:w-auto sm:px-4 sm:py-3">Roll</th>
                        <th class="px-2 py-2.5 sm:px-4 sm:py-3">Student</th>
                        <th class="px-2 py-2.5 sm:px-4 sm:py-3">
                            <div class="flex justify-end gap-1 sm:justify-start sm:gap-1.5">
                                <button
                                    v-for="opt in [
                                        { key: 'present', short: 'P', label: 'Mark all Present' },
                                        { key: 'late', short: 'LT', label: 'Mark all Late' },
                                        { key: 'absent', short: 'A', label: 'Mark all Absent' },
                                        { key: 'leave', short: 'LV', label: 'Mark all Leave' },
                                    ]"
                                    :key="opt.key"
                                    type="button"
                                    :title="opt.label"
                                    :aria-label="opt.label"
                                    class="flex h-7 w-8 items-center justify-center rounded-md bg-slate-100 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/20"
                                    @click="markAllManual(opt.key)"
                                >
                                    {{ opt.short }}
                                </button>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                    <tr v-for="row in flatStudents" :key="row.id">
                        <td class="px-2 py-2.5 font-mono text-sm sm:px-4">{{ row.roll_no ?? '—' }}</td>
                        <td class="min-w-0 px-2 py-2.5 sm:px-4">
                            <div class="truncate text-sm font-medium">{{ row.name }}</div>
                            <div class="truncate text-xs text-slate-400">{{ row.student_uid }}</div>
                        </td>
                        <td class="px-2 py-2.5 sm:px-4">
                            <div class="flex justify-end gap-1 sm:justify-start sm:gap-1.5">
                                <button
                                    v-for="opt in [
                                        { key: 'present', short: 'P', label: 'Present' },
                                        { key: 'late', short: 'LT', label: 'Late' },
                                        { key: 'absent', short: 'A', label: 'Absent' },
                                        { key: 'leave', short: 'LV', label: 'Leave' },
                                    ]"
                                    :key="opt.key"
                                    type="button"
                                    :title="opt.label"
                                    :aria-label="opt.label"
                                    class="flex h-7 w-8 items-center justify-center rounded-md text-xs font-semibold transition"
                                    :class="manualStatuses[row.id] === opt.key ? statusClass(opt.key) + ' ring-2 ring-slate-400/50' : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-300'"
                                    @click="setManualStatus(row.id, opt.key)"
                                >
                                    {{ opt.short }}
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!flatStudents.length">
                        <td colspan="3" class="px-4 py-10 text-center text-slate-400">No students for these filters.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ID Card QR Attendance Mode -->
    <div v-else-if="activeMode === 'qr'" class="grid gap-4 lg:grid-cols-2">
        <div class="card space-y-4 p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="font-semibold text-slate-900 dark:text-white">ID Card QR Scanner</h3>
                    <p class="text-xs text-slate-500">Point the camera at a student ID card QR code.</p>
                </div>
                <div class="flex items-center gap-2">
                    <input v-model="date" type="date" class="input w-auto" />
                    <button v-if="!cameraActive" type="button" class="btn btn-primary" @click="startCamera">
                        <Camera class="size-4" /> Start Camera
                    </button>
                    <button v-else type="button" class="btn btn-secondary" @click="stopCamera">
                        <CameraOff class="size-4" /> Stop Camera
                    </button>
                </div>
            </div>

            <div class="relative overflow-hidden rounded-xl bg-slate-950 aspect-video flex items-center justify-center">
                <video ref="videoEl" class="h-full w-full object-cover" playsinline muted />
                <div v-if="!cameraActive" class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-slate-400">
                    <QrCode class="size-10 opacity-60" />
                    <p class="text-xs">Camera is off. Click "Start Camera" to scan.</p>
                </div>
            </div>

            <p v-if="cameraError" class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ cameraError }}</p>
            <p v-if="cameraActive && !qrSupported" class="text-xs text-amber-600 dark:text-amber-400">
                Native QR detection is not supported in this browser; use the manual ID input below.
            </p>

            <form class="flex gap-2" @submit.prevent="submitManualQr">
                <input
                    v-model="manualQrCode"
                    type="text"
                    class="input flex-1"
                    placeholder="Or type/paste QR code (e.g. STU:2600001)"
                />
                <button type="submit" class="btn btn-primary" :disabled="qrProcessing">Scan</button>
            </form>
        </div>

        <div class="card overflow-hidden">
            <header class="border-b border-slate-100 px-4 py-3 dark:border-white/5">
                <h3 class="font-semibold text-slate-900 dark:text-white">Scan Log</h3>
                <p class="text-xs text-slate-500">Duplicate scans on the same day are automatically guarded.</p>
            </header>
            <div class="max-h-[420px] divide-y divide-slate-100 overflow-y-auto dark:divide-white/5">
                <div v-for="item in scanLogs" :key="item.id" class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                    <div>
                        <p class="font-medium text-slate-900 dark:text-white">{{ item.name }}</p>
                        <p class="text-xs text-slate-500">{{ item.student_uid }} · {{ item.message }}</p>
                    </div>
                    <div class="text-right">
                        <span
                            class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize"
                            :class="item.duplicate ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-200' : item.ok ? statusClass(item.status) : 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-200'"
                        >
                            {{ item.duplicate ? 'Duplicate' : item.status }}
                        </span>
                        <p class="mt-1 text-[11px] text-slate-400">{{ item.time }}</p>
                    </div>
                </div>
                <p v-if="!scanLogs.length" class="px-4 py-10 text-center text-sm text-slate-400">
                    No scans yet in this session.
                </p>
            </div>
        </div>
    </div>

    <!-- ZKTeco (Existing Attendance Page) -->
    <template v-else-if="activeMode === 'zkteco'">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <div class="flex rounded-lg border border-slate-200 p-1 dark:border-white/10">
            <button type="button" class="btn" :class="view === 'students' ? 'btn-primary' : 'btn-ghost'" @click="setView('students')">
                <Users class="size-4" /> Students
            </button>
            <button type="button" class="btn" :class="view === 'staff' ? 'btn-primary' : 'btn-ghost'" @click="setView('staff')">
                <Briefcase class="size-4" /> Staff
            </button>
        </div>
        <input v-model="date" type="date" class="input w-auto" />
    </div>

    <div v-if="view === 'students'" class="card mb-4 space-y-3 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Class filter</p>
                <p class="text-sm font-medium text-slate-800 dark:text-slate-100">{{ selectedClassLabel }}</p>
            </div>
            <button
                v-if="classId"
                type="button"
                class="text-xs font-semibold text-brand-700 hover:underline dark:text-brand-300"
                @click="pickClass('')"
            >Clear class</button>
        </div>
        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="rounded-lg px-3 py-1.5 text-sm font-semibold transition"
                :class="!classId ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15'"
                @click="pickClass('')"
            >All classes</button>
            <button
                v-for="c in lookups.classes"
                :key="c.id"
                type="button"
                class="rounded-lg px-3 py-1.5 text-sm font-semibold transition"
                :class="Number(classId) === Number(c.id) ? 'bg-brand-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15'"
                @click="pickClass(c.id)"
            >{{ c.label }}</button>
        </div>
        <div v-if="classId && sections.length" class="border-t border-slate-100 pt-3 dark:border-white/5">
            <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Section filter</p>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rounded-lg px-3 py-1.5 text-sm font-medium transition"
                    :class="!sectionId ? 'bg-slate-800 text-white dark:bg-white dark:text-slate-900' : 'bg-slate-50 text-slate-600 ring-1 ring-slate-200 dark:bg-white/5 dark:text-slate-300 dark:ring-white/10'"
                    @click="pickSection('')"
                >All sections</button>
                <button
                    v-for="s in sections"
                    :key="s.id"
                    type="button"
                    class="rounded-lg px-3 py-1.5 text-sm font-medium transition"
                    :class="Number(sectionId) === Number(s.id) ? 'bg-slate-800 text-white dark:bg-white dark:text-slate-900' : 'bg-slate-50 text-slate-600 ring-1 ring-slate-200 dark:bg-white/5 dark:text-slate-300 dark:ring-white/10'"
                    @click="pickSection(s.id)"
                >{{ s.short }}</button>
            </div>
        </div>
    </div>

    <div v-if="showSettings" class="card mb-4 space-y-4 p-5">
        <h3 class="font-semibold text-slate-900 dark:text-white">Attendance & SMS rules</h3>
        <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="settingsForm.post('/attendance/settings', { preserveScroll: true })">
            <div>
                <label class="label">Late after</label>
                <input v-model="settingsForm.late_after" type="time" class="input" />
            </div>
            <div class="space-y-2 self-end text-sm">
                <label class="flex items-center gap-2"><input v-model="settingsForm.sms_clock_in" type="checkbox" class="size-4 accent-brand-600" /> SMS on Clock In</label>
                <label class="flex items-center gap-2"><input v-model="settingsForm.sms_clock_out" type="checkbox" class="size-4 accent-brand-600" /> SMS on Clock Out</label>
                <label class="flex items-center gap-2"><input v-model="settingsForm.sms_absent" type="checkbox" class="size-4 accent-brand-600" /> SMS on Absent</label>
            </div>
            <div class="sm:col-span-2 flex justify-end">
                <button class="btn btn-primary" :disabled="settingsForm.processing">Save rules</button>
            </div>
        </form>
    </div>

    <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-emerald-400/40" @click="setTab('present')">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Present</span>
                <UserCheck class="size-4 text-emerald-600" />
            </div>
            <p class="mt-2 text-3xl font-bold text-emerald-700 dark:text-emerald-300">{{ stats.present }}</p>
        </button>
        <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-amber-400/40" @click="setTab('late')">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Late</span>
                <Clock3 class="size-4 text-amber-600" />
            </div>
            <p class="mt-2 text-3xl font-bold text-amber-700 dark:text-amber-300">{{ stats.late }}</p>
        </button>
        <button type="button" class="card p-4 text-left transition hover:ring-2 hover:ring-rose-400/40" @click="setTab('absent')">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Absent / Unmarked</span>
                <UserX class="size-4 text-rose-600" />
            </div>
            <p class="mt-2 text-3xl font-bold text-rose-700 dark:text-rose-300">{{ (stats.absent || 0) + (stats.unmarked || 0) }}</p>
        </button>
        <button type="button" class="card p-4 text-left" @click="setTab('all')">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ view === 'staff' ? 'Staff' : 'Students' }}</span>
                <Users class="size-4 text-slate-500" />
            </div>
            <p class="mt-2 text-3xl font-bold text-slate-900 dark:text-white">{{ stats.total }}</p>
        </button>
    </div>

    <div class="mb-4 grid gap-4 lg:grid-cols-2">
        <form v-if="view === 'students'" class="card flex flex-wrap items-end gap-3 p-4" @submit.prevent="submitScan">
            <div class="min-w-56 flex-1">
                <label class="label">Scan or type student ID</label>
                <input v-model="code" type="text" class="input" placeholder="STU:2600001" />
                <p v-if="scan.errors.code" class="field-error">{{ scan.errors.code }}</p>
            </div>
            <button class="btn btn-primary" :disabled="scan.processing">Mark present</button>
            <button type="button" class="btn btn-secondary" :disabled="closeForm.processing" @click="closeDay">
                Close day + SMS
            </button>
        </form>

        <form class="card space-y-3 p-4" @submit.prevent="sim.post('/attendance/simulate-device', { preserveScroll: true })">
            <div>
                <p class="font-semibold text-slate-900 dark:text-white">Test device punch</p>
                <p class="text-xs text-slate-500">Test without Postman / ZK machine — enter a student or staff ZKTeco PIN.</p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">ZKTeco PIN</label>
                    <input v-model="sim.pin" class="input font-mono" placeholder="e.g. 1001" required />
                    <p v-if="sim.errors.pin" class="field-error">{{ sim.errors.pin }}</p>
                </div>
                <div>
                    <label class="label">Time (optional)</label>
                    <input v-model="sim.time" type="datetime-local" class="input" />
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <button class="btn btn-primary" :disabled="sim.processing">Send punch</button>
                <p class="self-center text-xs text-slate-500">1st punch = Clock In · 2nd punch = Clock Out</p>
            </div>
        </form>
    </div>

    <section v-if="recentPunches.length" class="card mb-4 overflow-x-auto">
        <header class="border-b border-slate-100 px-4 py-3 dark:border-white/5">
            <h3 class="font-semibold text-slate-900 dark:text-white">Today’s device punches</h3>
            <p class="text-xs text-slate-500">Entries here confirm that device or test punches are working.</p>
        </header>
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-2">PIN</th>
                    <th class="px-4 py-2">Name</th>
                    <th class="px-4 py-2">Type</th>
                    <th class="px-4 py-2">In</th>
                    <th class="px-4 py-2">Out</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2">Device</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="p in recentPunches" :key="p.id">
                    <td class="px-4 py-2 font-mono">{{ p.user_id }}</td>
                    <td class="px-4 py-2">{{ p.name }}</td>
                    <td class="px-4 py-2 capitalize">{{ p.person_type || '—' }}</td>
                    <td class="px-4 py-2 font-mono">{{ p.clock_in || '—' }}</td>
                    <td class="px-4 py-2 font-mono">{{ p.clock_out || '—' }}</td>
                    <td class="px-4 py-2">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize" :class="statusClass((p.status || '').toLowerCase())">{{ p.status }}</span>
                    </td>
                    <td class="px-4 py-2 text-xs text-slate-500">{{ p.device_sn || '—' }}</td>
                </tr>
            </tbody>
        </table>
    </section>

    <div class="mb-3 flex flex-wrap gap-2">
        <button type="button" class="btn" :class="tab === 'all' ? 'btn-primary' : 'btn-ghost'" @click="setTab('all')">All</button>
        <button type="button" class="btn" :class="tab === 'present' ? 'btn-primary' : 'btn-ghost'" @click="setTab('present')">Present</button>
        <button type="button" class="btn" :class="tab === 'late' ? 'btn-primary' : 'btn-ghost'" @click="setTab('late')">Late</button>
        <button type="button" class="btn" :class="tab === 'absent' ? 'btn-primary' : 'btn-ghost'" @click="setTab('absent')">Absent</button>
    </div>

    <!-- Students: class-wise blocks -->
    <div v-if="view === 'students'" class="space-y-4">
        <section v-for="block in byClass" :key="block.label" class="card overflow-hidden">
            <header class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 bg-slate-50 px-4 py-3 dark:border-white/5 dark:bg-white/5">
                <div>
                    <h3 class="font-semibold text-slate-900 dark:text-white">{{ block.label }}</h3>
                    <p class="text-xs text-slate-500">{{ block.total }} listed</p>
                </div>
                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-200">P {{ block.present }}</span>
                    <span class="rounded-full bg-amber-100 px-2.5 py-1 text-amber-900 dark:bg-amber-500/15 dark:text-amber-200">L {{ block.late }}</span>
                    <span class="rounded-full bg-rose-100 px-2.5 py-1 text-rose-800 dark:bg-rose-500/15 dark:text-rose-200">A {{ block.absent }}</span>
                </div>
            </header>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2">Roll</th>
                            <th class="px-4 py-2">Student</th>
                            <th class="px-4 py-2">Status</th>
                            <th class="px-4 py-2">Clock In</th>
                            <th class="px-4 py-2">Clock Out</th>
                            <th class="px-4 py-2">Source</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                        <tr v-for="row in block.rows" :key="row.id">
                            <td class="px-4 py-2.5">{{ row.roll_no ?? '—' }}</td>
                            <td class="px-4 py-2.5">
                                <div class="font-medium">{{ row.name }}</div>
                                <div class="text-xs text-slate-400">{{ row.student_uid }}</div>
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize" :class="statusClass(row.status)">{{ row.status }}</span>
                            </td>
                            <td class="px-4 py-2.5 font-mono">{{ row.clock_in || '—' }}</td>
                            <td class="px-4 py-2.5 font-mono">{{ row.clock_out || '—' }}</td>
                            <td class="px-4 py-2.5 text-xs uppercase text-slate-500">{{ row.source || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <p v-if="!byClass.length" class="card px-4 py-10 text-center text-slate-400">No students for these filters.</p>
    </div>

    <!-- Staff: separate panel -->
    <section v-else class="card overflow-x-auto">
        <header class="border-b border-slate-100 px-4 py-3 dark:border-white/5">
            <h3 class="font-semibold text-slate-900 dark:text-white">Staff attendance</h3>
            <p class="text-xs text-slate-500">Teachers & employees — separate from student classes.</p>
        </header>
        <table class="w-full min-w-[720px] text-left text-sm">
            <thead class="text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Designation</th>
                    <th class="px-4 py-3">ZK PIN</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Clock In</th>
                    <th class="px-4 py-3">Clock Out</th>
                    <th class="px-4 py-3">Source</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-white/5">
                <tr v-for="row in staffRows" :key="row.id">
                    <td class="px-4 py-2.5 font-medium">{{ row.name }}</td>
                    <td class="px-4 py-2.5">{{ row.designation }}{{ row.department ? ` · ${row.department}` : '' }}</td>
                    <td class="px-4 py-2.5 font-mono text-xs">{{ row.zk_user_id || '—' }}</td>
                    <td class="px-4 py-2.5">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize" :class="statusClass(row.status)">{{ row.status }}</span>
                    </td>
                    <td class="px-4 py-2.5 font-mono">{{ row.clock_in || '—' }}</td>
                    <td class="px-4 py-2.5 font-mono">{{ row.clock_out || '—' }}</td>
                    <td class="px-4 py-2.5 text-xs uppercase text-slate-500">{{ row.source || '—' }}</td>
                </tr>
                <tr v-if="!staffRows.length">
                    <td colspan="7" class="px-4 py-10 text-center text-slate-400">No staff in this list.</td>
                </tr>
            </tbody>
        </table>
    </section>
    </template>
</template>
