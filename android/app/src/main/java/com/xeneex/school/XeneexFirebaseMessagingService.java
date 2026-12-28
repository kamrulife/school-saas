package com.xeneex.school;

import android.content.Context;
import android.content.Intent;
import android.os.PowerManager;

import androidx.annotation.NonNull;
import androidx.core.content.ContextCompat;

import com.google.firebase.messaging.FirebaseMessagingService;
import com.google.firebase.messaging.RemoteMessage;

import java.util.Map;

public class XeneexFirebaseMessagingService extends FirebaseMessagingService {

    @Override
    public void onMessageReceived(@NonNull RemoteMessage remoteMessage) {
        Map<String, String> data = remoteMessage.getData();
        if (data.isEmpty()) {
            return;
        }

        String type = data.get("type");
        if ("attendance_call_cancel".equals(type)) {
            Intent stopIntent = new Intent(this, AttendanceCallService.class);
            stopIntent.setAction(AttendanceCallService.ACTION_STOP);
            startService(stopIntent);
            return;
        }

        if (!"attendance_call".equals(type)) {
            return;
        }

        PowerManager pm = (PowerManager) getSystemService(Context.POWER_SERVICE);
        PowerManager.WakeLock wl = null;
        if (pm != null && !pm.isInteractive()) {
            wl = pm.newWakeLock(
                    PowerManager.SCREEN_BRIGHT_WAKE_LOCK | PowerManager.ACQUIRE_CAUSES_WAKEUP | PowerManager.ON_AFTER_RELEASE,
                    "XeneexSchool:AttendanceCallWakeLock"
            );
            wl.acquire(20_000L);
        }

        try {
            Intent serviceIntent = new Intent(this, AttendanceCallService.class);
            serviceIntent.setAction(AttendanceCallService.ACTION_START);
            serviceIntent.putExtra("student_id", data.getOrDefault("student_id", ""));
            serviceIntent.putExtra("school_id", data.getOrDefault("school_id", ""));
            serviceIntent.putExtra("caller_title", data.getOrDefault("caller_title", "Xeneex School"));
            serviceIntent.putExtra("timestamp", data.getOrDefault("timestamp", ""));
            ContextCompat.startForegroundService(this, serviceIntent);
        } finally {
            if (wl != null && wl.isHeld()) {
                wl.release();
            }
        }
    }
}
