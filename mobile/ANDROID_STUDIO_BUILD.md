# Android Studio দিয়ে Staff ও Student অ্যাপ বিল্ড

এই গাইডে **দুইটা অ্যাপ** Android Studio দিয়ে APK বানানোর ধাপ আছে।

| অ্যাপ | নাম | প্যাকেজ | ফোল্ডার | লগইন URL |
|--------|------|----------|----------|-----------|
| Staff | PPLSC Staff | `com.surokkhait.nexus.staff` | `android/` | `/app` |
| Student | PPLSC Student | `com.surokkhait.nexus.student` | `android-student/` | `/student-app` |

প্রজেক্ট রুট: `c:\xampp\htdocs`

---

## ১. একবার সেটআপ (প্রয়োজনীয় সফটওয়্যার)

1. **Node.js 20+** — [nodejs.org](https://nodejs.org)
2. **JDK** — Android Studio-র JBR (Java 17–25) চলবে। প্রজেক্টে **Gradle 9.1** আছে, তাই Java 25 JBR-এও বিল্ড হয়।
3. **Android Studio** — [developer.android.com/studio](https://developer.android.com/studio)
4. Android Studio খুলে:
   - **More Actions → SDK Manager**
   - **SDK Platforms:** Android 14 (API 34) টিক দিন
   - **SDK Tools:** Android SDK Build-Tools, Platform-Tools, Android Emulator টিক দিন
   - **Apply → OK**
5. প্রজেক্টে ডিপেন্ডেন্সি:

```bash
cd c:\xampp\htdocs
npm install
```

6. Laravel চালু থাকুক (XAMPP Apache + MySQL), এবং:

```bash
php artisan migrate
npm run build
```

---

## ২. সার্ভার URL সেট করুন (গুরুত্বপূর্ণ)

অ্যাপ WebView দিয়ে আপনার ওয়েবসাইট খোলে। তাই `server.url` সঠিক হতে হবে।

### কোন ডিভাইসে কোন URL

| কোথায় টেস্ট | `server.url` উদাহরণ |
|---------------|---------------------|
| Android Emulator → এই PC-র XAMPP | `http://10.0.2.2` (staff) / `http://10.0.2.2/student-app` (student) |
| আসল ফোন (একই Wi‑Fi) | `http://192.168.x.x` — PC-র LAN IP (`ipconfig` দিয়ে দেখুন) |
| লাইভ ডোমেইন / cPanel | `https://your-school-domain.com` — পুরো ডিপ্লয়: [`CPANEL_LIVE.md`](./CPANEL_LIVE.md) |

### ফাইল এডিট

**Staff** — `capacitor.staff.config.json`:

```json
"server": {
  "url": "https://your-school-domain.com",
  "cleartext": true,
  "allowNavigation": ["*"]
}
```

**Student** — `capacitor.student.config.json`:

```json
"server": {
  "url": "https://your-school-domain.com/student-app",
  "cleartext": true,
  "allowNavigation": ["*"]
}
```

`.env`-এও একই ডোমেইন দিন (QR কোডের জন্য):

```env
APP_URL=https://your-school-domain.com
```

> লোকাল HTTP টেস্টে `cleartext: true` রাখুন। লাইভে HTTPS ব্যবহার করুন।

---

## ৩. Staff অ্যাপ বিল্ড (Android Studio)

### ধাপ A — প্রজেক্ট সিঙ্ক + Studio খোলা

PowerShell / Terminal এ প্রজেক্ট রুট থেকে:

```bash
cd c:\xampp\htdocs
npm run android:staff
```

এটা করবে:
1. Staff Capacitor কনফিগ অ্যাক্টিভ করবে
2. `npm run build`
3. `npx cap sync android` → ফোল্ডার `android/`
4. Android Studio খুলবে (`android` প্রজেক্ট)

ম্যানুয়ালি করতে চাইলে:

```bash
copy capacitor.staff.config.json capacitor.config.json
npm run build
npx cap sync android
npx cap open android
```

অথবা Android Studio থেকে: **File → Open** → `c:\xampp\htdocs\android` সিলেক্ট করুন।

### ধাপ B — Gradle সিঙ্ক

- প্রথমবার খুললে নিচে **Gradle Sync** চলবে — শেষ হওয়া পর্যন্ত অপেক্ষা করুন
- এরর হলে: **File → Sync Project with Gradle Files**
- `Unsupported class file major version 69` দেখলে: `gradle/wrapper/gradle-wrapper.properties`-এ `gradle-9.1.0` আছে কিনা চেক করুন, তারপর **File → Invalidate Caches → Invalidate and Restart**

### ধাপ C — ডিভাইস বেছে নিন

- উপরের টুলবারে ডিভাইস ড্রপডাউন
- Emulator অথবা USB দিয়ে কানেক্টেড ফোন
- ফোনে **USB debugging** চালু থাকতে হবে

### ধাপ D — রান / APK

**টেস্ট ইনস্টল (Run):**
- সবুজ **Run ▶** বা `Shift+F10`
- অ্যাপ ইনস্টল হয়ে চালু হবে → নাম **PPLSC Staff**

**APK ফাইল বানাতে:**
1. মেনু: **Build → Build Bundle(s) / APK(s) → Build APK(s)**
2. শেষ হলে নোটিফিকেশনে **locate** ক্লিক
3. ফাইল পাথ সাধারণত:
   `android\app\build\outputs\apk\debug\app-debug.apk`
4. এই APK ফোনে কপি করে ইনস্টল করুন

**Play Store / রিলিজ APK (ঐচ্ছিক):**
1. **Build → Generate Signed App Bundle or APK…**
2. **APK** সিলেক্ট → Next
3. Keystore তৈরি/সিলেক্ট (প্রথমবার Create new…)
4. **release** বিল্ড ভ্যারিয়েন্ট → Finish
5. আউটপুট: `android\app\build\outputs\apk\release\`

---

## ৪. Student অ্যাপ বিল্ড (Android Studio)

Staff-এর মতোই, শুধু আলাদা কনফিগ ও ফোল্ডার।

### ধাপ A — সিঙ্ক + Studio

```bash
cd c:\xampp\htdocs
npm run android:student
```

এটা `android-student/` প্রজেক্ট সিঙ্ক করে Android Studio খোলে।

ম্যানুয়ালি:

```bash
copy capacitor.student.config.json capacitor.config.json
npm run build
npx cap sync android
npx cap open android
```

Studio ম্যানুয়ালি খুলতে: **File → Open** → `c:\xampp\htdocs\android-student`

> Staff ও Student একসাথে Studio-তে দুই উইন্ডোতে খুলতে পারেন — একটা `android`, আরেকটা `android-student`।

### ধাপ B–D

Staff-এর মতোই Gradle Sync → Device → Run / Build APK।

| আইটেম | মান |
|--------|------|
| অ্যাপ নাম | PPLSC Student |
| Debug APK | `android-student\app\build\outputs\apk\debug\app-debug.apk` |
| Release APK | `android-student\app\build\outputs\apk\release\` |

---

## ৫. দুই অ্যাপ একসাথে মনে রাখার নিয়ম

| কাজ | কমান্ড / ফোল্ডার |
|------|-------------------|
| Staff বিল্ড | `npm run android:staff` → ফোল্ডার `android` |
| Student বিল্ড | `npm run android:student` → ফোল্ডার `android-student` |
| কনফিগ ব্যাক | `capacitor.staff.config.json` / `capacitor.student.config.json` |
| অ্যাক্টিভ কনফিগ | `capacitor.config.json` (স্ক্রিপ্ট অটো কপি করে) |

এক অ্যাপ বিল্ড শেষে অন্যটা বিল্ড করতে আবার সংশ্লিষ্ট `npm run android:…` চালান — যাতে ভুল `capacitor.config.json` না থাকে।

---

## ৬. বিল্ডের পর অ্যাপে লগইন

### Staff
1. ওয়েবে অ্যাডমিন লগইন
2. **Profile → Show QR code**
3. অ্যাপে স্ক্যান (অথবা `/app`-এ পাসওয়ার্ড)

### Student
1. ওয়েবে পোর্টাল লগইন (`/student-login`)
2. **অ্যাপ QR লগইন** (সাইডবার / প্রোফাইল)
3. Student অ্যাপে স্ক্যান

---

## ৭. সাধারণ সমস্যা ও সমাধান

| সমস্যা | করণীয় |
|--------|--------|
| সাদা স্ক্রিন / সাইট লোড হয় না | `server.url` ও `.env` `APP_URL` চেক করুন; PC ও ফোন একই Wi‑Fi; XAMPP Apache চালু |
| Emulator-এ লোকাল সাইট খোলে না | Staff: `http://10.0.2.2` — Student: `http://10.0.2.2/student-app` |
| ফোনে লোকাল IP কাজ করে না | Windows Firewall-এ Apache (পোর্ট 80) Allow করুন; `http://PC-IP` ব্রাউজারে টেস্ট করুন |
| `cleartext` / HTTP ব্লক | কনফিগে `"cleartext": true` আছে কিনা দেখুন; লাইভে HTTPS ব্যবহার করুন |
| `Unsupported class file major version 69` | Wrapper = Gradle **9.1+** (`gradle-wrapper.properties`); Sync আবার চালান। না হলে Settings → Gradle → Download JDK **21** |
| ক্যামেরা / QR স্ক্যান না হওয়া | অ্যাপে Camera permission Allow করুন |
| ওয়েব UI পুরোনো দেখায় | আবার `npm run build` + `npx cap sync android` (সঠিক কনফিগ কপি করে) |
| ভুল অ্যাপ খুলে গেছে | Staff = `android` ফোল্ডার; Student = `android-student` |

URL বদলালে সবসময়:

```bash
# Staff উদাহরণ
copy capacitor.staff.config.json capacitor.config.json
npm run build
npx cap sync android
```

তারপর Android Studio-তে আবার **Run** বা **Build APK**।

---

## ৮. দ্রুত চেকলিস্ট (কপি করে ব্যবহার করুন)

### Staff APK
- [ ] `capacitor.staff.config.json` → সঠিক `server.url`
- [ ] `.env` → `APP_URL` মিলিয়ে নিন
- [ ] `npm run android:staff`
- [ ] Android Studio → Gradle Sync OK
- [ ] **Build → Build APK(s)**
- [ ] `android\app\build\outputs\apk\debug\app-debug.apk` ইনস্টল

### Student APK
- [ ] `capacitor.student.config.json` → সঠিক `server.url` (`…/student-app`)
- [ ] `.env` → `APP_URL` মিলিয়ে নিন
- [ ] `npm run android:student`
- [ ] Android Studio → Gradle Sync OK
- [ ] **Build → Build APK(s)**
- [ ] `android-student\app\build\outputs\apk\debug\app-debug.apk` ইনস্টল

---

## ৯. APK ছাড়া দ্রুত টেস্ট (ব্রাউজার)

| অ্যাপ | ফোন ব্রাউজার |
|--------|----------------|
| Staff | `https://your-domain/app` |
| Student | `https://your-domain/student-app` |

Add to Home Screen দিয়ে PWA হিসেবেও ব্যবহার করা যায়।

---

## সম্পর্কিত ফাইল

- Staff বিস্তারিত: `mobile/ANDROID.md`
- Student বিস্তারিত: `mobile/STUDENT_ANDROID.md`
- Staff কনফিগ: `capacitor.staff.config.json`
- Student কনফিগ: `capacitor.student.config.json`
