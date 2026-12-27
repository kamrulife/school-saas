<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { ShieldAlert, X } from 'lucide-vue-next';

const isAndroidApk = ref(false);
const showSheet = ref(false);
const status = ref({
    notifications: true,
    fullScreenIntent: true,
    overlay: true,
    batteryUnrestricted: true,
    camera: true,
});

const permissionItems = [
    {
        key: 'notifications',
        label: 'Notifications / নোটিফিকেশন',
        reason: 'Attendance call ও জরুরি নোটিশ পাওয়ার জন্য প্রয়োজন।',
    },
    {
        key: 'fullScreenIntent',
        label: 'Full-Screen Call Alert',
        reason: 'স্ক্রিন লক থাকলেও ইনকামিং কল স্ক্রিন দেখানোর জন্য।',
    },
    {
        key: 'overlay',
        label: 'Display Over Other Apps',
        reason: 'অন্য অ্যাপের ওপর কল অ্যালার্ট পপআপ দেখানোর জন্য।',
    },
    {
        key: 'batteryUnrestricted',
        label: 'Unrestricted Battery',
        reason: 'ব্যাকগ্রাউন্ডে কল অ্যালার্ট বন্ধ না হওয়ার জন্য।',
    },
    {
        key: 'camera',
        label: 'Camera / ক্যামেরা',
        reason: 'QR/ID স্ক্যান ও ডকুমেন্ট আপলোডের জন্য।',
    },
];

const missingPermissions = computed(() =>
    permissionItems.filter((item) => status.value[item.key] === false)
);

const getPlugin = () => window?.Capacitor?.Plugins?.AppPermissions;

const refreshStatus = async () => {
    const plugin = getPlugin();
    if (!plugin?.getStatus) return;
    try {
        const res = await plugin.getStatus();
        if (res && typeof res === 'object') {
            status.value = {
                notifications: res.notifications !== false,
                fullScreenIntent: res.fullScreenIntent !== false,
                overlay: res.overlay !== false,
                batteryUnrestricted: res.batteryUnrestricted !== false,
                camera: res.camera !== false,
            };
        }
    } catch {
        // Ignore bridge errors outside native runtime
    }
};

const requestOne = async (key) => {
    const plugin = getPlugin();
    if (!plugin?.requestPermission) return;
    try {
        await plugin.requestPermission({ key });
        setTimeout(refreshStatus, 600);
    } catch {
        // Ignore
    }
};

let appStateHandle = null;
const onVisibilityChange = () => {
    if (document.visibilityState === 'visible') {
        refreshStatus();
    }
};

onMounted(async () => {
    const cap = window?.Capacitor;
    isAndroidApk.value = Boolean(cap?.isNativePlatform?.() && cap?.getPlatform?.() === 'android');
    if (!isAndroidApk.value) return;

    await refreshStatus();
    document.addEventListener('visibilitychange', onVisibilityChange);

    if (cap?.Plugins?.App?.addListener) {
        appStateHandle = await cap.Plugins.App.addListener('appStateChange', ({ isActive }) => {
            if (isActive) refreshStatus();
        });
    }
});

onUnmounted(() => {
    document.removeEventListener('visibilitychange', onVisibilityChange);
    appStateHandle?.remove?.();
});
</script>

<template>
    <div v-if="isAndroidApk && missingPermissions.length > 0" class="relative">
        <button
            type="button"
            @click="showSheet = true"
            class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-100"
        >
            <ShieldAlert class="h-3.5 w-3.5 text-amber-600" />
            <span>পারমিশন</span>
            <span class="inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-600 px-1 text-[10px] font-bold text-white">
                {{ missingPermissions.length }}
            </span>
        </button>

        <Teleport to="body">
            <div
                v-if="showSheet"
                class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-3 sm:items-center"
                @click.self="showSheet = false"
            >
                <div class="w-full max-w-md rounded-2xl bg-white p-4 shadow-xl">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900">অ্যাপ পারমিশন সেটআপ</h3>
                            <p class="text-xs text-slate-500">কল অ্যালার্ট ও স্ক্যানের জন্য নিচের পারমিশনগুলো চালু করুন</p>
                        </div>
                        <button
                            type="button"
                            @click="showSheet = false"
                            class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600"
                        >
                            <X class="h-4 w-4" />
                        </button>
                    </div>

                    <div class="mt-3 space-y-2.5">
                        <div
                            v-for="item in missingPermissions"
                            :key="item.key"
                            class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-2.5"
                        >
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-slate-800">{{ item.label }}</div>
                                <div class="text-[11px] text-slate-500">{{ item.reason }}</div>
                            </div>
                            <button
                                type="button"
                                @click="requestOne(item.key)"
                                class="shrink-0 rounded-lg bg-teal-700 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-teal-800"
                            >
                                চালু করুন
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </Teleport>
    </div>
</template>
