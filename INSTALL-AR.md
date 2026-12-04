# طريقة التركيب (ويندوز + Laragon) — النسخة v37

المشروع عندك في: `C:\laragon\www\clinic-booking`

## 1) خد نسخة احتياطية (مهم)
1. انسخ فولدر `.env` بتاعك في مكان تاني (مش هيتمسح، بس احتياطي).
2. انسخ فولدر `public\uploads` لو موجود.

## 2) فك الضغط
3. افتح `C:\laragon\www\clinic-booking` وامسح **بس** الفولدرات دي: `app`, `bootstrap`, `config`, `database`, `public`, `resources`, `routes`, `storage`, `tests`.
   - **متمسحش**: `.env`, `vendor`, `node_modules`.
4. فك ضغط `clinic-v36.zip` جوه `C:\laragon\www\clinic-booking` نفسه (الفولدر اللي جوه الزيب اسمه `pkg36` — خد محتواه كله وحطه في `clinic-booking`، مش تحط فولدر جوه فولدر).

## 3) الأوامر بالترتيب (في Laragon Terminal أو CMD)
5. `cd C:\laragon\www\clinic-booking`
6. `composer install`
7. `npm install`
8. `npm run build`
9. `php artisan optimize:clear`
10. `php artisan migrate --force`
11. `php artisan db:seed --force`  ← **بس لو قاعدة البيانات جديدة/فاضية**. لو عندك بيانات، متشغّلهاش.
12. `php artisan config:cache`
13. `php artisan route:cache`
14. `php artisan view:cache`

## 4) تشغيل
15. في Laragon: Stop ثم Start (أو Apache → Restart).
16. افتح `http://clinic-booking.test` (أو الدومين اللي عندك).

## ملاحظات
- **مفيش migration جديدة في النسخة دي** — الخطوة 10 للتأمين بس.
- لو ظهر خطأ `Vite manifest not found`: معناها `npm run build` ما اشتغلتش — شغّلها تاني.
- لو الصفحة «بتفضل تحمّل»: افتح `storage\logs\laravel.log` وابعتلي آخر سطرين.
- لو الخط شكله مختلف: افتح `http://clinic-booking.test/fonts/cairo-0.woff2` — لازم ينزّل ملف. لو 404 ابعتلي.
- مش محتاج `php artisan storage:link`.
