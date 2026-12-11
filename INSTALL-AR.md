# دليل التركيب من الصفر — نظام حجز العيادة

الدليل ده بيوصّلك من فولدر فاضي لنظام شغّال على سيرفر حقيقي (استضافة cPanel أو سيرفر VPS) أو على جهازك بـLaragon.
لو عايز تفهم النظام نفسه الأول، اقرأ `README.md`. ده دليل تنفيذ بس.

**الملفات اللي بتتحط على السيرفر**: كل ملفات المشروع، ما عدا `vendor` (بتتولد بأمر `composer install`) و`node_modules` (مش محتاجينها على السيرفر خالص). فولدر `public/build` **مش مرفوع في المستودع**، فلازم تبنيه مرة واحدة بـ`npm ci && npm run build` (Node 20.19 أو أحدث) أو ترفعه جاهز من جهازك؛ وبعد كده مش محتاج Node على السيرفر إلا لو هتعدّل التصميم.

---

## 0) قبل ما تبدأ — المتطلبات

| الحاجة | المطلوب |
|---|---|
| PHP | **8.3 أو 8.4** |
| إضافات PHP | `pdo_mysql` · `mbstring` · `openssl` · `fileinfo` · `curl` · `zip` · `gd` (بـjpeg/freetype) · `bcmath` · `tokenizer` · `xml` · `json` |
| قاعدة البيانات | MySQL 8 أو MariaDB 10.6+ (SQLite للتجربة المحلية بس) |
| Composer | الإصدار 2 (على السيرفر، أو ترفع فولدر `vendor` جاهز من جهازك) |
| صلاحيات كتابة | على `storage/` و`bootstrap/cache/` |
| الدومين | دومين أو سب-دومين موجّه على فولدر `public` |

**تنبيه مهم**: `composer.json` مش بيطلب الإضافات دي بشكل صريح، فلو `gd` أو `zip` ناقصين على السيرفر مش هتلاقي رسالة واضحة — هتلاقي رفع الصور أو النسخ الاحتياطي بيفشل. اتأكد منهم من `phpinfo` أو من لوحة الاستضافة قبل ما تبدأ.

---

## 1) تركيب على Laragon (ويندوز) — للتجربة على جهازك

1. فك ملفات المشروع في `C:\laragon\www\clinic-booking` (فولدر جديد، من غير أي نسخة قديمة جواه).
2. من Laragon: `MySQL` → `Create database` واعمل قاعدة اسمها `clinic`.
3. انسخ `.env.example` وسمّيه `.env`.
4. افتح `.env` وعدّل الأسطر دي:
   `APP_ENV=local` · `APP_DEBUG=true` · `APP_URL=http://localhost:8000` · `DB_DATABASE=clinic` · `DB_USERNAME=root` · `DB_PASSWORD=` (سيبه فاضي في Laragon الافتراضي).
5. من Terminal جوه فولدر المشروع، أمر واحد في كل مرة:
   `composer install`
   `php artisan key:generate`
   `php artisan migrate --force`
   `php artisan clinic:owner owner`
   (الأمر الأخير بيسألك على كلمة سر — 12 حرف على الأقل وفيها حروف وأرقام.)
6. `php artisan serve` وبعدها افتح `http://localhost:8000` واللوحة على `http://localhost:8000/admin`.

**ملاحظة**: `php artisan storage:link` مش شرط في النظام ده — الصور بتتقدم من راوت `/media` مباشرة. لو حبيت تعمله مش هيضر، ولو ويندوز رفض يعمل symlink كمّل عادي.

---

## 2) تركيب على استضافة cPanel

### 2.1 ارفع الملفات
- من File Manager: اعمل فولدر برّه `public_html`، مثلاً `/home/USER/clinic`.
- ارفع ملفات المشروع جواه (تقدر ترفع zip وتفكّه من File Manager).
- **متفتحش** المشروع من المتصفح قبل الخطوة 2.2.

