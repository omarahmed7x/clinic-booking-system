<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Setting;

/** Normalising Egyptian mobile numbers and building WhatsApp and call links. */
class WhatsApp
{
    /** The number in the international wa.me form: 20XXXXXXXXXX (it drops the zero, spaces, dashes and +20) */
    public static function number(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        // 0020, +20 or 20 at the start
        $digits = preg_replace('/^(00)?20/', '', $digits);
        // a local zero at the start
        $digits = preg_replace('/^0+/', '', $digits);

        return '20'.$digits;
    }

    /** A link that opens a WhatsApp conversation with a prepared message */
    public static function chatUrl(Appointment $a, ?string $message = null): string
    {
        if (Appointment::viewerIsDoctor()) {
            return '#';
        }
        $message ??= self::defaultMessage($a);

        return 'https://wa.me/'.self::number($a->patient_phone).'?text='.rawurlencode($message);
    }

    public static function defaultMessage(Appointment $a): string
    {
        $clinic = Setting::get('clinic_name', config('clinic.name'));

        return "أهلًا {$a->patient_name}، معاك {$clinic}. بخصوص حجزك رقم {$a->code} يوم {$a->date_label} الساعة {$a->time_label}.";
    }

    /** The booking confirmation message, which the staff member sends themselves from WhatsApp (there is no automated sending) */
    public static function confirmMessage(Appointment $a): string
    {
        $clinic = Setting::get('clinic_name', config('clinic.name'));

        return "أهلًا {$a->patient_name}، معاك {$clinic}. حجزك رقم {$a->code} مع {$a->doctor->name} يوم {$a->date_label} الساعة {$a->time_label} اتأكد ✅ نستناك في الميعاد، ولو عايز تغيّره رد علينا هنا.";
    }

    /** The reminder message (a template editable from the settings, with placeholders for the name, doctor, day, time and code) */
    public static function reminderMessage(Appointment $a): string
    {
        $template = (string) Setting::get('reminder_template', '');
        if ($template === '') {
            return self::defaultMessage($a);
        }

        return strtr($template, [
            '{اسم}' => $a->patient_name,
            '{دكتور}' => $a->doctor->name,
            '{يوم}' => $a->date_label,
            '{ساعة}' => $a->time_label,
            '{كود}' => $a->code,
        ]);
    }

    /** A tel: call link in international form */
    public static function telUrl(?string $phone): string
    {
        if (Appointment::viewerIsDoctor() || ! filled($phone)) {
            return '#';
        }

        return 'tel:+'.self::number($phone);
    }
}
