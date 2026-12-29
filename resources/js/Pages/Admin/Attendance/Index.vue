<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Capacitor } from '@capacitor/core';
import { App as CapApp } from '@capacitor/app';
import axios from 'axios';
import jsQR from 'jsqr';
import {
    ArrowLeft,
    Briefcase,
    Camera,
    CameraOff,
    CheckSquare,
    Clock3,
    Cpu,
    QrCode,
    RefreshCw,
    Settings2,
    User,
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
    scanLogs: { type: Array, default: () => [] },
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
const showLateModal = ref(false);
const code = ref('');

// Manual attendance state
const manualStatuses = ref({});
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
            next[r.id] = ['present', 'late', 'absent', 'leave'].includes(r.status) ? r.status : 'absent';
        }
        manualStatuses.value = next;
    },
    { immediate: true },
);

function isLockedManual(row) {
    return row?.source === 'scan' && (row?.status === 'present' || row?.status === 'late');
}

function setManualStatus(studentId, status) {
    const row = flatStudents.value.find((r) => r.id === studentId);
    if (isLockedManual(row)) return;
    manualStatuses.value = { ...manualStatuses.value, [studentId]: status };
}

function markAllManual(status) {
    const next = { ...manualStatuses.value };
    for (const r of flatStudents.value) {
        if (!isLockedManual(r)) {
            next[r.id] = status;
        }
    }
    manualStatuses.value = next;
}

