<?php

namespace App\Services\Messaging;

use App\Jobs\SendStaffTelegram;
use App\Models\Appointment;
use Illuminate\Support\Facades\Log;

/** تنبيهات الموظفين الخارجية (Telegram). بتتبعت بس لو التوكن وChat ID متظبطين. */
class StaffAlerts
{
    public static function newBooking(Appointment $a): void
    {
        if (! TelegramMessageProvider::configured()) {
            return;
        }
        try {
            $a->loadMissing('doctor');
            // خصوصية: مفيش اسم مريض ولا موبايل ولا ملاحظات، بس تفاصيل الميعاد والكود
            SendStaffTelegram::dispatch("حجز جديد ({$a->code})\nمع {$a->doctor->name}\nيوم {$a->date_label} الساعة {$a->time_label}");
        } catch (\Throwable $e) {
            Log::warning('staff alert failed: '.class_basename($e));
        }
    }
}
