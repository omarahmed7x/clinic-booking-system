# نظام حجز مواعيد العيادة | Clinic Appointment Booking

موقع حجز مواعيد عيادة بالعربي (RTL) مبني بـ **Laravel + MySQL + Blade + Tailwind CSS**.
An Arabic (RTL) clinic booking web app built with Laravel, MySQL, Blade and Tailwind CSS.

![home](docs/screenshots/1-home.png)

> **النسخة 2:** حسابات مرضى وصلاحيات وإشعارات وسجل كشوفات. شوف [README-V2-AR.md](README-V2-AR.md).

## المميزات | Features

**للمريض (Patient)**
- صفحة رئيسية: الأطباء والخدمات وبيانات العيادة
- صفحة حجز: اختيار الدكتور ← اليوم ← الميعاد المتاح (بيتحسب من ساعات عمل الدكتور)
- منع الحجز المزدوج (فحص في الكود + unique index في قاعدة البيانات)
- صفحة تأكيد برقم حجز وزر **واتساب** برسالة جاهزة للعيادة
- متجاوب مع الموبايل

**للإدارة (Admin)**
- تسجيل دخول ولوحة تحكم بإحصائيات
- قائمة الحجوزات + بحث وفلترة (دكتور/حالة/تاريخ) + تأكيد / إلغاء / واتساب للمريض
- إدارة الأطباء (بيانات، سعر، مدة الموعد، **ساعات العمل لكل يوم**، إجازات)
- إدارة الخدمات
- الإلغاء بيرجّع الميعاد متاح تاني

English: patients pick doctor → date → available slot, double-booking is blocked in code and by a DB unique key, and get a confirmation page with a WhatsApp button. Admins confirm/cancel bookings and manage doctors, services and weekly working hours.

## التشغيل | Setup

المتطلبات: PHP 8.3+، Composer، Node 20+، MySQL (أو SQLite للتجربة).
Requirements: PHP 8.3+, Composer, Node 20+, MySQL (or SQLite for a quick try).

```bash
composer install
cp .env.example .env
php artisan key:generate

# 1) أنشئ قاعدة بيانات MySQL اسمها clinic ثم عدّل DB_USERNAME / DB_PASSWORD في .env
#    Create a MySQL database named "clinic" and set DB_USERNAME / DB_PASSWORD in .env
#    (للتجربة بدون MySQL / SQLite alternative: DB_CONNECTION=sqlite, امسح باقي أسطر DB_, ثم: touch database/database.sqlite)

php artisan migrate --seed      # جداول + بيانات تجريبية / tables + demo data

npm install
npm run build                   # بناء Tailwind / build CSS  (أو npm run dev أثناء التعديل)

php artisan serve               # http://localhost:8000
```

**دخول الإدارة / Admin login:** `http://localhost:8000/admin`
- الإيميل / Email: `admin@clinic.test`
- الباسورد / Password: `password123`  ⚠️ **غيّره قبل أي نشر حقيقي / change before going live**

## تخصيص بيانات العيادة | Customising

كل بيانات العيادة (الاسم، التليفون، رقم الواتساب، العنوان، المواعيد) في ملف `.env` (أسطر `CLINIC_*`) ومقروءة من `config/clinic.php`.
`CLINIC_WHATSAPP` لازم يكون بصيغة دولية بدون `+` ، مثال: `201012345678`.

لتغيير اللون الأساسي عدّل `--color-brand-*` في `resources/css/app.css` ثم `npm run build`.

## الاختبارات | Tests

```bash
php artisan test
```
9 اختبارات: تحميل الصفحات، حساب المواعيد من ساعات العمل، يوم الإجازة، منع الحجز المزدوج، تحرير الميعاد بعد الإلغاء، التحقق من رقم الموبايل، حماية صفحات الإدارة، زر الواتساب، إدارة الأطباء.

## النشر على استضافة | Deploying

- اضبط `APP_ENV=production` و `APP_DEBUG=false` و `APP_URL`
- `composer install --no-dev --optimize-autoloader`, `npm run build`, `php artisan migrate --force`
- وجّه الدومين على مجلد `public/`
- غيّر باسورد الأدمن (من `php artisan tinker`: `User::first()->update(['password'=>'...'])`)

## الهيكل | Structure
راجع `STRUCTURE-AR.md` (شرح الملفات بالعربي) / see `STRUCTURE-AR.md`.

## أفكار تطوير | Ideas to extend
إشعارات واتساب/SMS تلقائية، دفع أونلاين، دعم عدة فروع، تقويم أسبوعي في الأدمن، تصدير Excel، تذكير قبل الميعاد بـ Laravel Scheduler.
