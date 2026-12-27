<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Capacitor } from '@capacitor/core';
import { App as CapApp } from '@capacitor/app';
import { BellRing, ChevronDown, X } from 'lucide-vue-next';

const isNative = Capacitor.isNativePlatform();
const notificationsGranted = ref(true);
const batteryUnrestricted = ref(true);
const manufacturer = ref('');
const dismissed = ref(false);
const showOemGuide = ref(false);
let appStateHandle = null;

const needsSetup = computed(
    () => isNative && !dismissed.value && (!notificationsGranted.value || !batteryUnrestricted.value),
);

const isOemRestricted = computed(() => {
    const m = manufacturer.value.toLowerCase();
    return ['xiaomi', 'redmi', 'oppo', 'vivo', 'realme', 'tecno', 'infinix'].some((k) => m.includes(k));
});

async function refreshStatus() {
    if (!isNative) return;
    const plugin = Capacitor.Plugins?.CameraPermission;
    if (!plugin?.checkCallReadiness) return;
    try {
        const res = await plugin.checkCallReadiness();
        notificationsGranted.value = Boolean(res?.notificationsGranted);
        batteryUnrestricted.value = Boolean(res?.batteryUnrestricted);
        manufacturer.value = res?.manufacturer || '';
    } catch {
        // ignore
    }
}

async function enableCallAlerts() {
    const plugin = Capacitor.Plugins?.CameraPermission;
    if (!plugin) return;
    try {
        if (!notificationsGranted.value && plugin.requestNotificationPermission) {
            const res = await plugin.requestNotificationPermission();
            notificationsGranted.value = Boolean(res?.granted);
        }
        if (!batteryUnrestricted.value && plugin.requestBatteryOptimization) {
            await plugin.requestBatteryOptimization();
        }
    } catch {
        // ignore
    }
}

onMounted(async () => {
    if (!isNative) return;
    await refreshStatus();
    try {
        appStateHandle = await CapApp.addListener('appStateChange', ({ isActive }) => {
            if (isActive) refreshStatus();
        });
    } catch {
        // ignore
    }
});

onBeforeUnmount(() => {
    if (appStateHandle?.remove) appStateHandle.remove();
});
</script>

<template>
    <div
        v-if="needsSetup"
        class="mx-4 mt-3 rounded-2xl border border-amber-200 bg-amber-50 p-3.5 text-amber-950 shadow-sm dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-100"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-2.5">
                <BellRing class="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-300" />
                <div class="text-xs">
                    <p class="font-bold">Call Readiness</p>
                    <p class="mt-0.5 text-amber-800 dark:text-amber-200">
                        ইনকামিং কল অ্যালার্ট পেতে Notifications ও Battery (No restrictions) চালু করুন।
                    </p>
                </div>
            </div>
            <button
                type="button"
                class="rounded-lg p-1 text-amber-700 hover:bg-amber-200/50 dark:text-amber-300"
                aria-label="Dismiss"
                @click="dismissed = true"
            >
                <X class="size-4" />
            </button>
        </div>

        <div class="mt-2.5 flex flex-wrap items-center gap-2">
            <button type="button" class="btn btn-primary btn-xs" @click="enableCallAlerts">
                Enable Call Alerts
            </button>
            <button
                v-if="isOemRestricted || !batteryUnrestricted"
                type="button"
                class="inline-flex items-center gap-1 text-xs font-semibold text-amber-800 hover:underline dark:text-amber-200"
                @click="showOemGuide = !showOemGuide"
            >
                OEM Autostart Guide <ChevronDown class="size-3.5" />
            </button>
        </div>

        <p v-if="showOemGuide" class="mt-2 rounded-xl bg-white/70 p-2.5 text-[11px] text-slate-700 dark:bg-slate-900/60 dark:text-slate-200">
            Xiaomi/Redmi, Oppo, Vivo, Realme বা Tecno ফোনে ব্যাকগ্রাউন্ড কল পেতে:
            <strong>App Info &rarr; Battery &rarr; No restrictions</strong> এবং <strong>Autostart</strong> চালু রাখুন।
        </p>
    </div>
</template>
