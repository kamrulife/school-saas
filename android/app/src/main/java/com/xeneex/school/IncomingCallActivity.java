package com.xeneex.school;

import android.app.KeyguardManager;
import android.app.NotificationManager;
import android.content.Context;
import android.content.Intent;
import android.graphics.Color;
import android.media.MediaPlayer;
import android.os.Build;
import android.os.Bundle;
import android.os.VibrationEffect;
import android.os.Vibrator;
import android.view.Gravity;
import android.view.WindowManager;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;

import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;

public class IncomingCallActivity extends AppCompatActivity {

    private MediaPlayer mediaPlayer;
    private Vibrator vibrator;
    private String studentId = "";
    private String schoolId = "";
    private String timestamp = "";

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O_MR1) {
            setShowWhenLocked(true);
            setTurnScreenOn(true);
            KeyguardManager km = (KeyguardManager) getSystemService(Context.KEYGUARD_SERVICE);
            if (km != null) {
                km.requestDismissKeyguard(this, null);
            }
        } else {
            getWindow().addFlags(
                    WindowManager.LayoutParams.FLAG_SHOW_WHEN_LOCKED
                            | WindowManager.LayoutParams.FLAG_TURN_SCREEN_ON
                            | WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON
                            | WindowManager.LayoutParams.FLAG_DISMISS_KEYGUARD
            );
        }

        studentId = getIntent().getStringExtra("student_id");
        schoolId = getIntent().getStringExtra("school_id");
        timestamp = getIntent().getStringExtra("timestamp");
        String callerTitle = getIntent().getStringExtra("caller_title");
        if (callerTitle == null || callerTitle.isEmpty()) {
            callerTitle = "Xeneex School";
        }

        buildUi(callerTitle);
        startRingtoneAndVibration();
    }

    private void buildUi(String callerTitle) {
        LinearLayout root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setGravity(Gravity.CENTER);
        root.setBackgroundColor(Color.parseColor("#0c4a5e"));
        root.setPadding(64, 96, 64, 96);

        TextView titleView = new TextView(this);
        titleView.setText(callerTitle);
        titleView.setTextColor(Color.WHITE);
        titleView.setTextSize(26f);
        titleView.setGravity(Gravity.CENTER);

        TextView subView = new TextView(this);
        subView.setText("Attendance Call Alert");
        subView.setTextColor(Color.parseColor("#bae6fd"));
        subView.setTextSize(16f);
        subView.setGravity(Gravity.CENTER);
        subView.setPadding(0, 16, 0, 96);

        LinearLayout actions = new LinearLayout(this);
        actions.setOrientation(LinearLayout.HORIZONTAL);
        actions.setGravity(Gravity.CENTER);

        Button declineBtn = new Button(this);
        declineBtn.setText("Decline");
        declineBtn.setBackgroundColor(Color.parseColor("#dc2626"));
        declineBtn.setTextColor(Color.WHITE);
        declineBtn.setOnClickListener(v -> onDecline());

        Button acceptBtn = new Button(this);
        acceptBtn.setText("Accept");
        acceptBtn.setBackgroundColor(Color.parseColor("#16a34a"));
        acceptBtn.setTextColor(Color.WHITE);
        acceptBtn.setOnClickListener(v -> onAccept());

        LinearLayout.LayoutParams btnParams = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.WRAP_CONTENT,
                LinearLayout.LayoutParams.WRAP_CONTENT
        );
        btnParams.setMargins(24, 0, 24, 0);
        actions.addView(declineBtn, btnParams);
        actions.addView(acceptBtn, btnParams);

        root.addView(titleView);
        root.addView(subView);
        root.addView(actions);
        setContentView(root);
    }

    private void startRingtoneAndVibration() {
        try {
            mediaPlayer = MediaPlayer.create(this, R.raw.ringtone);
            if (mediaPlayer != null) {
                mediaPlayer.setLooping(true);
                mediaPlayer.start();
            }
        } catch (Exception ignored) {
        }

        vibrator = (Vibrator) getSystemService(Context.VIBRATOR_SERVICE);
        if (vibrator != null && vibrator.hasVibrator()) {
            long[] pattern = {0, 800, 600};
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
                vibrator.vibrate(VibrationEffect.createWaveform(pattern, 0));
            } else {
                vibrator.vibrate(pattern, 0);
            }
        }
    }

    private void stopAlert() {
        if (mediaPlayer != null) {
            try {
                if (mediaPlayer.isPlaying()) {
                    mediaPlayer.stop();
                }
                mediaPlayer.release();
            } catch (Exception ignored) {
            }
            mediaPlayer = null;
        }
        if (vibrator != null) {
            vibrator.cancel();
        }
        NotificationManager nm = (NotificationManager) getSystemService(Context.NOTIFICATION_SERVICE);
        if (nm != null) {
            nm.cancel(9001);
        }
    }

    private void onAccept() {
        stopAlert();
        logActionAsync("accept");
        Intent intent = new Intent(this, MainActivity.class);
        intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
        intent.putExtra("attendance_call_url", "https://school.xeneex.com/portal/attendance");
        startActivity(intent);
        finish();
    }

    private void onDecline() {
        stopAlert();
        logActionAsync("decline");
        finish();
    }

    private void logActionAsync(String action) {
        new Thread(() -> {
            try {
                URL url = new URL("https://school.xeneex.com/portal/fcm/call-action");
                HttpURLConnection conn = (HttpURLConnection) url.openConnection();
                conn.setRequestMethod("POST");
                conn.setRequestProperty("Content-Type", "application/json");
                conn.setDoOutput(true);
                String body = "{\"action\":\"" + action + "\",\"student_id\":\"" + studentId + "\",\"school_id\":\"" + schoolId + "\",\"timestamp\":\"" + timestamp + "\"}";
                try (OutputStream os = conn.getOutputStream()) {
                    os.write(body.getBytes(StandardCharsets.UTF_8));
                }
                conn.getResponseCode();
                conn.disconnect();
            } catch (Exception ignored) {
            }
        }).start();
    }

    @Override
    protected void onDestroy() {
        stopAlert();
        super.onDestroy();
    }
}
