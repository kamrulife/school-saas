# PPLSC Student — Android app

Student / parent app: teal–amber UI, school logo splash, QR login, offline screen.

**Full Android Studio build guide (both apps):** [`ANDROID_STUDIO_BUILD.md`](./ANDROID_STUDIO_BUILD.md)

## Quick build

```bash
cd c:\xampp\htdocs
# Set server.url in capacitor.student.config.json first (…/student-app)
npm run android:student
```

In Android Studio: **Build → Build Bundle(s) / APK(s) → Build APK(s)**  
APK: `android-student\app\build\outputs\apk\debug\app-debug.apk`

Project folder: `android-student/`  
Package: `com.surokkhait.nexus.student`

## QR login

1. Web portal → `/student-login`
2. **অ্যাপ QR লগইন** (sidebar / profile)
3. Scan in the student app

## Browser test (no APK)

`https://your-domain/student-app`
