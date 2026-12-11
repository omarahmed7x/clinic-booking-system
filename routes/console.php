<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// Reminders for confirmed appointments (window adjustable in settings, 24 hours ahead by default)
Schedule::command('clinic:send-reminders')->everyFifteenMinutes()->withoutOverlapping();
// Daily backup plus pruning of old ones by the retention period in settings
Schedule::command('clinic:rx-expire')->dailyAt('04:00')->withoutOverlapping();
Schedule::command('clinic:backup --prune')->dailyAt('03:00')->withoutOverlapping();
// Data retention policy: after the backup, and off until the owner enables it
Schedule::command('clinic:retention')->dailyAt('03:30')->withoutOverlapping();
// Queue: driven by the scheduler every minute with no daemon (fits cheap hosting). Email and Telegram are sent from it.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')->everyMinute()->withoutOverlapping();
// Scheduler heartbeat: the system status page reads it to tell you when cron is down
Schedule::call(fn () => Cache::put('scheduler:heartbeat', now()->timestamp, 3600))->everyMinute()->name('heartbeat');

// Demo mode only: daily reset of the sample data
if (config('clinic.demo')) {
    Schedule::command('clinic:demo-reset')->dailyAt('02:00')->withoutOverlapping();
}
