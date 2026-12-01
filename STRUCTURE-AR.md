# شرح هيكل المشروع (بالمصري)

## الفكرة العامة
الزائر بيفتح الموقع ← يختار دكتور ويوم ← الموقع يعرض المواعيد الفاضية ← يحجز ← يظهر له رقم حجز وزر واتساب.
الأدمن بيدخل `/admin` ويأكد أو يلغي الحجوزات ويدير الأطباء والخدمات وساعات العمل.

## الجداول (database/migrations)
| جدول | بيخزن إيه |
|---|---|
| `users` | حسابات الأدمن (عمود `is_admin`) |
| `doctors` | الدكاترة: الاسم، التخصص، سعر الكشف، مدة الموعد `slot_minutes`، لون |
| `services` | الخدمات: اسم، وصف، سعر، أيقونة |
| `working_hours` | ساعات عمل كل دكتور: صف لكل يوم (0=الأحد … 6=السبت) فيه من/إلى أو إجازة |
| `appointments` | الحجوزات: دكتور، مريض، تاريخ، وقت، حالة (`pending`/`confirmed`/`cancelled`) |

**منع الحجز المزدوج:** عمود `slot_key` في `appointments` فيه قيمة زي `1|2026-12-07|10:00` وعليه `unique`. لو اتنين حجزوا نفس الميعاد في نفس اللحظة، قاعدة البيانات نفسها بترفض التاني. عند الإلغاء بنخلي `slot_key = null` فالميعاد يرجع متاح.

## الكود (app/)
- `Models/` : `Doctor`, `Service`, `WorkingHour`, `Appointment`, `User` — العلاقات وشوية دوال مساعدة (تنسيق الوقت بالعربي مثلًا).
- `Services/SlotService.php` : **أهم ملف في المنطق**. بياخد دكتور + تاريخ ويرجع المواعيد المتاحة: ساعات العمل ← تقسيمها بمدة الموعد ← شيل المحجوز ← شيل اللي فات.
- `Http/Controllers/HomeController.php` : الصفحة الرئيسية.
- `Http/Controllers/BookingController.php` : صفحة الحجز، API المواعيد `/book/slots`، حفظ الحجز، صفحة التأكيد + رابط واتساب.
- `Http/Controllers/Admin/` : `AuthController` (دخول/خروج)، `DashboardController` (الحجوزات)، `DoctorController`، `ServiceController`.
- `Http/Middleware/EnsureAdmin.php` : بيحمي صفحات الأدمن (اسمه `admin` في `bootstrap/app.php`).

## الصفحات (resources/views)
- `layouts/app.blade.php` : الهيدر والفوتر للموقع، و`layouts/admin.blade.php` للوحة التحكم.
- `home.blade.php`, `booking.blade.php` (فيها جافاسكريبت صغير بيجيب المواعيد), `confirmation.blade.php`.
- `admin/` : login, dashboard, doctors, services.
- الاتجاه RTL جاي من `<html dir="rtl">`، والخط Cairo من Google Fonts.
- التصميم Tailwind، وفي `resources/css/app.css` كلاسات جاهزة (`btn`, `card`, `input`) بتتعدّل من مكان واحد.

## المسارات: routes/web.php
كل الروابط (الموقع + الأدمن) في ملف واحد، سهل تقراه.

## بيانات تجريبية: database/seeders/DatabaseSeeder.php
بتعمل أدمن + 5 دكاترة بساعاتهم + 6 خدمات + حجوزات تجريبية. غيّر الأسماء والأسعار هنا لعيادة حقيقية.

## إعدادات العيادة
`.env` (أسطر `CLINIC_*`) ← `config/clinic.php` ← بتظهر في الموقع.

## تعديلات سهلة تبدأ بيها (مهم لو هتعرض المشروع كشغلك)
1. غيّر الألوان واللوجو والنصوص.
2. أضف حقل "تاريخ الميلاد" أو "نوع الكشف" للحجز (migration + فورم + controller).
3. ابعت رسالة واتساب/إيميل للمريض عند التأكيد.
4. أضف صفحة "تقويم" أسبوعي في الأدمن.
5. اكتب اختبارات جديدة في `tests/Feature/BookingTest.php`.