### 2.2 وجّه الدومين على فولدر `public`
- من `Domains` في cPanel، غيّر **Document Root** للدومين لـ`/home/USER/clinic/public`.
- ده أهم خطوة أمنية: لو الـdocument root فضل على جذر المشروع، أي حد يقدر يفتح `.env` من المتصفح.

**لو الاستضافة مش بتسمح بتغيير Document Root**: خلي `public_html` هو الـdocument root، وارفع محتوى فولدر `public` جواه، وارفع باقي المشروع (من `app` لـ`vendor`) في فولدر جنبه، وبعدين عدّل مسارات `require` و`$app` في `public_html/index.php` و`public_html/.htaccess` عشان تشاور على الفولدر التاني. الطريقة دي شغالة بس بتحتاج تعديل يدوي، والأسهل إنك تختار استضافة بتسمح بتغيير Document Root.

### 2.3 قاعدة البيانات و`.env`
- من `MySQL Databases`: اعمل قاعدة ومستخدم، وادّي المستخدم كل صلاحيات القاعدة.
- انسخ `.env.example` لـ`.env` وعدّل:
  `APP_ENV=production` · `APP_DEBUG=false` · `APP_URL=https://your-domain.com`
  `DB_DATABASE=` · `DB_USERNAME=` · `DB_PASSWORD=`
  `SESSION_SECURE_COOKIE=true` (لو الموقع https)
- `MAIL_MAILER=log` معناها مفيش إيميل بيتبعت. لو عندك SMTP من الاستضافة، ظبّط `MAIL_HOST` و`MAIL_PORT` و`MAIL_USERNAME` و`MAIL_PASSWORD` و`MAIL_FROM_ADDRESS`.
- `DEMO_MODE=false` و`CLINIC_BUILD` سيبها زي ما هي.

### 2.4 Composer
- من `Terminal` في cPanel، جوه فولدر المشروع: `composer install --no-dev --optimize-autoloader`
- لو الاستضافة مش بتوفر Terminal: شغّل نفس الأمر على جهازك، وارفع فولدر `vendor` كامل بعدين.

### 2.5 المفتاح والجداول
- `php artisan key:generate`
- `php artisan migrate --force`
  **إلزامي**: من غيرها مفيش جداول والنظام مش هيشتغل. `--force` مطلوبة لأن `APP_ENV=production`. تشغيلها أكتر من مرة آمن — اللي اتشغّل مش بيتشغّل تاني.

### 2.6 حساب صاحب العيادة
- `php artisan clinic:owner owner`
  بيسألك على كلمة سر (12 حرف على الأقل، حروف وأرقام). مفيش تسجيل عام لصاحب العيادة، الحساب ده هو اللي بيدخل `/admin`.
- باقي الموظفين (استقبال/دكاترة/مدير) بيتعملوا من اللوحة نفسها: `الموظفين` → إضافة.

### 2.7 الصلاحيات
- من File Manager: `storage` و`bootstrap/cache` صلاحيتهم **775** (أو 755 لو الاستضافة بترفض 775).

### 2.8 الـCron (مهم — من غيره نص النظام بيقف)
- من `Cron Jobs` في cPanel، ضيف مهمة **كل دقيقة**:
  `cd /home/USER/clinic && php artisan schedule:run >> /dev/null 2>&1`
- اللي بيقف لو الكرون مش متظبط: تذكيرات المواعيد، إرسال الإشعارات والإيميلات اللي في الطابور، النسخ الاحتياطي اليومي، مسح المرفوعات القديمة، وقفل صلاحية الروشتات المنتهية.

### 2.9 (اختياري) تسريع
`php artisan config:cache` و`php artisan route:cache` و`php artisan view:cache`.
لو عملتهم، أي تعديل بعد كده في `.env` لازم يتقاله `php artisan config:clear` ويرجع يعمل cache تاني.

---

## 3) تركيب على سيرفر VPS (Ubuntu + nginx)

```bash
sudo apt update
sudo apt install -y nginx mysql-server php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-bcmath unzip
```

