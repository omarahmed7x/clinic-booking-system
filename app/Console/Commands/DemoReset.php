<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/** Resets the demo data. It refuses to run unless DEMO_MODE is on (protection against wiping a real clinic). */
class DemoReset extends Command
{
    protected $signature = 'clinic:demo-reset';

    protected $description = 'يرجّع بيانات العرض التجريبي (DEMO_MODE=true بس)';

    public function handle(): int
    {
        if (! config('clinic.demo')) {
            $this->error('DEMO_MODE مش مفعّل: الأمر ده بيمسح كل البيانات فمش هنفّذه.');

            return self::FAILURE;
        }
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
        $this->info('اتصفّرت بيانات العرض.');

        return self::SUCCESS;
    }
}
