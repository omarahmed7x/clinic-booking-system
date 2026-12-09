# نظام إدارة حجوزات العيادة | Clinic Booking

نظام حجز وإدارة مواعيد كامل لعيادة فيها أكتر من دكتور ومستقبلين — عربي بالكامل (RTL)، مبني بـLaravel، وبيشتغل على استضافة PHP عادية.

**مش نظام مستشفى، ومش SaaS.** نظام لعيادة واحدة، والدفع **كاش عند الزيارة** — مفيش أي بوابة دفع ولا تتبّع مدفوع/متبقي.

![الصفحة الرئيسية](docs/screenshots/home.png)

---

## 1) التقنيات

| الطبقة | التقنية |
|---|---|
| الإطار | Laravel 13 · PHP **8.3+** |
| قاعدة البيانات | MySQL 8 / MariaDB 10.6+ (أو SQLite للتجربة) |
| الواجهة | Blade + Tailwind 4، عربي RTL، فاتح/داكن، بدون أي مكتبة JS ثقيلة |
| الأصول | Vite (بيتبني مرة واحدة، السيرفر مش محتاج Node) |
| الحماية | CSP بـnonce لكل طلب، 2FA للموظفين، rate-limit على كل الفورمات، سجل نشاط، صلاحيات في `app/Policies` |
| الاعتماديات الخارجية | **مفيش** — لا CDN، لا خطوط جوجل، لا أناليتكس. الخطوط والصور كلها محلية |
| الإشعارات | إيميل (SMTP اختياري) · تليجرام (اختياري) · واتساب بروابط `wa.me` جاهزة (مش إرسال آلي) |

---

## 2) مين بيعمل إيه

| الدور | بيعمل إيه |
|---|---|
| **زائر (بدون حساب)** | يحجز في 4 خطوات: خدمة ← تخصص ← دكتور ← ميعاد، وياخد كود حجز يتابع بيه حالته. صفحة أطباء عامة، إعادة كشف للي عنده كشف قديم، وسياسة خصوصية. |
| **مريض مسجّل** | مواعيده، إلغاء/تغيير الميعاد ضمن قواعد العيادة، سجله، إشعاراته، وروشتاته المنشورة. |
| **استقبال** | لوحة الحجوزات (بحث وفلاتر وتصدير CSV)، تقويم شهري، حجز مباشر لمريض، تأكيد/رفض/إلغاء/«لم يحضر»/تغيير ميعاد، كشف حجز مطبوع، أرشيف مع استرجاع، ومكتب الروشتات. |
| **دكتور** | مواعيده هو بس، «تم الكشف» لحالاته، وكتابة الروشتات. **مش بيشوف** موبايل المريض ولا إيميله. |
| **مدير** | التشغيل اليومي: أطباء، تخصصات، خدمات وأسعارها، موظفين، إعدادات، تقارير. |
| **صاحب العيادة** | كل حاجة، بما فيها سجل النشاط، النسخ الاحتياطي، ونسبة العيادة في التقارير. |

الصلاحيات متجمّعة في `app/Policies` والفحص في السيرفر: **404** لو الحجز مش من حق الدور يشوفه، و**403** لو شايفه بس الإجراء ممنوع.

---

## 3) لقطات من النظام

| الحجز من الموقع | كارت الدكتور |
|---|---|
| ![الحجز](docs/screenshots/book.png) | ![الدكتور](docs/screenshots/doctor.png) |

| لوحة الحجوزات | التقويم |
|---|---|
| ![الحجوزات](docs/screenshots/admin-dashboard.png) | ![التقويم](docs/screenshots/calendar.png) |

| حجز من الاستقبال | التقارير |
|---|---|
| ![حجز الاستقبال](docs/screenshots/reception-booking.png) | ![التقارير](docs/screenshots/reports.png) |

| الخدمات والأسعار | الإعدادات |
|---|---|
| ![الخدمات](docs/screenshots/services.png) | ![الإعدادات](docs/screenshots/settings.png) |

---

## 4) المتطلبات

- PHP **8.3 أو 8.4**
- إضافات PHP: `pdo_mysql` · `mbstring` · `openssl` · `fileinfo` · `curl` · `zip` · `gd` (بـjpeg/freetype) · `bcmath` · `tokenizer` · `xml` · `json`
- MySQL 8 أو MariaDB 10.6+ (SQLite للتجربة المحلية)
- Composer 2
- Node 18+ **بس** لو هتبني الواجهة (الأصول مش مرفوعة في المستودع)

---

