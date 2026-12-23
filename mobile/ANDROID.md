# Nexus Staff — Android app

Staff / admin Android app. QR login, offline queue, same admin panel + permissions.

**Full Android Studio build guide (both apps):** [`ANDROID_STUDIO_BUILD.md`](./ANDROID_STUDIO_BUILD.md)

## Quick build

```bash
cd c:\xampp\htdocs
# Set server.url in capacitor.staff.config.json first
npm run android:staff
```

In Android Studio: **Build → Build Bundle(s) / APK(s) → Build APK(s)**  
APK: `android\app\build\outputs\apk\debug\app-debug.apk`

## How it works

| Layer | Behaviour |
|--------|-----------|
| Shell | Capacitor Android WebView |
| UI | Same Nexus admin panel (Inertia + Vue) |
| Auth | Profile → Staff app QR, or password on `/app` |
| Offline | Service worker cache + mutation queue |

## Server URL

Edit `capacitor.staff.config.json` → `server.url`:

| Device | Example |
|--------|---------|
| Emulator → XAMPP | `http://10.0.2.2` |
| Phone (same Wi‑Fi) | `http://192.168.x.x` |
| Live domain | `https://your-school-domain.com` |

Match `.env` `APP_URL`, then sync again.

## QR login

1. Web admin → **Profile → Show QR code** (~15 min, one-time)
2. App → Scan

## Browser test (no APK)

`https://your-school-domain.com/app`
