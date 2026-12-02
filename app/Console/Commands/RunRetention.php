<?php

namespace App\Console\Commands;

use App\Support\Retention;
use Illuminate\Console\Command;

class RunRetention extends Command
{
    protected $signature = 'clinic:retention {--dry-run : عدّ بس من غير حذف أو أرشفة}';

    protected $description = 'تنفيذ سياسة الاحتفاظ بالبيانات (مقفولة افتراضيًا لحد ما المالك يفعّلها)';

    public function handle(): int
    {
        if (! Retention::enabled()) {
            $this->info('سياسة الاحتفاظ مقفولة. مفيش أي حاجة اتلمست.');

            return self::SUCCESS;
        }
        foreach (Retention::run((bool) $this->option('dry-run')) as $type => $n) {
            $this->line("{$type}: {$n}".($this->option('dry-run') ? ' (تجربة بس)' : ''));
        }

        return self::SUCCESS;
    }
}
