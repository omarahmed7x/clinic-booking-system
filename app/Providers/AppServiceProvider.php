<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // إعدادات العيادة من صفحة الإعدادات بتغلب قيم .env (لو الجدول موجود)
        try {
            if (Schema::hasTable('settings')) {
                foreach (['name', 'phone', 'whatsapp', 'address', 'hours_text', 'tagline'] as $k) {
                    if (filled($v = Setting::all_()['clinic_'.$k] ?? null)) {
                        config(['clinic.'.$k => $v]);
                    }
                }
            }
        } catch (\Throwable) {
            // قبل تشغيل الـ migrations
        }
    }
}
