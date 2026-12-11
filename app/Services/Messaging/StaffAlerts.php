<?php

namespace App\Services\Messaging;

use App\Jobs\SendStaffTelegram;
use App\Models\Appointment;
use Illuminate\Support\Facades\Log;

/** External staff alerts (Telegram). They are sent only when the token and the chat id are set. */
class StaffAlerts
{
    public static function newBooking(Appointment $a): void
    {
        if (! TelegramMessageProvider::configured()) {
            return;
        }
        try {
            $a->loadMissing('doctor');
            // Privacy: no patient name, mobile or notes, only the appointment details and the code
            SendStaffTelegram::dispatch("حجز جديد ({$a->code})\nمع {$a->doctor->name}\nيوم {$a->date_label} الساعة {$a->time_label}");
        } catch (\Throwable $e) {
            Log::warning('staff alert failed: '.class_basename($e));
        }
    }
}
