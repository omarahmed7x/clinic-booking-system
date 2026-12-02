# Deploy checklist (استضافة حقيقية)

مرجع سريع قبل ما تفتح النظام لمرضى حقيقيين. الأوامر على السيرفر داخل مجلد المشروع.

## 1. الأساسيات
- [ ] PHP 8.3+ مع pdo_mysql, mbstring, gd, zip, bcmath. قاعدة MariaDB 10.6+ أو MySQL 8.
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `cp .env.example .env` ثم `php artisan key:generate`
- [ ] في `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://دومينك`, بيانات القاعدة، `DEMO_MODE=false`
- [ ] `php artisan migrate --force` ثم `php artisan clinic:owner اسم_المستخدم --name="اسمك"` (حساب المالك الحقيقي، مش seeders التجريبية)
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- [ ] الـ document root = مجلد `public/` (مش جذر المشروع)

## 2. الصلاحيات
- [ ] `storage/` و`bootstrap/cache/` قابلين للكتابة لمستخدم الويب فقط.
- [ ] `.env` بصلاحية 600 ومش داخل الـ document root.
- [ ] مفيش `storage:link` للروشتات: الصور الخاصة بتتخدم من الكنترولر بتحقق صلاحيات.

## 3. Cron (مهم: التذكيرات والنسخ الاحتياطي والـ queue)
```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```
- [ ] صفحة «حالة النظام» (للمالك) بتوريك نبضة الـ scheduler: لازم تبقى حديثة.

## 4. HTTPS
- [ ] شهادة (Let's Encrypt مجانية) وتحويل http إلى https. الـ HSTS بيتفعّل تلقائيًا على الاتصال الآمن.
- [ ] تأكد إن `APP_URL` بـ https (الروابط الموقّعة والـ sitemap).

## 5. الرسائل والإشعارات (مجانية)
- [ ] SMTP مجاني (مثلاً حساب Gmail بكلمة مرور تطبيق) في `.env`. تيليجرام اختياري: توكن البوت + chat id (التنبيهات من غير بيانات مرضى).
- [ ] واتساب: روابط wa.me يدوية بس. مفيش إرسال تلقائي.

## 6. النسخ الاحتياطي
- [ ] `php artisan clinic:backup` يدويًا مرة وتأكد من وجود الملف، وجرّب الاستعادة على نسخة تجريبية.
- [ ] انسخ ملفات النسخ لمكان تاني بره السيرفر (أو اضبط `BACKUP_REMOTE_DISK`).

## 7. قبل أول مريض
- [ ] غيّر كلمات سر الحسابات، فعّل التحقق بخطوتين للمالك.
- [ ] راجع سياسة الخصوصية والموافقة مع محامٍ (النماذج في docs/templates مسودات فقط).
- [ ] وضع الروشتات: ابدأ بـ `frozen` أو `off` لحد ما يتدرّب الاستقبال (docs/rx-reception-guide.md).
