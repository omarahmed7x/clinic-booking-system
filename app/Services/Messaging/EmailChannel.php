<?php

namespace App\Services\Messaging;

use App\Mail\BookingConfirmationMail;
use App\Mail\OtpMail;
use App\Mail\ReminderMail;
use App\Models\Appointment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * قناة الإيميل (SMTP عبر إعدادات MAIL_* في .env). متاحة بس لو الـ mailer حقيقي،
 * يعني مش log ولا array. أي مزوّد SMTP مجاني بيشتغل (Gmail App Password، Brevo، Mailtrap للتجربة...).
 * الإرسال بيتحط في الـ queue عشان طلب الحجز ما يستناش السيرفر.
 */
class EmailChannel
{
    public static function available(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null, ''], true);
    }

    public static function confirmation(Appointment $a): bool
    {
        return self::dispatch($a->patient_email, fn () => new BookingConfirmationMail($a));
    }

    public static function reminder(Appointment $a): bool
    {
        return self::dispatch($a->patient_email, fn () => new ReminderMail($a));
    }

    public static function otp(string $email, string $code, int $minutes): bool
    {
        return self::dispatch($email, fn () => new OtpMail($code, $minutes));
    }

    private static function dispatch(?string $to, \Closure $mailable): bool
    {
        if (! self::available() || blank($to)) {
            return false;
        }
        try {
            Mail::to($to)->send($mailable());

            return true;
        } catch (\Throwable $e) {
            // من غير عنوان الإيميل في اللوج (خصوصية)
            Log::warning('email send failed: '.class_basename($e));

            return false;
        }
    }
}
