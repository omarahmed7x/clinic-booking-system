<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// تذكير المواعيد المؤكدة (نافذة قابلة للتعديل من الإعدادات، الافتراضي قبل 24 ساعة)
Schedule::command('clinic:send-reminders')->everyFifteenMinutes()->withoutOverlapping();
// نسخة احتياطية يومية + تنضيف القديم حسب مدة الاحتفاظ في الإعدادات
Schedule::command('clinic:rx-expire')->dailyAt('04:00')->withoutOverlapping();
Schedule::command('clinic:backup --prune')->dailyAt('03:00')->withoutOverlapping();
// سياسة الاحتفاظ بالبيانات: بعد النسخة الاحتياطية، ومقفولة لحد ما المالك يفعّلها
Schedule::command('clinic:retention')->dailyAt('03:30')->withoutOverlapping();
// الـ queue: بيشتغل من الـ scheduler كل دقيقة من غير daemon (مناسب للاستضافة الرخيصة). الإيميل وTelegram بيتبعتوا منه.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();
// نبضة الـ scheduler: صفحة حالة النظام بتقرأها عشان تقولك لو الـ cron واقف
Schedule::call(fn () => Cache::put('scheduler:heartbeat', now()->timestamp, 3600))->everyMinute()->name('heartbeat');

// وضع العرض بس: تصفير يومي للبيانات التجريبية
if (config('clinic.demo')) {
    Schedule::command('clinic:demo-reset')->dailyAt('02:00')->withoutOverlapping();
}
