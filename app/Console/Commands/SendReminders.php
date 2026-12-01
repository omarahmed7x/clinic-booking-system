<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendReminders extends Command
{
    protected $signature = 'clinic:send-reminders';

    protected $description = 'إرسال تذكيرات المواعيد المؤكدة (بمزوّد الرسائل الحالي — الافتراضي: تسجيل في اللوج بس)';

    public function handle(): int
    {
        $sent = 0;
        foreach (ReminderService::due() as $a) {
            if (ReminderService::send($a)) {
                $sent++;
            }
        }
        $this->info("تم إرسال {$sent} تذكير.");

        return self::SUCCESS;
    }
}
