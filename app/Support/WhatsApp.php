<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Setting;

/** تطبيع أرقام الموبايل المصرية وبناء روابط واتساب واتصال. */
class WhatsApp
{
    /** رقم بصيغة wa.me الدولية: 20XXXXXXXXXX (يشيل الصفر والمسافات والشرطات و+20) */
    public static function number(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);
        // 0020 / +20 / 20 في الأول
        $digits = preg_replace('/^(00)?20/', '', $digits);
        // صفر محلي في الأول
        $digits = preg_replace('/^0+/', '', $digits);

        return '20'.$digits;
    }

    /** رابط فتح محادثة واتساب مع رسالة جاهزة */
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

    /** رسالة تأكيد الحجز — بيبعتها الموظف بنفسه من واتساب (مفيش إرسال تلقائي) */
    public static function confirmMessage(Appointment $a): string
    {
        $clinic = Setting::get('clinic_name', config('clinic.name'));

        return "أهلًا {$a->patient_name}، معاك {$clinic}. حجزك رقم {$a->code} مع {$a->doctor->name} يوم {$a->date_label} الساعة {$a->time_label} اتأكد ✅ نستناك في الميعاد، ولو عايز تغيّره رد علينا هنا.";
    }

    /** رسالة تذكير (قالب قابل للتعديل من الإعدادات، مع بدائل {اسم} {دكتور} {يوم} {ساعة} {كود}) */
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

    /** رابط اتصال tel: بصيغة دولية */
    public static function telUrl(?string $phone): string
    {
        if (Appointment::viewerIsDoctor() || ! filled($phone)) {
            return '#';
        }

        return 'tel:+'.self::number($phone);
    }
}
