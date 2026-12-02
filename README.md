# نظام إدارة حجوزات العيادات والأطباء | Clinic Booking (المرحلة 0)

![CI](https://github.com/omarahmed7x/clinic-booking/actions/workflows/ci.yml/badge.svg)

> شارة الـ CI بتشتغل بعد ما ترفع المشروع على `omarahmed7x/clinic-booking` على GitHub.

## English summary

**Clinic Booking ** is an Arabic-first (RTL) appointment system for a clinic with several doctors. Laravel 13, Blade, Tailwind 4, no heavy JS libraries, 100% free tooling. It covers online booking and its management only. It is not a hospital system and not SaaS. Cash payments only, no payment gateways.

**Features**
- Public booking without an account, nearest-slot cards, doctor pages, order tracking by booking code (code only) and treatment tracking (code + phone).
- Staff panel: bookings, calendar, reception booking, doctors/specialties/services/staff, reports, CSV export, settings (incl. doctor vacations), 2FA. Doctors never see patient phone numbers or contact details. (Today screen, waitlist, reminders page, backups page, system status and activity log pages were removed per the owner's instruction relayed by the assistant; online payment methods and paid/remaining tracking were removed too, payment is cash at the visit only; the backup command, scheduler and audit logging stay in the background.)
- Optional prescriptions module with three control layers (env kill switch, clinic mode, per-doctor permission), reception delivery help and request flow. Private images are never cached.
- Demo mode (`DEMO_MODE=true`): banner, fake data reset daily. The app is Arabic only (the English UI was removed on the owner's request); this English summary is repo documentation only.

**Quick start (5 minutes)**
```bash
composer install && cp .env.example .env && php artisan key:generate
php artisan migrate --seed          # demo data
npm ci && npm run build
php artisan serve                   # owner / secretary / doctor, password: password123 (demo data only)
```
Or with Docker: `docker compose up --build`, then open http://localhost:8080 (Docker files are provided but untested in the build environment).

**Architecture**
```mermaid
flowchart LR
  P[Patient browser] -->|Blade + small JS| W[Laravel app]
  S[Staff browser] -->|/admin| W
  W --> SS[SlotService]
  W --> PR[Prescriptions gate]
  W --> DB[(MariaDB / SQLite)]
  W --> M[Free SMTP / Telegram, no patient data]
  C[cron schedule:run] --> W
```

**Roles**
| Role | Can do |
|---|---|
| Owner | Everything in the panel, prescription mode (backups and audit logging run in the background) |
| Admin | Doctors, services, staff, reports, settings |
| Secretary | Bookings, reception booking, reception prescription desk (status only, never content) |
| Doctor | Own appointments, schedule, prescriptions (if permitted) |
| Patient | Own bookings, history, cancel or reschedule |

**Limitations (honest list)**
- Tested on SQLite and MariaDB 11. MySQL 8 and a real Windows/Laragon install are not tested.
- No payment gateway, no automatic WhatsApp sending, no multi-clinic (SaaS) support.
- The UI is Arabic only.
- Legal texts (consent, privacy) are drafts for a lawyer to review. The prescriptions module needs legal review before real patients.
- Docker setup and the service worker were not exercised on every browser.

See `docs/deploy-checklist.md` for hosting steps and `CHANGELOG.md` for history.

---

نظام **Clinic & Doctor Appointment Management System** لإدارة حجوزات عيادة أو مركز طبي فيه عدة أطباء وموظفي استقبال وإدارة. عربي RTL بالكامل، Laravel 13 + Blade + Tailwind 4.

النظام بيغطي الحجز وإدارته بس — مش نظام مستشفى ولا SaaS (شوف قسم «حدود النظام»).

---

## 1-2. الوظائف الأساسية

**للجمهور (من غير حساب):**
- حجز ميعاد بالدكتور واليوم والساعة من المواعيد المتاحة فعلًا.
- صفحة تأكيد برابط موقّع (48 ساعة) فيها كود الحجز وزرار واتساب جاهز للتأكيد وإضافة الميعاد للتقويم.
- **تتبع الحجز** من صفحة `/track` بكود الحجز (الحالة + الدكتور + الموعد بس) — محاولات محدودة ضد التخمين.
- **تتبع العلاج** من صفحة `/track/medications` بكود الحجز + رقم الموبايل (الاتنين مع بعض — بيانات طبية).
- موافقة إجبارية على سياسة الخصوصية (`/privacy`) قبل الحجز، وتأكيد موبايل الزائر بكود OTP لو العيادة فعّلته.
- الدفع كاش في العيادة عند الزيارة فقط (من غير أي طرق دفع إلكترونية أو تتبّع مدفوع/متبقي).

**للمريض المسجّل:**
- حجز بحسابه، متابعة حجوزاته وإشعاراته وسجل كشوفاته **وروشتاته**، إلغاء أو تغيير الميعاد ضمن قواعد العيادة.

**للموظفين (لوحة `/admin`):**
- لوحة حجوزات مع بحث وفلاتر وتصدير CSV، وتغييرات حالة بجدول انتقالات صارم (تأكيد/رفض/إلغاء/تم الكشف/لم يحضر) مع سجل حالات كامل.
- حجز مباشر من الاستقبال (يتأكد فورًا) مع ملاحظة داخلية.
- تقويم يوم/أسبوع/شهر مع فلترة بالطبيب وتلوين بالحالة.
- قائمة انتظار لكل دكتور: إضافة مريض، منع تكرار الرقم لنفس الدكتور، وتحويل العنصر لحجز فعلي مربوط به.
- إدارة أطباء وتخصصات وخدمات وجداول عمل واستراحات وإجازات وأيام استثنائية.
- (اتشال) تتبّع المدفوعات: الدفع كاش عند الزيارة ومفيش مدفوع/متبقي في الواجهة (الجدول والأعمدة باقية في قاعدة البيانات بدون استخدام).
- تقرير واحد: عدد الكشوفات المكتملة («تم الكشف») لكل دكتور في الشهر (بمنتقي شهر) وتصدير CSV، أعداد بس بدون مبالغ.
- جرس إشعارات داخلي للموظفين عند أي حجز جديد.
- إعدادات العيادة (الاسم، اللوجو، الواتساب، قواعد الإلغاء وتغيير الميعاد، قالب رسالة التذكير).
- سجل نشاط كامل لكل عملية حساسة.
- **الروشتات**: الدكتور يكتب روشتة (تشخيص + أدوية + تعليمات + موعد متابعة) على حجوزاته المؤكدة/المكتملة، مسودة ثم نشر، وإصدارات محفوظة. زرار «روشتة» واضح في قائمة الحجوزات ونافذة التفاصيل وصفحة الحجز. **تحميل الروشتة صورة PNG** (تنسيق كامل باسم العيادة وسطر توقيع) وطباعة/حفظ PDF من المتصفح. والدكتور يقدر **يرفع صورة روشتة مكتوبة بخط اليد** — متخزنة مشفّرة وبتظهر للمريض مع الروشتة بعد النشر.
- تذكيرات تلقائية قبل الميعاد (مجدولة، بمزوّد رسائل قابل للتبديل — الافتراضي تسجيل في اللوج).
- نسخ احتياطي واستعادة من المتصفح + نسخة تلقائية يومية مع تنضيف القديم (لصاحب العيادة).
- وضع ليلي/نهاري (التبديل فوري)، وتصميم متجاوب موبايل/تابلت/كمبيوتر، وأنيميشن خفيف يحترم `prefers-reduced-motion`.

## 3. الأدوار والصلاحيات

| الدور | الصلاحيات |
|---|---|
| صاحب العيادة (owner) | كل شيء: الحجوزات، الأطباء، الخدمات، الموظفين، الإعدادات، التقارير، سجل النشاط، النسخ الاحتياطي والاستعادة، الحذف النهائي للحجوزات. يُنشأ بالأمر `clinic:owner` فقط، مفيش تسجيل عام له. |
| مدير العيادة (admin) | إدارة التشغيل كلها (أطباء، تخصصات، خدمات، إعدادات، تقارير). لا يرى سجل النشاط، لا نسخ احتياطي، لا حذف نهائي، وينشئ فقط حسابات استقبال/دكتور. |
| دكتور (doctor) | حساب مربوط بملف دكتور: يرى **حجوزاته وقائمة انتظاره فقط** (أي حجز/عنصر لدكتور آخر = 404)، يؤكد ويلغي ويسجل «تم الكشف» و«لم يحضر» (لا يرفض)، يدير جدوله، و**يكتب الروشتات على حجوزاته المؤكدة/المكتملة فقط**. **لا يستطيع إنشاء حجوزات نهائيًا** (403 على الإنشاء وعلى تحويل قائمة الانتظار — الحجز للاستقبال/المدير/المالك فقط). لا يسجل مدفوعات ولا يدخل التقارير. |
| موظف استقبال (secretary) | كل الحجوزات: عرض وبحث وتأكيد ورفض وإلغاء وتم الكشف وتغيير ميعاد وتسجيل دفع وتصدير. لا يدخل صفحات الإدارة. |
| مريض (patient) | حجوزاته وإشعاراته وسجله وروشتاته المنشورة فقط. |

## 4-5. المتطلبات التقنية

- PHP **8.3 أو أحدث** (اتطور واتختبر عليها).
- Laravel **13**.
- قاعدة بيانات: **MySQL 8 / MariaDB 10.6+** (الاتجارين متدعمين)، أو SQLite للتجربة السريعة.
- Composer 2، وNode 18+ فقط لو هتعدّل التصميم.
- يشتغل على Windows + Laragon من غير أي برامج إضافية (مفيش symlinks، مفيش أوامر نظام خارجية).

## 6. التثبيت من الصفر (Laragon / Windows)

```
copy .env.example .env
composer install
php artisan key:generate
php artisan migrate
php artisan clinic:owner اسم_المستخدم
php artisan serve
```
ملفات الواجهة الجاهزة موجودة في `public/build` — **مش محتاج Node** للتشغيل العادي.

## 7. إعداد `.env`

- `APP_ENV=production` و `APP_DEBUG=false` على السيرفر الحقيقي. `APP_DEBUG=true` أبدًا على الإنتاج.
- `APP_URL` على رابط موقعك.
- بيانات قاعدة البيانات `DB_*`.
- `CLINIC_NAME / CLINIC_PHONE / CLINIC_WHATSAPP / CLINIC_ADDRESS / CLINIC_HOURS_TEXT / CLINIC_TAGLINE`: القيم الافتراضية للعيادة (وتتعدل بعد كده من صفحة الإعدادات).
- `CLINIC_WHATSAPP` بالصيغة الدولية بدون `+` (مثال: `201012345678`).

## 8-9. قاعدة البيانات والـ Migrations

أنشئ قاعدة بيانات `utf8mb4` واكتب بياناتها في `.env` ثم:
```
php artisan migrate
```
للتجربة السريعة بدون MySQL: `DB_CONNECTION=sqlite` ثم `type nul > database\database.sqlite` ثم `php artisan migrate`.

## 10. حساب المالك

```
php artisan clinic:owner اسم_المستخدم --name="اسم المالك"
```
بيطلب كلمة سر بشكل تفاعلي وينشئ حساب owner. **مفيش أي طريقة تانية لإنشاء مالك** (لا تسجيل عام ولا رفع صلاحيات من فورم).

## 11. البريد الإلكتروني (SMTP مجاني)

الافتراضي `MAIL_MAILER=log`: مفيش إرسال حقيقي. لتفعيل الإيميل اضبط `MAIL_MAILER=smtp` وبيانات أي SMTP مجاني في `.env` (مثلًا Gmail مع App Password، أو Brevo، أو Mailtrap للتجربة). **راجع حدود الخطة المجانية الحالية عند المزوّد.** بعد التفعيل:
- تأكيد الحجز بالإيميل + ملف تقويم `.ics` (من غير اسم المريض أو موبايله) للزائر اللي كتب إيميله، لحظة ما العيادة تأكد الحجز.
- تذكير بالميعاد بالإيميل.
- كود OTP بالإيميل لو مفيش مزوّد SMS (الإيميل بيبقى إجباري في الفورم وقتها).
- استعادة كلمة السر للمرضى (زي الأول).
الإيميل اختياري في فورم الحجز ومتخزن **مشفّر**. لو الإرسال فشل الحجز بيكمل عادي.

## 12. الـ Queue

الافتراضي `QUEUE_CONNECTION=sync` (الإرسال فوري، مناسب لـ `artisan serve`). على استضافة حقيقية الأفضل `QUEUE_CONNECTION=database` (جدول jobs موجود) والـ scheduler بيشغّل `queue:work --stop-when-empty` كل دقيقة من غير daemon، فطلب الحجز مايستناش الـ SMTP.

## 12أ. المهام المجدولة (التذكيرات + النسخ اليومي)

النظام فيه مهمتين مجدولتين: `clinic:send-reminders` (كل 15 دقيقة) و `clinic:backup --prune` (يوميًا 3:00 ص). لتشغيلهم:
- **Linux (cron):** سطر واحد في crontab:
  `* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1`
- **Windows (Laragon):** من Task Scheduler اعمل مهمة بتنفذ كل دقيقة:
  البرنامج `C:\laragon\bin\php\php-8.3.x\php.exe` والمعطيات `artisan schedule:run` ومجلد البدء فولدر المشروع.
- التذكير بيتبعت قبل الميعاد بعدد الساعات المحدد في الإعدادات (افتراضي 24) **بمزوّد الرسائل الحالي**، وكل حجز بيتفكّر مرة واحدة بس. حجز اتأكد داخل النافذة بيتبعتله التذكير فورًا لحظة التأكيد.

## 12ب. قنوات الرسائل (جدول المزوّدين)

| القناة | بتتبعت لمين | الحالة | الإعداد | ملاحظات |
|---|---|---|---|---|
| Log | - | الافتراضي، **مفيش إرسال حقيقي** | - | تجربة وتطوير بس |
| Email (SMTP) | المريض | شغّال لو `MAIL_MAILER` حقيقي | `MAIL_*` | تأكيد + تذكير + OTP + `.ics`، مجاني حسب المزوّد |
| Telegram Bot | الموظفين | شغّال لو التوكن متظبط | `TELEGRAM_BOT_TOKEN` و`TELEGRAM_CHAT_ID` | تنبيه حجز جديد بدون أي بيانات مريض |
| WhatsApp | المريض | **يدوي** عبر روابط `wa.me` | - | شاشة «تذكيرات اليوم» تفتح المحادثة برسالة جاهزة والسكرتير يبعت |
| SMS / WhatsApp API | المريض | غير موجود | `MessageProvider` | محتاج مزوّد مدفوع غالبًا، ممكن يتضاف بـ class واحد |

**Telegram:** ابعت `/newbot` لـ `@BotFather` وخد التوكن، افتح الشات مع البوت (أو ضيفه في جروب) واجيب الـ chat id، وحطهم في `.env`.
**تذكيرات اليوم** (قائمة الإدارة): الحجوزات المؤكدة النهارده وبكرة، زرار «واتساب» وزرار «اتبعت» (بيعلّم الحجز ويسجّل في سجل النشاط). التذكير التلقائي مابيعلّمش الحجز إلا لو اتبعت فعلًا بقناة حقيقية، فمفيش تذكير بيضيع.
**قائمة الانتظار الذكية:** لكل منتظر بيظهر أول ميعاد فاضي فعلًا مع دكتوره (في يومه المفضل أو أول 3 أيام) مع رابط واتساب جاهز، وعند إلغاء حجز بيظهر عدد المنتظرين المناسبين.
تفعيل OTP للزائر من الإعدادات بيتقفل لو مفيش قناة حقيقية (SMTP أو مزوّد). الكود 6 أرقام صالح 10 دقائق، حد 3 إرسالات لكل رقم و10 لكل IP، وقفل بعد 5 محاولات تخمين.

## 12ج. الخصوصية والموافقة

صفحة `/privacy` بتعرض نص سياسة الخصوصية (قابل للتعديل من الإعدادات، وفيه نص افتراضي). الموافقة على السياسة **إجبارية** في نموذج الحجز وإنشاء الحساب، ووقت الموافقة بيتخزن (`privacy_consented_at`) مع الحجز/الحساب.

## 13. التخزين والروابط الرمزية

**مفيش `storage:link` ولا symlinks** (عشان Windows). الصور الشخصية واللوجو وإيصالات التحويل بتتقدم عبر روتات `/media/*` محمية، والملفات الحساسة متخزنة على قرص `local` الخاص (`storage/app`) ومش متاحة مباشرة على الويب.

## 14. بناء ملفات الواجهة

`public/build` جاهز مع النسخة. لو عدّلت `resources/css` أو `resources/js`:
```
npm install
npm run build
```

## 15. إعدادات الإنتاج

```
php artisan config:cache
php artisan route:cache
php artisan view:cache
```
وتأكد من: `APP_ENV=production`، `APP_DEBUG=false`، صلاحيات كتابة على `storage/` و `bootstrap/cache/`، وتفعيل HTTPS.

## 16. النسخ الاحتياطي

صفحة النسخ الاحتياطي (`/admin/backups`) اتشالت بطلب صاحب العيادة. اللي فضل شغّال في الخلفية:
- **نسخة تلقائية يومية** 3:00 ص بالـ scheduler (`clinic:backup --prune`) مع تنضيف النسخ الأقدم من مدة الاحتفاظ (إعداد `backup_retention_days`).
- **نسخة يدوية من سطر الأوامر**: `php artisan clinic:backup` (و`--verify` للتأكد إن النسخة بتتفتح)، والنسخ في `storage/app/backups`.
- قرص خارجي اختياري (`BACKUP_REMOTE_DISK`، أي S3 متوافق).
- **مهم:** النسخ على نفس السيرفر، فانقلها بره السيرفر بشكل دوري. ومفيش شاشة استعادة دلوقتي: الاستعادة بتتم بمساعدة مطوّر (كلاس `App\Support\DatabaseBackup` لسه موجود).

## 17. تشغيل الاختبارات

```
php artisan test
```
وللتأكد على MySQL/MariaDB (مش SQLite بس):
```
DB_CONNECTION=mysql DB_DATABASE=clinic_test php artisan test
```
تنسيق الكود: `./vendor/bin/pint`

## 18. بيانات الدخول التجريبية

`php artisan db:seed` بيضيف أطباء وتخصصات وخدمات وحجوزات تجريبية وحسابات: `owner` و `admin` و `secretary` و `doctor` — كلمة السر للكل `password123`.
**تحذير: ده للتجربة على جهازك فقط. متشغّلوش على موقع حقيقي، ولو اتعمل بالغلط غيّر كلمات السر فورًا واحذف البيانات التجريبية.**

## 19. حدود النظام والوظائف غير المدعومة

النظام لإدارة حجوزات عيادة واحدة بعدة أطباء. **مش موجود عمدًا:**
- ملفات طبية كاملة أو تاريخ طبي أو سجلات سريرية. **الاستثناء الوحيد: الروشتة** (تشخيص + أدوية + تعليمات) بيكتبها الدكتور على حجوزاته ويشوفها المريض — مشفّرة بالكامل وبصلاحيات صارمة. ده مش سجل طبي كامل.
- **ملاحظة قانونية:** بيانات الروشتة بيانات صحية حساسة حسب قانون حماية البيانات الشخصية المصري رقم 151 لسنة 2020. قبل الاستخدام الفعلي راجع مستشار قانوني على إجراءات العيادة ونص سياسة الخصوصية.
- صيدلية، معامل، عمليات، تنويم، تأمين طبي، أقسام داخلية.
- اشتراكات SaaS أو تعدد عيادات مستقلة.
- **بوابة دفع إلكترونية**: لا يوجد، الدفع كاش في العيادة عند الزيارة فقط.
- **إرسال واتساب تلقائي**: أزرار الواتساب بتفتح رسالة جاهزة والإرسال بيد الموظف. إشعارات المريض صاحب الحساب داخلية في حسابه، وحجز الزائر مالوش إشعار تلقائي.
- إرسال الرسائل الحقيقي (SMS/واتساب تلقائي): مزوّد الرسائل الحالي تسجيل في اللوج بس (شوف قسم 12ب).

## 20. حماية `APP_KEY` والبيانات المشفرة

- موبايل المريض وملاحظاته والملاحظات الداخلية **مشفرة في قاعدة البيانات** بمفتاح `APP_KEY`، والبحث بالموبايل بيتم ببصمة HMAC مشتقة من نفس المفتاح.
- **لو `APP_KEY` اتفقد، كل البيانات المشفرة ضاعت نهائيًا ولا يمكن استرجاعها** — حتى من النسخ الاحتياطية. احتفظ بنسخة آمنة من قيمة `APP_KEY` خارج السيرفر.
- أبدًا متلزم `APP_KEY` لحد ولا ترفعه على git (هو في `.env` المستثنى أصلًا). لو اتسرب: لازم توليد مفتاح جديد وإعادة إدخال البيانات المشفرة.
- النسخ الاحتياطية نفسها تحتوي بيانات مرضى (مشفرة) — خزّنها في مكان آمن وبصلاحيات محدودة.

---

### ملاحظات النسخة 9

- الدكتور ممنوع من إنشاء الحجوزات (سيرفر + واجهة + تحويل قائمة الانتظار).
- الروشتات: تشفير كامل، نشر بإصدارات، عرض المريض بكود + موبايل، وصفحة المريض `no-store` و`noindex` مع رسالة خطأ موحدة وثروتل صارم.
- OTP وتذكيرات بواجهة مزوّد قابلة للتبديل — الدرايفر الحالي log فقط (مفيش إرسال حقيقي).
- موافقة الخصوصية إجبارية ومؤرخة في الحجز والتسجيل.
- نسخ يومي مجدول + تنضيف + قراءة chunked + zip بالمرفوعات.
- حماية تغيير `slot_minutes` من تداخل الحجوزات الموجودة (فحص بالوقت).
- السيدر مرفوض في production إلا بـ `--force` وكلمة سر عشوائية.
- **جاهزية MySQL 8:** الـ migrations والاستعلامات مكتوبة محايدة عن الدرايفر (أي استعلام خام خاص بـ SQLite محمي بفحص الدرايفر)، والنسخ الاحتياطي بيشتغل على MySQL وMariaDB وSQLite. **اتختبر فعليًا على SQLite وMariaDB 11.4 — MySQL 8 نفسه مجربتش مباشرة، لكن مفيش أي كود خاص بـ SQLite من غير بديل MySQL.**
- تاريخ الإصدارات القديمة في `CHANGELOG.md` — هذا الملف هو المرجع الحالي.

## 12. تشغيل وأمان (م2)

- **حالة النظام**: `/admin/system-status` (للأونر). لو الـ scheduler مش شغال هتظهر حمرا. لازم `php artisan schedule:run` كل دقيقة (Task Scheduler على ويندوز / cron).
- **نسخة خارجية اختيارية**: اضبط قرص `s3` في `.env` (`AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_USE_PATH_STYLE_ENDPOINT=true`) ثم `BACKUP_REMOTE_DISK=s3`. أي مزوّد متوافق مع S3. النسخة ما فيهاش تشفير إضافي، فاستخدم bucket خاص.
- **فحص نسخة**: `php artisan clinic:backup --verify`.
- **Sentry (اختياري، محتاج حساب)**: `composer require sentry/sentry-laravel`، حط `SENTRY_LARAVEL_DSN`، وفي `config/sentry.php` خلّي `send_default_pii=false` و`before_send` يستدعي `App\Support\SentryScrubber::scrub`. من غير ده مفيش أي بيانات بتخرج من السيرفر.
- **كلمات سر الموظفين** 12 حرف على الأقل. الجلسة 60 دقيقة (`SESSION_LIFETIME`).
- **Larastan**: `vendor/bin/phpstan analyse`.

## 13. مفتاح الإيقاف الطارئ للروشتات

- **من الواجهة (المالك)**: الإعدادات ← وحدة الروشتات ← تشغيل / تجميد / إيقاف مع سبب (والإيقاف بكتابة كلمة «إيقاف»). التجميد: مفيش كتابة ولا نشر والمرضى لسه بيشوفوا روشتاتهم. الإيقاف: قفل شامل ومفيش بيانات بتتمسح.
- **من الـ CLI**: `php artisan clinic:prescriptions status` ثم `off --reason="سبب قصير"` أو `frozen` أو `on`.
- **لو الويب واقع**: `PRESCRIPTIONS_ENABLED=false` في `.env` ثم `php artisan config:clear` (أو `config:cache` لو مفعّل). ده بيغلب أي إعداد والمالك مايقدرش يفتحه من الواجهة.
- بعد الإيقاف جرّب: حساب دكتور (لازم يتحجب) و`/track/medications` (رسالة توقف) وحساب مريض. خد نسخة احتياطية قبل أي فحص.
- استعادة نسخة احتياطية قديمة **مابترجّعش** وضع الروشتات.
