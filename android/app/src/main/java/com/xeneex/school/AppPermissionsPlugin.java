package com.xeneex.school;

import android.Manifest;
import android.content.Context;
import android.os.Build;

import androidx.core.app.ActivityCompat;

import com.getcapacitor.JSObject;
import com.getcapacitor.Plugin;
import com.getcapacitor.PluginCall;
import com.getcapacitor.PluginMethod;
import com.getcapacitor.annotation.CapacitorPlugin;

@CapacitorPlugin(name = "AppPermissions")
public class AppPermissionsPlugin extends Plugin {

    private static final int REQ_NOTIFICATIONS = 4101;
    private static final int REQ_CAMERA = 4102;

    @PluginMethod
    public void getStatus(PluginCall call) {
        Context ctx = getContext();
        JSObject ret = new JSObject();
        ret.put("notifications", CallAlertPermissionHelper.hasNotificationPermission(ctx));
        ret.put("fullScreenIntent", CallAlertPermissionHelper.canUseFullScreenIntent(ctx));
        ret.put("overlay", CallAlertPermissionHelper.canDrawOverlays(ctx));
        ret.put("batteryUnrestricted", CallAlertPermissionHelper.isIgnoringBatteryOptimizations(ctx));
        ret.put("camera", CallAlertPermissionHelper.hasCameraPermission(ctx));
        call.resolve(ret);
    }

    @PluginMethod
    public void requestPermission(PluginCall call) {
        String key = call.getString("key", "");
        Context ctx = getContext();

        switch (key) {
            case "notifications":
                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU && getActivity() != null) {
                    ActivityCompat.requestPermissions(
                            getActivity(),
                            new String[]{Manifest.permission.POST_NOTIFICATIONS},
                            REQ_NOTIFICATIONS
                    );
                }
                break;
            case "camera":
                if (getActivity() != null) {
                    ActivityCompat.requestPermissions(
                            getActivity(),
                            new String[]{Manifest.permission.CAMERA},
                            REQ_CAMERA
                    );
                }
                break;
            case "fullScreenIntent":
                CallAlertPermissionHelper.openFullScreenIntentSettings(ctx);
                break;
            case "overlay":
                CallAlertPermissionHelper.openOverlaySettings(ctx);
                break;
            case "batteryUnrestricted":
                CallAlertPermissionHelper.openBatteryOptimizationSettings(ctx);
                break;
            default:
                call.reject("Unknown permission key: " + key);
                return;
        }

        call.resolve();
    }
}
