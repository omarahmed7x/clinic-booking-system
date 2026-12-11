<?php

namespace App\Services\Messaging;

use App\Mail\BookingConfirmationMail;
use App\Mail\OtpMail;
use App\Mail\ReminderMail;
use App\Models\Appointment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * The email channel (SMTP through the MAIL_* settings in .env). Available only when the mailer is real,
 * meaning not log and not array. Any free SMTP provider works (a Gmail app password, Brevo, Mailtrap for testing...).
 * Sending is put on the queue so the booking request does not wait on the mail server.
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
            // Without the email address in the log (privacy)
            Log::warning('email send failed: '.class_basename($e));

            return false;
        }
    }
}
