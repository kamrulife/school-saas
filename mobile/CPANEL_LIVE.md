# cPanel-এ লাইভ ডিপ্লয় (Nexus School)

এই গাইডে পুরো স্ক্রিপ্ট (Laravel ওয়েবসাইট) cPanel-এ লাইভ করার ধাপ আছে। লাইভ হলে Staff/Student Android অ্যাপ সেই ডোমেইনে পয়েন্ট করবে।

**প্রয়োজন:** PHP **8.2+**, MySQL/MariaDB, Composer (Terminal/SSH), SSL (HTTPS)

---

## ১. লোকালে প্রস্তুতি (আপলোডের আগে)

PC-তে প্রজেক্ট রুট (`c:\xampp\htdocs`) থেকে:

```bash
npm install
npm run build
composer install --no-dev --optimize-autoloader
```

> `public/build` ফোল্ডার অবশ্যই তৈরি থাকতে হবে — Vite assets লাইভে এখান থেকে লোড হয়।  
> cPanel-এ সাধারণত Node নেই, তাই **বিল্ড লোকালেই** করুন।

### যা আপলোড করবেন না

| বাদ দিন | কারণ |
|---------|------|
| `node_modules/` | খুব বড়; লাইভে দরকার নেই |
| `.env` (লোকাল) | সিক্রেট — সার্ভারে নতুন বানাবেন |
| `android/`, `android-student/` | শুধু APK বিল্ডের জন্য |
| `.git/` | ঐচ্ছিক |
| `storage/logs/*` (পুরোনো লগ) | পরিষ্কার রাখুন |
| `tests/` | ঐচ্ছিক |

### যা আপলোড করবেন

`app`, `bootstrap`, `config`, `database`, `public` (ভিতরে `build` সহ), `resources`, `routes`, `storage`, `vendor`, `artisan`, `composer.json`, `composer.lock`, ইত্যাদি।

সহজ উপায়: ZIP বানিয়ে আপলোড → Extract।

---

## ২. cPanel-এ ফোল্ডার স্ট্রাকচার

সবচেয়ে নিরাপদ প্যাটার্ন — Laravel প্রজেক্ট `public_html`-এর **বাইরে**, শুধু `public` কন্টেন্ট ডকুমেন্ট রুটে।

### অপশন A — সাবডোমেইন / আলাদা অ্যাকাউন্ট (সুপারিশ)

উদাহরণ পাথ:

```text
/home/USERNAME/nexus/          ← পুরো Laravel প্রজেক্ট
/home/USERNAME/public_html/    ← শুধু public/ এর ফাইল (অথবা সিমলিংক)
```

**Document Root** = Laravel-এর `public` ফোল্ডার।

cPanel → **Domains** → ডোমেইন → **Document Root** পরিবর্তন করে:
`/home/USERNAME/nexus/public`

অথবা `public_html`-এ `public` ফোল্ডারের সব কপি করে, `index.php` ভিতরের পাথ ঠিক করুন (নিচে দেখুন)।

### অপশন B — সব `public_html`-এ (সহজ)

```text
/home/USERNAME/public_html/
  app/
  bootstrap/
  config/
  database/
  public/          ← এখানে ওয়েব রুট পয়েন্ট করতে হবে
  resources/
  routes/
  storage/
  vendor/
  artisan
  .env
  ...
```

Document Root সেট করুন: `public_html/public`  
যদি হোস্ট Document Root বদলাতে না দেয়, নিচের `.htaccess` ট্রিক ব্যবহার করুন।

### অপশন B ফিক্স — Root `public_html`-এ `.htaccess`

যদি Document Root শুধু `public_html` হয়, `public_html/.htaccess` এ দিন:

```apache
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteRule ^(.*)$ public/$1 [L]
</IfModule>
```

এবং নিশ্চিত করুন `public/index.php` ঠিকমতো কাজ করছে।

---

## ৩. MySQL ডাটাবেস তৈরি

cPanel → **MySQL® Databases**:

1. নতুন Database তৈরি → নাম নোট করুন (যেমন `user_nexus`)
2. নতুন User + শক্ত পাসওয়ার্ড
3. User-কে Database-এ **ALL PRIVILEGES** দিন
4. Host সাধারণত `localhost`

পুরোনো লোকাল ডাটা নিতে চাইলে:
- লোকাল phpMyAdmin → Export (SQL)
- cPanel phpMyAdmin → Import

---

## ৪. `.env` লাইভ কনফিগ

সার্ভারে `.env.example` কপি করে `.env` বানান (File Manager বা Terminal)।

গুরুত্বপূর্ণ মান:

```env
APP_NAME="Phakal Police Lines School"
APP_ENV=production
APP_KEY=                    # নিচে artisan দিয়ে জেনারেট
APP_DEBUG=false
APP_URL=https://your-domain.com

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=user_nexus
DB_USERNAME=user_nexus
DB_PASSWORD=your_db_password

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
QUEUE_CONNECTION=database
CACHE_STORE=database
FILESYSTEM_DISK=public

MAIL_MAILER=smtp
MAIL_HOST=mail.your-domain.com
MAIL_PORT=465
MAIL_USERNAME=noreply@your-domain.com
MAIL_PASSWORD=your_mail_password
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS="noreply@your-domain.com"
MAIL_FROM_NAME="${APP_NAME}"
```

