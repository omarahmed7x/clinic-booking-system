<?php

namespace App\Providers;

use App\Contracts\MessageProvider;
use App\Models\Appointment;
use App\Models\Setting;
use App\Policies\AppointmentPolicy;
use App\Policies\PrescriptionPolicy;
use App\Services\Messaging\LogMessageProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // مزوّد الرسائل: الافتراضي والوحيد حاليًا log (تسجيل بس، مفيش إرسال حقيقي).
        // مزوّد SMS/واتساب حقيقي يتضاف هنا ويتفعّل بـ MESSAGE_PROVIDER في .env
        $this->app->bind(MessageProvider::class, fn () => new LogMessageProvider);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // السياسات: الحجز عبر AppointmentPolicy، والروشتة عبر PrescriptionPolicy بأسماء صريحة
        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::define('prescription.view', [PrescriptionPolicy::class, 'view']);
        Gate::define('prescription.write', [PrescriptionPolicy::class, 'write']);
        // اكتشاف N+1 أثناء التطوير والاختبار (في الإنتاج مفيش استثناءات)
        Model::preventLazyLoading(! $this->app->isProduction());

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