- حط المشروع في `/var/www/clinic`.
- `composer install --no-dev --optimize-autoloader`
- `cp .env.example .env` وظبّط `APP_ENV=production` و`APP_DEBUG=false` و`APP_URL` وبيانات القاعدة.
- `php artisan key:generate` ثم `php artisan migrate --force` ثم `php artisan clinic:owner owner`
- `sudo chown -R www-data:www-data storage bootstrap/cache`

ملف nginx (`/etc/nginx/sites-available/clinic`):

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/clinic/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

- `sudo ln -s /etc/nginx/sites-available/clinic /etc/nginx/sites-enabled/` ثم `sudo nginx -t` ثم `sudo systemctl reload nginx`
- الكرون: `sudo crontab -e -u www-data` وضيف
  `* * * * * cd /var/www/clinic && php artisan schedule:run >> /dev/null 2>&1`
- شهادة SSL: `sudo apt install certbot python3-certbot-nginx && sudo certbot --nginx -d your-domain.com`

---

## 4) بعد التركيب — قايمة تأكيد سريعة

- [ ] `APP_ENV=production` و`APP_DEBUG=false` (لو `APP_DEBUG=true` على سيرفر حقيقي أي خطأ بيظهر تفاصيل داخلية للزوار).
- [ ] `DEMO_MODE=false` (لو `true` البيانات التجريبية بتتحط والبانر الأصفر بيظهر، والنظام بيعيد بناء قاعدة البيانات كل يوم الساعة 2 صباحًا).
- [ ] `APP_URL` بالدومين الصح وبـ`https` لو عليه شهادة.
- [ ] الـcron شغال — أسهل تأكيد: `php artisan schedule:list`، أو استنى 15 دقيقة وشوف التذكيرات في `storage/logs/laravel.log`.
- [ ] دخلت بحساب المالك وغيّرت كلمة السر.
- [ ] ظبّطت الإعدادات من اللوحة: اسم العيادة، التليفون، الواتساب، العنوان، ساعات العمل، نسبة العيادة.
- [ ] ضفت الدكاترة والتخصصات والخدمات وأسعارها.
- [ ] ظبّطت جدول عمل كل دكتور (الساعات والاستراحات) — من غيره مفيش مواعيد متاحة للحجز.
- [ ] عملت نسخة احتياطية أولى: `php artisan clinic:backup` وشوفت الملف في `storage/app/private/backups`.

---

## 5) لو حصلت مشكلة

| المشكلة | السبب المتوقع والحل |
|---|---|
| صفحة 500 بعد الرفع | صلاحيات `storage`/`bootstrap/cache`، أو `.env` مش موجود، أو `APP_KEY` فاضي → `php artisan key:generate` |
| الصفحة بتفتح من غير تنسيق | الـdocument root مش على `public`، أو `public/build` مش مرفوع |
| «Class not found» أو مكتبات ناقصة | `composer install` مش اتشغّل على السيرفر |
| التواريخ أو المواعيد بفرق ساعات | `APP_TIMEZONE` لازم تكون `Africa/Cairo` |
| مفيش إيميل بيوصل | `MAIL_MAILER=log` معناها الرسالة بتتسجل في اللوج بس. ظبّط SMTP |
| التذكيرات مش بتتبعت | الكرون مش متظبط، أو مفيش قناة إرسال (SMTP أو تليجرام) متظبطة |
| `migrate` بيرفض | على `APP_ENV=production` لازم `--force` |
| الصور مش بتظهر | صلاحيات `storage/app/private`، أو `gd` مش متسطّب |

---

## 6) التحديث لنسخة أحدث

1. خد نسخة احتياطية: `php artisan clinic:backup` وانسخ `.env` في مكان آمن.
2. استبدل ملفات المشروع بالنسخة الجديدة، **ما عدا** `.env` و`vendor` و`storage`.
3. `composer install --no-dev --optimize-autoloader`
4. `php artisan migrate --force`
5. `php artisan config:clear` و`php artisan view:clear` (ولو كنت عامل cache، أعد عمله).
