package com.xeneex.school;

import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.content.Context;
import android.content.Intent;
import android.media.AudioAttributes;
import android.net.Uri;
import android.os.Build;
import android.os.PowerManager;

import androidx.annotation.NonNull;
import androidx.core.app.NotificationCompat;

import com.google.firebase.messaging.FirebaseMessagingService;
import com.google.firebase.messaging.RemoteMessage;

import java.util.Map;

public class XeneexFirebaseMessagingService extends FirebaseMessagingService {

    public static final String CHANNEL_ID = "attendance_call_channel";
    private static final int NOTIFICATION_ID = 9001;

    @Override
    public void onMessageReceived(@NonNull RemoteMessage remoteMessage) {
        Map<String, String> data = remoteMessage.getData();
        if (data.isEmpty()) {
            return;
        }

        String type = data.get("type");
        if (!"attendance_call".equals(type)) {
            return;
        }

        String studentId = data.getOrDefault("student_id", "");
        String schoolId = data.getOrDefault("school_id", "");
        String callerTitle = data.getOrDefault("caller_title", "Xeneex School");
        String timestamp = data.getOrDefault("timestamp", "");

        PowerManager pm = (PowerManager) getSystemService(Context.POWER_SERVICE);
        PowerManager.WakeLock wl = null;
        if (pm != null && !pm.isInteractive()) {
            wl = pm.newWakeLock(
                    PowerManager.FULL_WAKE_LOCK | PowerManager.ACQUIRE_CAUSES_WAKEUP | PowerManager.ON_AFTER_RELEASE,
                    "XeneexSchool:AttendanceCallWakeLock"
            );
            wl.acquire(10_000L);
        }

        try {
            createHighImportanceChannel();

            Intent fullScreenIntent = new Intent(this, IncomingCallActivity.class);
            fullScreenIntent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
            fullScreenIntent.putExtra("student_id", studentId);
            fullScreenIntent.putExtra("school_id", schoolId);
            fullScreenIntent.putExtra("caller_title", callerTitle);
            fullScreenIntent.putExtra("timestamp", timestamp);

            PendingIntent fullScreenPendingIntent = PendingIntent.getActivity(
                    this,
                    NOTIFICATION_ID,
                    fullScreenIntent,
                    PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE
            );

            NotificationCompat.Builder builder = new NotificationCompat.Builder(this, CHANNEL_ID)
                    .setSmallIcon(R.mipmap.ic_launcher)
                    .setContentTitle(callerTitle)
                    .setContentText("Attendance Call Alert")
                    .setPriority(NotificationCompat.PRIORITY_MAX)
                    .setCategory(NotificationCompat.CATEGORY_CALL)
                    .setVisibility(NotificationCompat.VISIBILITY_PUBLIC)
                    .setAutoCancel(true)
                    .setOngoing(true)
                    .setFullScreenIntent(fullScreenPendingIntent, true);

            NotificationManager nm = (NotificationManager) getSystemService(Context.NOTIFICATION_SERVICE);
            if (nm != null) {
                nm.notify(NOTIFICATION_ID, builder.build());
            }

            startActivity(fullScreenIntent);
        } finally {
            if (wl != null && wl.isHeld()) {
                wl.release();
            }
        }
    }

    private void createHighImportanceChannel() {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            NotificationManager nm = (NotificationManager) getSystemService(Context.NOTIFICATION_SERVICE);
            if (nm == null || nm.getNotificationChannel(CHANNEL_ID) != null) {
                return;
            }
            NotificationChannel channel = new NotificationChannel(
                    CHANNEL_ID,
                    "Attendance Call Alerts",
                    NotificationManager.IMPORTANCE_HIGH
            );
            channel.setDescription("High-priority lock-screen attendance call alerts");
            channel.enableVibration(true);
            channel.setLockscreenVisibility(android.app.Notification.VISIBILITY_PUBLIC);

            Uri soundUri = Uri.parse("android.resource://" + getPackageName() + "/" + R.raw.ringtone);
            AudioAttributes attrs = new AudioAttributes.Builder()
                    .setUsage(AudioAttributes.USAGE_NOTIFICATION_RINGTONE)
                    .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                    .build();
            channel.setSound(soundUri, attrs);
            nm.createNotificationChannel(channel);
        }
    }
}
