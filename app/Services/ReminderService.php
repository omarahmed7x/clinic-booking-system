<?php

namespace App\Services;

use App\Contracts\MessageProvider;
use App\Models\Appointment;
use App\Models\Setting;
use App\Services\Messaging\EmailChannel;
use App\Support\Audit;
use App\Support\WhatsApp;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Reminding of confirmed appointments a number of hours before the appointment, from the settings (24 by default).
 * Sending goes through the current message provider (log by default, which records only and does not really send),
 * with the reminder template from the settings. Every appointment is reminded once only (reminder_sent_at).
 */
class ReminderService
{
    /** Send a reminder for a confirmed appointment when none was sent before. Returns true when it was really sent now. */
    public static function send(Appointment $a): bool
    {
        if ($a->reminder_sent_at || $a->status !== Appointment::CONFIRMED) {
            return false;
        }
        // Real channels only: the patient's email (SMTP) and/or a message provider other than log
        $viaEmail = EmailChannel::available() && filled($a->patient_email) && EmailChannel::reminder($a);
        $provider = app(MessageProvider::class);
        $viaProvider = $provider->driver() !== 'log' && $provider->send($a->patient_phone, WhatsApp::reminderMessage($a));
        $sent = $viaEmail || $viaProvider;

        // No real channel means the appointment is not marked as sent, so its reminder is not lost once a channel is set up.
        // The skip is logged once a day per appointment (without filling the activity log).
        if (! $sent) {
            $flag = 'reminder-skip-'.$a->id.'-'.now()->toDateString();
            if (! cache()->has($flag)) {
                cache()->put($flag, 1, now()->endOfDay());
                Audit::log('reminder.skipped_no_provider', $a, null, $a->code);
            }

            return false;
        }

        $a->forceFill(['reminder_sent_at' => now()])->save();
        Audit::log('reminder.sent', $a, null, $a->code);

        return $sent;
    }

    /** Is the appointment inside the reminder window now? (between now and now plus the number of hours) */
    public static function inWindow(Appointment $a): bool
    {
        $hours = max(1, (int) Setting::get('reminder_hours_before', '24'));
        $startsAt = self::startsAt($a);

        return $startsAt->isFuture() && $startsAt->lte(now()->addHours($hours));
    }

    /** The confirmed appointments due for a reminder (inside the window and not sent yet) */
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