> `APP_URL` অবশ্যই `https://` দিয়ে পুরো ডোমেইন — QR লগইন ও অ্যাপ লিংকের জন্য জরুরি।

---

## ৫. Terminal / SSH কমান্ড

cPanel → **Terminal** (বা SSH):

```bash
cd ~/nexus
# অথবা: cd ~/public_html

# Composer (যদি vendor আপলোড না করে থাকেন)
composer install --no-dev --optimize-autoloader

# APP_KEY
php artisan key:generate

# ডাটাবেস টেবিল
php artisan migrate --force

# পাবলিক স্টোরেজ লিংক (ছবি/আপলোড)
php artisan storage:link

# ক্যাশ অপটিমাইজ
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### পারমিশন

```bash
chmod -R 775 storage bootstrap/cache
```

File Manager থেকেও `storage` ও `bootstrap/cache` writable (775) রাখুন।

---

## ৬. PHP ভার্সন ও এক্সটেনশন

cPanel → **Select PHP Version** → **8.2** বা **8.3**

চালু রাখুন (যতগুলো আছে):
`pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`, `zip`, `curl`

---

## ৭. SSL (HTTPS)

cPanel → **SSL/TLS Status** → ডোমেইনে **Run AutoSSL** / Let's Encrypt।

ব্রাউজারে `https://your-domain.com` খুলে দেখুন — লাল প্যাডলক থাকলে ঠিক আছে।

Force HTTPS (ঐচ্ছিক) — `public/.htaccess`-এর `RewriteEngine On`-এর নিচে:

```apache
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

---

## ৮. লাইভ চেকলিস্ট

ব্রাউজারে টেস্ট করুন:

| URL | কী দেখবেন |
|-----|-----------|
| `https://your-domain.com` | স্কুল সাইট / হোম |
| `https://your-domain.com/login` | অ্যাডমিন লগইন |
| `https://your-domain.com/student-login` | স্টুডেন্ট পোর্টাল |
| `https://your-domain.com/app` | Staff অ্যাপ লগইন |
| `https://your-domain.com/student-app` | Student অ্যাপ লগইন |

সমস্যা হলে: `storage/logs/laravel.log` দেখুন।  
কনফিগ বদলালে:

```bash
php artisan config:clear
php artisan cache:clear
php artisan config:cache
```

---

## ৯. Android অ্যাপ লাইভ URL-এ পয়েন্ট

ওয়েব লাইভ হওয়ার পর লোকাল PC-তে:

### Staff — `capacitor.staff.config.json`

```json
"server": {
  "url": "https://your-domain.com",
  "cleartext": false,
  "allowNavigation": ["*"]
}
```

### Student — `capacitor.student.config.json`

```json
"server": {
  "url": "https://your-domain.com/student-app",
  "cleartext": false,
  "allowNavigation": ["*"]
}
```

`.env` (লোকাল বিল্ডের জন্যও):

```env
APP_URL=https://your-domain.com
```

তারপর APK আবার বানান:

```bash
npm run android:staff
# Android Studio → Build APK

npm run android:student
# Android Studio → Build APK
```

বিস্তারিত: [`ANDROID_STUDIO_BUILD.md`](./ANDROID_STUDIO_BUILD.md)

---

## ১০. আপডেট ডিপ্লয় (পরবর্তী বার)

কোড বদলালে:

1. লোকালে `npm run build`
2. পরিবর্তিত ফাইল আপলোড (`app`, `resources`, `routes`, `public/build`, `database/migrations` ইত্যাদি)
3. সার্ভার Terminal:

```bash
cd ~/nexus
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan storage:link
```

`vendor` বদলালে: `composer install --no-dev --optimize-autoloader`

---

## ১১. সাধারণ সমস্যা

| সমস্যা | সমাধান |
|--------|--------|
| 500 Internal Server Error | `.env` `APP_KEY`, `storage` পারমিশন, `laravel.log` দেখুন |
| সাদা পেজ / CSS নেই | লোকালে `npm run build` করে `public/build` আপলোড করুন |
| Database connection failed | DB নাম/ইউজার/পাসওয়ার্ড; Host = `localhost` |
| ছবি আপলোড হয় না | `php artisan storage:link` + `storage` 775 |
| QR লিংক ভুল ডোমেইন | লাইভ `.env` এ `APP_URL=https://…` + `config:cache` |
| অ্যাপে সাইট খোলে না | Capacitor `server.url` = লাইভ HTTPS; নতুন APK বিল্ড |
| PHP version too old | cPanel → PHP 8.2+ |

---

## ১২. সংক্ষিপ্ত ধাপ (এক নজরে)

1. লোকালে `npm run build` + `composer install --no-dev`
2. ZIP আপলোড → Extract
3. Document Root → `…/public`
4. MySQL তৈরি → `.env` পূরণ
5. `php artisan key:generate && migrate --force && storage:link && config:cache`
6. SSL চালু → সাইট টেস্ট
7. Capacitor `server.url` লাইভ ডোমেইন → নতুন APK বিল্ড

---

## সম্পর্কিত ডকুমেন্ট

- Android Studio বিল্ড: [`ANDROID_STUDIO_BUILD.md`](./ANDROID_STUDIO_BUILD.md)
- Staff অ্যাপ: [`ANDROID.md`](./ANDROID.md)
- Student অ্যাপ: [`STUDENT_ANDROID.md`](./STUDENT_ANDROID.md)