function saveManualAttendance() {
    if (!flatStudents.value.length || manualSaving.value) return;
    manualSaving.value = true;
    manualMessage.value = '';
    const rows = flatStudents.value.map((r) => ({
        student_id: r.id,
        status: manualStatuses.value[r.id] || 'absent',
    }));

    router.post(
        '/attendance',
        { date: date.value, notify: true, rows },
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
const canvasEl = ref(null);
const cameraActive = ref(false);
const cameraError = ref('');
const cameraInfo = ref('');
const permissionState = ref('prompt');
const isNativePlatform = Capacitor.isNativePlatform();
const videoDevices = ref([]);
const selectedDeviceId = ref('');
const facingMode = ref('environment');
const isMirrored = ref(false);
const scanLogs = ref([...props.scanLogs]);
const lastScannedStudent = ref(null);

watch(
    () => props.scanLogs,
    (rows) => {
        scanLogs.value = [...(rows || [])];
    },
);
const manualQrCode = ref('');
const qrProcessing = ref(false);
let mediaStream = null;
let rafId = null;
let lastFrameAt = 0;
let popupTimer = null;
const recentScanGuard = new Map();
const recentErrorGuard = new Map();

function normalizeQrCode(raw) {
    let val = String(raw || '').trim();
    if (!val) return '';
    if (val.includes('/teachers/')) {
        try {
            const u = new URL(val);
            const parts = u.pathname.split('/').filter(Boolean);
            return `TCH:${parts[parts.length - 1] || val}`;
        } catch {
            const parts = val.split('/').filter(Boolean);
            return `TCH:${parts[parts.length - 1] || val}`;
        }
    }
    if (val.includes('/id/')) {
        try {
            const u = new URL(val);
            const parts = u.pathname.split('/').filter(Boolean);
            val = parts[parts.length - 1] || val;
        } catch {
            const parts = val.split('/').filter(Boolean);
            val = parts[parts.length - 1] || val;
        }
    }
    return val.replace(/^STU:/i, '').trim();
}

async function loadVideoDevices() {
    if (!navigator.mediaDevices?.enumerateDevices) return;
    try {
        const all = await navigator.mediaDevices.enumerateDevices();
        videoDevices.value = all.filter((d) => d.kind === 'videoinput');
    } catch {
        // ignore enumerate error
    }
}

async function openMediaStream() {
    const attempts = [];
    if (selectedDeviceId.value) {
        attempts.push({ video: { deviceId: { exact: selectedDeviceId.value } }, audio: false });
    }
    attempts.push({ video: { facingMode: { exact: facingMode.value } }, audio: false });
    attempts.push({ video: { facingMode: { ideal: facingMode.value } }, audio: false });
    attempts.push({ video: true, audio: false });

    let lastErr = null;
    for (const constraints of attempts) {
        try {
            return await navigator.mediaDevices.getUserMedia(constraints);
        } catch (err) {
            lastErr = err;
            if (err?.name === 'NotAllowedError' || err?.name === 'NotReadableError') {
                throw err;
            }
        }
    }
    throw lastErr;
}

async function openNativeSettings() {
    try {
        await Capacitor.Plugins?.CameraPermission?.openAppSettings?.();
    } catch {
        // ignore
    }
}

async function ensureCameraPermission() {
    const plugin = isNativePlatform ? Capacitor.Plugins?.CameraPermission : null;
    if (plugin) {
        try {
            let res = await plugin.checkCameraPermission();
            if (res?.state !== 'granted') {
                res = await plugin.requestCameraPermission();
            }
            permissionState.value = res?.state || 'denied';
            if (permissionState.value !== 'granted') {
                cameraError.value = 'Camera permission denied. Please allow camera access.';
                if (
                    permissionState.value === 'permanently_denied' &&
                    typeof window !== 'undefined' &&
                    !window.sessionStorage?.getItem('qr_cam_settings_opened')
                ) {
                    window.sessionStorage?.setItem('qr_cam_settings_opened', '1');
                    await openNativeSettings();
                }
                return false;
            }
            return true;
        } catch {
            // fallback to web getUserMedia
        }
    }

    if (navigator.permissions?.query) {
        try {
            const status = await navigator.permissions.query({ name: 'camera' });
            permissionState.value = status.state;
            if (status.state === 'denied') {
                cameraError.value = 'Camera permission denied. Please allow camera access.';
                return false;
            }
        } catch {
            // ignore unsupported permissions query
        }
    }
    return true;
}

async function startCamera(retried = false) {
    stopCamera();
    cameraError.value = '';
    cameraInfo.value = '';
    if (!navigator.mediaDevices?.getUserMedia) {
        cameraError.value = 'Camera access is not supported in this browser.';
        return;
    }
    const allowed = await ensureCameraPermission();
    if (!allowed) return;
    try {
        mediaStream = await openMediaStream();
        loadVideoDevices();
        const activeTrack = mediaStream.getVideoTracks()[0];
        const activeId = activeTrack?.getSettings?.().deviceId;
        if (activeId) {
            selectedDeviceId.value = activeId;
        }
        if (activeTrack?.label) {
            cameraInfo.value = activeTrack.label;
        }
        cameraActive.value = true;
        if (videoEl.value) {
            videoEl.value.srcObject = mediaStream;
            await videoEl.value.play();
        }

        const hasBarcodeDetector = typeof window !== 'undefined' && 'BarcodeDetector' in window;
        const detector = hasBarcodeDetector ? new window.BarcodeDetector({ formats: ['qr_code'] }) : null;
        if (detector && canvasEl.value) {
            canvasEl.value.width = 64;
            canvasEl.value.height = 64;
            detector.detect(canvasEl.value).catch(() => {});
        }
        let cachedCtx = null;

        const tick = (ts) => {
            if (!cameraActive.value || !videoEl.value) return;
            if (!qrProcessing.value && ts - lastFrameAt >= 40 && videoEl.value.readyState >= 2) {
                lastFrameAt = ts;
                if (detector) {
                    detector
                        .detect(videoEl.value)
                        .then((codes) => {
                            if (codes.length && codes[0].rawValue) {
                                handleQrDetected(codes[0].rawValue);
                            }
                        })
                        .catch(() => {});
                } else if (canvasEl.value && videoEl.value.videoWidth > 0) {
                    const vw = videoEl.value.videoWidth;
                    const vh = videoEl.value.videoHeight;
                    const targetW = Math.min(360, vw);
                    const targetH = Math.round((vh / vw) * targetW);
                    if (canvasEl.value.width !== targetW || canvasEl.value.height !== targetH) {
                        canvasEl.value.width = targetW;
                        canvasEl.value.height = targetH;
                        cachedCtx = canvasEl.value.getContext('2d', { willReadFrequently: true });
                    }
                    if (cachedCtx) {
                        cachedCtx.drawImage(videoEl.value, 0, 0, targetW, targetH);
                        const img = cachedCtx.getImageData(0, 0, targetW, targetH);
                        const decoded = jsQR(img.data, targetW, targetH, { inversionAttempts: 'dontInvert' });
                        if (decoded?.data) {
                            handleQrDetected(decoded.data);
                        }
                    }
                }
            }
            if (cameraActive.value) {
                rafId = window.requestAnimationFrame(tick);
            }
        };
        rafId = window.requestAnimationFrame(tick);
    } catch (err) {
        if (err?.name === 'NotReadableError' && !retried) {
            await new Promise((r) => setTimeout(r, 200));
            return startCamera(true);
        }
        if (err?.name === 'NotReadableError') {
            cameraError.value = 'Camera is in use by another app or unreadable.';
        } else if (err?.name === 'OverconstrainedError') {
            cameraError.value = 'Selected camera constraints are not supported on this device.';
        } else if (err?.name === 'NotAllowedError') {
            cameraError.value = 'Camera permission denied. Please allow camera access.';
        } else {
            cameraError.value = err?.message || 'Unable to access camera.';
        }
        stopCamera();
    }
}

async function flipCamera() {
    await loadVideoDevices();
    if (videoDevices.value.length > 1) {
        const currentId = selectedDeviceId.value || mediaStream?.getVideoTracks()?.[0]?.getSettings?.().deviceId;
        const idx = videoDevices.value.findIndex((d) => d.deviceId === currentId);
        const next = videoDevices.value[(idx + 1) % videoDevices.value.length];
        selectedDeviceId.value = next.deviceId;
        await startCamera();
        return;
    }

    isMirrored.value = !isMirrored.value;
    const label = mediaStream?.getVideoTracks()?.[0]?.label;
    cameraInfo.value = label
        ? `${label} (${isMirrored.value ? 'Flipped' : 'Normal'})`
        : isMirrored.value
          ? 'Preview flipped'
          : 'Preview normal';
}

function stopCamera() {
    cameraActive.value = false;
    if (rafId !== null) {
        window.cancelAnimationFrame(rafId);
        rafId = null;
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
    const clean = normalizeQrCode(rawCode);
    if (!clean || qrProcessing.value) return;

    const now = Date.now();
    const lastSuccess = recentScanGuard.get(clean);
    if (lastSuccess && now - lastSuccess < 1800) return;

    const lastErr = recentErrorGuard.get(clean);
    if (lastErr && now - lastErr < 2500) return;

    qrProcessing.value = true;
    try {
        const { data } = await axios.post(
            '/attendance/scan',
            { code: clean, date: date.value },
            { headers: { Accept: 'application/json' } },
        );
        recentScanGuard.set(clean, now);
        const isAlready = data.status === 'already_present' || Boolean(data.duplicate);
        const firstStatus = data.first_status || data.status || 'present';
        const firstScannedAt = data.first_scanned_at || data.time || new Date().toLocaleTimeString();
        const userType = data.user_type || data.student?.user_type || 'student';

        if (data.student) {
            lastScannedStudent.value = {
                ...data.student,
                user_type: userType,
                status: firstStatus,
                duplicate: isAlready,
                time: firstScannedAt,
            };
            if (popupTimer) clearTimeout(popupTimer);
            popupTimer = window.setTimeout(() => {
                lastScannedStudent.value = null;
                popupTimer = null;
            }, 2000);

            if (!isAlready) {
                const logId = userType === 'teacher' ? `tch-${data.student.id}` : `stu-${data.student.id}`;
                scanLogs.value = scanLogs.value.filter(
                    (row) => row.id !== logId && row.person_key !== `${userType}:${data.student.id}`,
                );
                scanLogs.value.unshift({
                    id: logId,
                    person_key: `${userType}:${data.student.id}`,
                    user_type: userType,
                    name: data.student.name || clean,
                    avatar_url: data.student.photo_url || null,
                    class_name: data.student.class_name || null,
                    roll_no: data.student.roll_no ?? null,
                    status: firstStatus,
                    duplicate: false,
                    time: firstScannedAt,
                    ok: true,
                });
                if (scanLogs.value.length > 50) scanLogs.value.pop();
            }
        }
    } catch (err) {
        recentErrorGuard.set(clean, now);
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
    if (mode === 'qr') {
        startCamera();
    } else {
        stopCamera();
    }
});

let appStateHandle = null;

onMounted(async () => {
    if (isNativePlatform) {
        try {
            appStateHandle = await CapApp.addListener('appStateChange', async ({ isActive }) => {
                if (!isActive || activeMode.value !== 'qr') return;
                const plugin = Capacitor.Plugins?.CameraPermission;
                if (!plugin) return;
                const res = await plugin.checkCameraPermission();
                permissionState.value = res?.state || 'prompt';
                if (permissionState.value === 'granted' && !cameraActive.value) {
                    cameraError.value = '';
                    startCamera();
                }
            });
        } catch {
            // ignore
        }
    }
});

onBeforeUnmount(() => {
    stopCamera();
    if (popupTimer) clearTimeout(popupTimer);
    if (appStateHandle?.remove) appStateHandle.remove();
});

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
    <PageHeader v-if="activeMode !== 'manual' && activeMode !== 'qr'" title="Attendance control" subtitle="Choose ZKTeco device, Manual attendance, or ID Card QR scan.">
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
    <div v-if="!activeMode" class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3">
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
                    Mark or update Present, Late, Absent, or Leave for students.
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
                                    :disabled="isLockedManual(row)"
                                    :title="isLockedManual(row) ? 'Locked (ID Card Scan)' : opt.label"
                                    :aria-label="opt.label"
                                    class="flex h-7 w-8 items-center justify-center rounded-md text-xs font-semibold transition disabled:cursor-not-allowed disabled:opacity-60"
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
            <div v-if="videoDevices.length > 1" class="flex justify-end">
                <select
                    v-model="selectedDeviceId"
                    class="input w-auto text-xs"
                    @change="cameraActive && startCamera()"
                >
                    <option value="">Default Camera</option>
                    <option v-for="(d, idx) in videoDevices" :key="d.deviceId" :value="d.deviceId">
                        {{ d.label || `Camera ${idx + 1}` }}
                    </option>
                </select>
            </div>

            <div class="relative overflow-hidden rounded-xl bg-slate-950 aspect-video flex items-center justify-center">
                <video
                    ref="videoEl"
                    class="h-full w-full object-cover transition-transform duration-200"
                    :class="{ '-scale-x-100': isMirrored }"
                    playsinline
                    muted
                />
                <canvas ref="canvasEl" class="hidden" />
                <button
                    v-if="cameraActive"
                    type="button"
                    class="absolute right-2.5 top-2.5 inline-flex items-center gap-1.5 rounded-lg bg-slate-900/75 px-2.5 py-1.5 text-xs font-semibold text-white backdrop-blur-sm transition hover:bg-slate-900"
                    title="Flip Camera"
                    @click="flipCamera"
                >
                    <RefreshCw class="size-3.5" /> Flip
                </button>
                <div v-if="!cameraActive" class="absolute inset-0 flex flex-col items-center justify-center gap-2 text-slate-400">
                    <QrCode class="size-10 opacity-60" />
                    <button type="button" class="btn btn-primary btn-sm" @click="startCamera">
                        <Camera class="size-4" /> Start Camera
                    </button>
                </div>
            </div>

            <div v-if="cameraError" class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ cameraError }}</p>
                <button
                    v-if="isNativePlatform && (permissionState === 'permanently_denied' || permissionState === 'denied')"
                    type="button"
                    class="btn btn-secondary btn-xs"
                    @click="openNativeSettings"
                >
                    Open Settings
                </button>
            </div>

            <form class="flex items-center gap-2" @submit.prevent="submitManualQr">
                <input
                    v-model="manualQrCode"
                    type="text"
                    class="input min-w-0 flex-1"
                    placeholder="Or type/paste QR code (e.g. STU:2600001)"
                />
                <button type="submit" class="btn btn-primary shrink-0" :disabled="qrProcessing">Scan</button>
                <button
                    type="button"
                    class="btn btn-secondary shrink-0 px-3"
                    title="Attendance & SMS rules"
                    aria-label="Attendance & SMS rules"
                    @click="showLateModal = true"
                >
                    <Settings2 class="size-4" />
                </button>
            </form>
        </div>

        <!-- Attendance & SMS Rules Modal -->
        <div
            v-if="showLateModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
            @click="showLateModal = false"
        >
            <div class="card w-full max-w-md space-y-4 p-5 shadow-2xl" @click.stop>
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold text-slate-900 dark:text-white">Attendance &amp; SMS rules</h3>
                    <button type="button" class="text-xs text-slate-400 hover:text-slate-600" @click="showLateModal = false">
                        Close
                    </button>
                </div>
                <form
                    class="space-y-4"
                    @submit.prevent="settingsForm.post('/attendance/settings', { preserveScroll: true, onSuccess: () => (showLateModal = false) })"
                >
                    <div>
                        <label class="label">Late after</label>
                        <input v-model="settingsForm.late_after" type="time" class="input" required />
                        <p v-if="settingsForm.errors.late_after" class="field-error">{{ settingsForm.errors.late_after }}</p>
                    </div>
                    <div class="space-y-2 text-sm">
                        <label class="flex items-center gap-2"><input v-model="settingsForm.sms_clock_in" type="checkbox" class="size-4 accent-brand-600" /> SMS on Clock In</label>
                        <label class="flex items-center gap-2"><input v-model="settingsForm.sms_clock_out" type="checkbox" class="size-4 accent-brand-600" /> SMS on Clock Out</label>
                        <label class="flex items-center gap-2"><input v-model="settingsForm.sms_absent" type="checkbox" class="size-4 accent-brand-600" /> SMS on Absent</label>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" class="btn btn-ghost" @click="showLateModal = false">Cancel</button>
                        <button type="submit" class="btn btn-primary" :disabled="settingsForm.processing">Save rules</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="space-y-4">
            <div
                v-if="lastScannedStudent"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
                @click="lastScannedStudent = null"
            >
                <div class="card w-full max-w-md p-5 shadow-2xl ring-1 ring-slate-200 dark:ring-white/10" @click.stop>
                    <div class="flex items-start gap-4">
                        <img
                            v-if="lastScannedStudent.photo_url"
                            :src="lastScannedStudent.photo_url"
                            :alt="lastScannedStudent.name"
                            class="size-16 shrink-0 rounded-xl object-cover ring-1 ring-slate-200 dark:ring-white/10"
                        />
                        <div
                            v-else
                            class="flex size-16 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-slate-400 ring-1 ring-slate-200 dark:bg-white/10 dark:ring-white/10"
                        >
                            <User class="size-8" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h4 class="text-base font-bold text-slate-900 dark:text-white">{{ lastScannedStudent.name }}</h4>
                                    <p class="text-xs text-slate-500">ID: {{ lastScannedStudent.student_uid || '—' }}</p>
                                </div>
                                <div class="text-right">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold capitalize"
                                        :class="lastScannedStudent.duplicate ? 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-200' : statusClass(lastScannedStudent.status)"
                                    >
                                        {{ lastScannedStudent.duplicate ? 'Already Marked' : lastScannedStudent.status }}
                                    </span>
                                    <p class="mt-0.5 text-[11px] text-slate-400">
                                        {{ lastScannedStudent.duplicate ? `${lastScannedStudent.status} · ${lastScannedStudent.time}` : lastScannedStudent.time }}
                                    </p>
                                </div>
                            </div>
                            <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs sm:grid-cols-3">
                                <div>
                                    <dt class="text-slate-400">Class</dt>
                                    <dd class="font-medium text-slate-700 dark:text-slate-200">
                                        {{ lastScannedStudent.class_name || '—' }}{{ lastScannedStudent.section_name ? ` (${lastScannedStudent.section_name})` : '' }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Roll</dt>
                                    <dd class="font-medium text-slate-700 dark:text-slate-200">{{ lastScannedStudent.roll_no ?? '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Father</dt>
                                    <dd class="truncate font-medium text-slate-700 dark:text-slate-200">{{ lastScannedStudent.father_name || '—' }}</dd>
                                </div>
                                <div>
                                    <dt class="text-slate-400">Phone</dt>
                                    <dd class="font-medium text-slate-700 dark:text-slate-200">{{ lastScannedStudent.phone || '—' }}</dd>
                                </div>
                                <div class="col-span-2">
                                    <dt class="text-slate-400">Address</dt>
                                    <dd class="truncate font-medium text-slate-700 dark:text-slate-200">{{ lastScannedStudent.address || '—' }}</dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="max-h-[420px] divide-y divide-slate-100 overflow-y-auto dark:divide-white/5">
                    <div v-for="item in scanLogs" :key="item.id" class="flex items-center justify-between gap-3 px-4 py-3 text-sm">
                        <div class="flex min-w-0 items-center gap-3">
                            <img
                                v-if="item.avatar_url"
                                :src="item.avatar_url"
                                :alt="item.name"
                                class="size-9 shrink-0 rounded-full object-cover ring-1 ring-slate-200 dark:ring-white/10"
                                @error="item.avatar_url = null"
                            />
                            <div
                                v-else
                                class="flex size-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-400 ring-1 ring-slate-200 dark:bg-white/10 dark:ring-white/10"
                            >
                                <User class="size-4" />
                            </div>
                            <div class="min-w-0">
                                <p class="truncate font-medium text-slate-900 dark:text-white">{{ item.name }}</p>
                                <p
                                    v-if="item.user_type !== 'teacher' && (item.class_name || item.roll_no !== null)"
                                    class="truncate text-xs text-slate-500"
                                >
                                    {{ [item.class_name, item.roll_no !== null && item.roll_no !== undefined ? `Roll ${item.roll_no}` : ''].filter(Boolean).join(' · ') }}
                                </p>
                            </div>
                        </div>
                        <div class="shrink-0 text-right">
                            <span
                                class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                :class="!item.ok ? 'bg-rose-100 text-rose-800 dark:bg-rose-500/15 dark:text-rose-200' : item.user_type === 'teacher' ? 'bg-indigo-100 text-indigo-800 dark:bg-indigo-500/15 dark:text-indigo-200' : 'bg-sky-100 text-sky-800 dark:bg-sky-500/15 dark:text-sky-200'"
                            >
                                {{ !item.ok ? 'Error' : item.user_type === 'teacher' ? 'Employee' : 'Student' }}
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
