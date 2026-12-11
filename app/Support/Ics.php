<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Setting;

/** A calendar file (.ics) for the appointment, with no personal patient data: only the clinic name, the doctor and the code. */
class Ics
{
    public static function forAppointment(Appointment $a): string
    {
        $tz = config('app.timezone', 'Africa/Cairo');
        $day = $a->date->format('Ymd');
        $start = $day.'T'.str_replace(':', '', substr((string) $a->start_time, 0, 5)).'00';
        $end = $day.'T'.str_replace(':', '', substr((string) $a->end_time, 0, 5)).'00';
        $clinic = Setting::get('clinic_name', config('clinic.name'));
        $summary = self::esc("ميعاد في {$clinic} مع {$a->doctor->name}");
        $desc = self::esc("كود الحجز: {$a->code}");
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Clinic Booking//AR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:'.$a->code.'@clinic-booking',
            'DTSTAMP:'.gmdate('Ymd\THis\Z'),
            "DTSTART;TZID={$tz}:{$start}",
            "DTEND;TZID={$tz}:{$end}",
            'SUMMARY:'.$summary,
            'DESCRIPTION:'.$desc,
            'BEGIN:VALARM', 'TRIGGER:-PT2H', 'ACTION:DISPLAY', 'DESCRIPTION:'.$summary, 'END:VALARM',
            'END:VEVENT', 'END:VCALENDAR',
        ];

        return implode("\r\n", $lines)."\r\n";
    }

    private static function esc(string $s): string
    {
        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\,', '\n'], $s);
    }
}
