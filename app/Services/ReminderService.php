<?php

namespace App\Services;

use App\Contracts\MessageProvider;
use App\Models\Appointment;
use App\Models\Setting;
use App\Support\Audit;
use App\Support\WhatsApp;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * تذكير المواعيد المؤكدة قبل الميعاد بعدد ساعات من الإعدادات (افتراضي 24).
 * الإرسال بمزوّد الرسائل الحالي (الافتراضي log — تسجيل بس، مش إرسال حقيقي)،
 * وبنفس قالب التذكير اللي في الإعدادات. كل حجز بيتفكّر مرة واحدة بس (reminder_sent_at).
 */
class ReminderService
{
    /** ابعت تذكير لحجز مؤكد لو ماتبعتلهوش قبل كده. بيرجع true لو اتبعت دلوقتي. */
    public static function send(Appointment $a): bool
    {
        if ($a->reminder_sent_at || $a->status !== Appointment::CONFIRMED) {
            return false;
        }
        $sent = app(MessageProvider::class)->send($a->patient_phone, WhatsApp::reminderMessage($a));
        if ($sent) {
            $a->forceFill(['reminder_sent_at' => now()])->save();
            Audit::log('reminder.sent', $a, null, $a->code);
        }

        return $sent;
    }

    /** هل الحجز داخل نافذة التذكير دلوقتي؟ (بين دلوقتي ودلوقتي + عدد الساعات) */
    public static function inWindow(Appointment $a): bool
    {
        $hours = max(1, (int) Setting::get('reminder_hours_before', '24'));
        $startsAt = self::startsAt($a);

        return $startsAt->isFuture() && $startsAt->lte(now()->addHours($hours));
    }

    /** الحجوزات المؤكدة المستحقة للتذكير (داخل النافذة ولسه ماتبعتلهاش) */
    public static function due(): Collection
    {
        $limit = now()->addHours(max(1, (int) Setting::get('reminder_hours_before', '24')));

        return Appointment::with('doctor')
            ->where('status', Appointment::CONFIRMED)
            ->whereNull('reminder_sent_at')
            ->whereDate('date', '>=', Carbon::today())
            ->whereDate('date', '<=', $limit->toDateString())
            ->get()
            ->filter(fn ($a) => self::inWindow($a))
            ->values();
    }

    public static function startsAt(Appointment $a): Carbon
    {
        return Carbon::parse($a->date->toDateString().' '.substr((string) $a->start_time, 0, 8));
    }
}
