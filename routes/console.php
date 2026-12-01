<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

// تذكير المواعيد المؤكدة (نافذة قابلة للتعديل من الإعدادات، الافتراضي قبل 24 ساعة)
Schedule::command('clinic:send-reminders')->everyFifteenMinutes()->withoutOverlapping();
// نسخة احتياطية يومية + تنضيف القديم حسب مدة الاحتفاظ في الإعدادات
Schedule::command('clinic:backup --prune')->dailyAt('03:00')->withoutOverlapping();
