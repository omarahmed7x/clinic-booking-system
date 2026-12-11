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
        // The message provider: log is the default and currently the only one (it records only, nothing is really sent).
        // A real SMS or WhatsApp provider is added here and switched on with MESSAGE_PROVIDER in .env
        $this->app->bind(MessageProvider::class, fn () => new LogMessageProvider);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Policies: appointments through AppointmentPolicy and prescriptions through PrescriptionPolicy, mapped explicitly
        Gate::policy(Appointment::class, AppointmentPolicy::class);
        Gate::define('prescription.view', [PrescriptionPolicy::class, 'view']);
        Gate::define('prescription.write', [PrescriptionPolicy::class, 'write']);
        // N+1 detection during development and testing (no exceptions in production)
        Model::preventLazyLoading(! $this->app->isProduction());

        // Clinic settings from the settings page override the .env values (when the table exists)
        try {
            if (Schema::hasTable('settings')) {
                foreach (['name', 'phone', 'whatsapp', 'address', 'hours_text', 'tagline'] as $k) {
                    if (filled($v = Setting::all_()['clinic_'.$k] ?? null)) {
                        config(['clinic.'.$k => $v]);
                    }
                }
            }
        } catch (\Throwable) {
            // Before the migrations run
        }
    }
}
