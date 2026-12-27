package com.xeneex.school;

import android.graphics.Color;
import android.os.Bundle;
import android.view.Gravity;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;

public class CallAlertSetupActivity extends AppCompatActivity {

    private TextView statusView;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);

        ScrollView scroll = new ScrollView(this);
        scroll.setBackgroundColor(Color.parseColor("#0c4a5e"));

        LinearLayout root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setPadding(48, 64, 48, 64);

        TextView header = new TextView(this);
        header.setText("Attendance Call Alert Setup");
        header.setTextColor(Color.WHITE);
        header.setTextSize(22f);
        header.setPadding(0, 0, 0, 24);

        statusView = new TextView(this);
        statusView.setTextColor(Color.parseColor("#bae6fd"));
        statusView.setTextSize(15f);
        statusView.setPadding(0, 0, 0, 32);

        Button fsiBtn = new Button(this);
        fsiBtn.setText("Allow Full-Screen Call Alerts");
        fsiBtn.setOnClickListener(v -> CallAlertPermissionHelper.openFullScreenIntentSettings(this));

        Button batteryBtn = new Button(this);
        batteryBtn.setText("Disable Battery Optimization");
        batteryBtn.setOnClickListener(v -> CallAlertPermissionHelper.openBatteryOptimizationSettings(this));

        TextView oemGuide = new TextView(this);
        oemGuide.setText(CallAlertPermissionHelper.getOemAutostartGuidance());
        oemGuide.setTextColor(Color.WHITE);
        oemGuide.setTextSize(14f);
        oemGuide.setPadding(0, 36, 0, 36);

        Button closeBtn = new Button(this);
        closeBtn.setText("Done");
        closeBtn.setGravity(Gravity.CENTER);
        closeBtn.setOnClickListener(v -> finish());

        root.addView(header);
        root.addView(statusView);
        root.addView(fsiBtn);
        root.addView(batteryBtn);
        root.addView(oemGuide);
        root.addView(closeBtn);
        scroll.addView(root);
        setContentView(scroll);
    }

    @Override
    protected void onResume() {
        super.onResume();
        boolean fsi = CallAlertPermissionHelper.canUseFullScreenIntent(this);
        boolean battery = CallAlertPermissionHelper.isIgnoringBatteryOptimizations(this);
        statusView.setText(
                "Full-Screen Intent: " + (fsi ? "Allowed" : "Needs Permission") + "\n"
                        + "Battery Optimization: " + (battery ? "Unrestricted" : "Optimized (Restricted)")
        );
    }
}