## 5) التثبيت السريع

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan clinic:owner <username>
npm ci && npm run build
php artisan serve
```

- `php artisan clinic:owner <username>` بيسألك على كلمة سر (12 حرف على الأقل، حروف وأرقام) — مفيش تسجيل عام لصاحب العيادة، والحساب ده هو اللي بيدخل `/admin`.
- `npm ci && npm run build` **إلزامي** بعد أول تنزيل، لأن فولدر `public/build` مش مرفوع في المستودع.
- الدليل التفصيلي (cPanel، VPS، Laragon، الكرون، الصلاحيات، وأعطال شائعة) في **[INSTALL-AR.md](INSTALL-AR.md)**.

### تجربة سريعة بدون MySQL

في `.env`: `APP_ENV=local` · `APP_DEBUG=true` · `DB_CONNECTION=sqlite` (وامسح باقي أسطر `DB_`)، وبعدين:

```bash
touch database/database.sqlite
php artisan migrate --seed --force
```

بيانات تجريبية جاهزة: دكاترة، تخصصات، خدمات، وحجوزات. **مفيش كلمة سر ثابتة** — السيدر بيولّد كلمة سر عشوائية ويطبعها مرة واحدة في الكونسول.

---

## 6) إعدادات مهمة

| المفتاح | يعني إيه |
|---|---|
| `APP_URL` | لازم يكون الدومين الصح وبـ`https` لو عليه شهادة — عليه بتبني روابط الحجز والروشتة |
| `APP_ENV` / `APP_DEBUG` | على سيرفر حقيقي: `production` و`false` |
| `DEMO_MODE` | بيانات تجريبية + بانر + إعادة بناء قاعدة البيانات كل يوم 2 صباحًا. **ممنوع على سيرفر حقيقي** |
| `QUEUE_CONNECTION` | الافتراضي `sync` — مفيش worker مطلوب |
| `MAIL_MAILER` | `log` معناها مفيش إيميل بيتبعت. ظبّط SMTP لو عايز تأكيدات وتذكيرات بالإيميل |
| `SESSION_SECURE_COOKIE` | `true` لو الموقع https |
| `clinic_share_percent` | نسبة العيادة الافتراضية في التقارير |

**الكرون مطلوب**: `php artisan schedule:run` كل دقيقة. من غيره التذكيرات والنسخ الاحتياطي ومسح المرفوعات القديمة وانتهاء صلاحية الروشتات بيقفوا.

---

## 7) حدود النظام (بصراحة)

- **مفيش بوابة دفع** ولا تحصيل ولا فواتير — الدفع كاش برّه النظام، والمبلغ بيظهر كـ«مستحق» في الحجز والكشف المطبوع بس.
- **مفيش تأمين طبي** ولا مطالبات، ولا معمل/أشعة بنتائج تحاليل.
- **مفيش تطبيق موبايل** — الموقع متجاوب على الموبايل.
- **مفيش SMS** ولا إرسال واتساب آلي (روابط جاهزة بس).
- **عيادة واحدة** — مفيش فروع ولا multi-clinic.
- **مفيش مخزون/صيدلية** ولا محاسبة/رواتب.
- الواجهة **عربي بس**.
- متجرّب على SQLite وMySQL 8. **ويندوز/Laragon الحقيقي مش متجرّب** من ناحية البناء.
- النصوص القانونية (الموافقة/الخصوصية) مسودات محتاجة مراجعة محامي، ووحدة الروشتات محتاجة مراجعة قانونية قبل مرضى حقيقيين.

---

## 8) التوثيق

- `INSTALL-AR.md` — دليل التركيب التفصيلي (cPanel / VPS / Laragon).
- `CHANGELOG.md` — آخر إصدارين.
- `docs/deploy-checklist.md` — خطوات النشر.
- `docs/rx-reception-guide.md` — دليل الاستقبال في الروشتات.
- `docs/DEPRECATED.md` — المهمَل.
- `docs/templates/` — مسودات الموافقة وسياسة الخصوصية ودليل السكرتير.

---

## 9) الترخيص

ترخيص استخدام خاص (proprietary) — عيادة واحدة، وممنوع إعادة البيع أو التوزيع أو تقديمه كخدمة من غير إذن كتابي. التفاصيل في [LICENSE](LICENSE).

---

## 10) English summary

A complete, Arabic-first (RTL) clinic appointment system built with Laravel 13, Blade and Tailwind 4. Public booking without an account, patient accounts, a staff panel (appointments, calendar, reception booking, doctors, specialties, services with per-provider pricing, schedules, reports with CSV export, settings, activity log, backups), doctor-scoped access that hides patient contact details, and a full prescription workflow. Runs on ordinary shared PHP hosting (PHP 8.3+, MySQL 8/MariaDB) with a one-minute cron for the scheduler. No payment gateway, no SMS, no multi-clinic support. Proprietary licence, single clinic.
