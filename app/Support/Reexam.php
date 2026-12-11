<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Re-examination rules (v53): a validity period, the earlier examination has to be recorded as done,
 * and the earlier appointment has to belong to the same patient (by account or by the same mobile),
 * and the re-examination can be tied to the doctor who did the first examination, according to the clinic's policy.
 */
class Reexam
{
    /** The validity period in days (0 means switched off) */
    public static function validityDays(): int
    {
        return max(0, min(365, (int) Setting::get('reexam_validity_days', '14')));
    }

    /** Does the re-examination go to the same doctor who did the examination? */
    public static function linksPreviousDoctor(): bool
    {
        return (string) Setting::get('reexam_link_previous_doctor', '1') === '1';
    }

    /** Does the earlier examination have to be completed (recorded as done)? */
    public static function requiresCompleted(): bool
    {
        return (string) Setting::get('reexam_require_completed', '1') === '1';
    }

    public static function enabled(): bool
    {
        return self::validityDays() > 0 && (string) Setting::get('reexam_enabled', '1') === '1';
    }

    /**
     * Checking the earlier booking code. Returns ['ok'=>bool, 'appointment'=>?Appointment, 'reason'=>string]
     */
    public static function lookup(string $code, ?User $user, string $phone): array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            return ['ok' => false, 'appointment' => null, 'reason' => 'اكتب كود الحجز السابق عشان نتحقق من إعادة الكشف.'];
        }
        if (! self::enabled()) {
            return ['ok' => false, 'appointment' => null, 'reason' => 'إعادة الكشف مش مفعّلة في العيادة دلوقتي. اختار خدمة تانية أو كلّم العيادة.'];
        }

        $previous = Appointment::with('doctor')->where('code', $code)->first();
        if (! $previous) {
            return ['ok' => false, 'appointment' => null, 'reason' => 'مفيش حجز بالكود ده. راجع الكود اللي في رسالة التأكيد.'];
        }

        // The appointment has to belong to the same patient: by their account or by the same mobile number
        $sameUser = $user && (int) $previous->user_id === (int) $user->id;
        $samePhone = $phone !== '' && $previous->patient_phone_hmac === PhoneHash::hash($phone);
        if (! $sameUser && ! $samePhone) {
            return ['ok' => false, 'appointment' => null, 'reason' => 'الكود ده مش مربوط بحجزك. استخدم كود الكشف السابق بتاعك أنت.'];
        }

        if ($previous->status === Appointment::CANCELLED || $previous->status === Appointment::REJECTED) {
            return ['ok' => false, 'appointment' => null, 'reason' => 'الحجز السابق ده ملغي، فمينفعش يبقى أساس لإعادة كشف.'];
        }
        if (self::requiresCompleted() && $previous->status !== Appointment::COMPLETED) {
            return ['ok' => false, 'appointment' => null, 'reason' => 'إعادة الكشف بتتاح بعد ما الكشف السابق يتم («تم الكشف»).'];
        }

        $day = Carbon::parse($previous->date)->startOfDay();
        if ($day->isFuture()) {
            return ['ok' => false, 'appointment' => null, 'reason' => 'الكشف السابق ده لسه مجاش. الإعادة بتتاح بعد الكشف.'];
        }

        // The validity is counted from the date the examination was completed, not from the booking date
        $done = $previous->completedAt() ?: $day;
        $days = self::validityDays();
        $lastDay = $done->copy()->startOfDay()->addDays($days);
        if (Carbon::today()->gt($lastDay)) {
            return ['ok' => false, 'appointment' => null, 'reason' => "انتهت صلاحية إعادة الكشف (الصلاحية {$days} يوم من إتمام الكشف بتاريخ {$done->toDateString()}). احجز كشف جديد."];
        }

        return ['ok' => true, 'appointment' => $previous, 'reason' => ''];
    }

    /** The same check, but it throws a ValidationException with an Arabic message */
    public static function require(string $code, ?User $user, string $phone): Appointment
    {
        $result = self::lookup($code, $user, $phone);
        if (! $result['ok']) {
            throw ValidationException::withMessages(['previous_code' => $result['reason']]);
        }

        return $result['appointment'];
    }
}
