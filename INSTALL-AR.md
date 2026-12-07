# طريقة التركيب (ويندوز + Laragon) — النسخة v46

المشروع عندك في: `C:\laragon\www\clinic-booking`

## 1) خد نسخة احتياطية (احتياطي بس — مفيش حاجة هتتمسح)
- انسخ فولدر `.env` بتاعك في مكان تاني.
- انسخ فولدر `public\uploads` لو موجود.

## 2) التركيب: لصق فوق القديم (نفس اللي بنعمله من v45)
- فك ضغط `clinic-v60.zip` في أي مكان مؤقت.
- افتح الفولدر اللي فكيته، اضغط `Ctrl+A` بعدين `Ctrl+C`.
- افتح `C:\laragon\www\clinic-booking`، اضغط `Ctrl+V`، واختار **استبدال الملفات** (Replace files).
- **متمسحش أي فولدر قبل اللصق.** الزيب مفلطح (`artisan` و`app` و`public` على طول في الجذر)، والملفات اللي مش في الزيب (`.env`، `vendor`، `node_modules`، `storage`، `public\uploads`) بتفضل زي ما هي.

## 3) الأوامر بالترتيب (Laragon Terminal أو CMD)

```
cd C:\laragon\www\clinic-booking
composer install
npm install
npm run build
php artisan optimize:clear
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

`php artisan migrate --force` **إلزامي في النسخة دي**: فيها migration واحدة جديدة (`2026_12_22_000100_v53_services_providers_logic`) بتضيف أعمدة وجداول الخدمات/التخصصات/مقدمي الخدمة، وبتعبّي الحجوزات القديمة بنسخة تاريخية (اسم الخدمة والدكتور والتخصص والسعر والمدة). الترقية آمنة ومفيش أي مسح بيانات، ولو شغّلتها مرتين مش هتتكرر.

`php artisan db:seed --force` مش مطلوب عندك — ده لقاعدة بيانات جديدة/فاضية بس.

## 4) تشغيل
- في Laragon: Stop ثم Start (أو Apache → Restart).
- افتح `http://clinic-booking.test` (أو الدومين اللي عندك).

## ملاحظات
- لو ظهر خطأ `Vite manifest not found`: معناها `npm run build` ما اشتغلتش — شغّلها تاني.
- بعد الترقية: افتح صفحة الدكتور وامسح علامة «ربط تلقائي — راجعه» من أي خدمة الدكتور مش بيقدّمها فعلاً. الربط ده اتعمل تلقائيًا وقت الترقية كجسر توافق عشان مفيش حجز قديم يتأثر.
- لو الصفحة «بتفضل تحمّل»: افتح `storage\logs\laravel.log` وابعتلي آخر سطرين.
- لو الخط شكله مختلف: افتح `http://clinic-booking.test/fonts/cairo-0.woff2` — لازم ينزّل ملف. لو 404 ابعتلي.
- مش محتاج `php artisan storage:link`.
