<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Setting;

/**
 * نسبة العيادة من قيمة الكشف: افتراضي عام في الإعدادات (30%)، وممكن تتحدد لكل دكتور.
 * القيمة اللي بتتحسب هي سعر الخدمة لو الحجز عليه خدمة، وإلا كشف الدكتور.
 */
class Revenue
{
    public const DEFAULT_PERCENT = 30;

    public static function defaultPercent(): int
    {
        $v = (int) Setting::get('clinic_share_percent', (string) self::DEFAULT_PERCENT);

        return max(0, min(100, $v));
    }

    public static function percentFor(?Doctor $doctor): int
    {
        $own = $doctor?->clinic_percent;

        return $own === null ? self::defaultPercent() : max(0, min(100, (int) $own));
    }

    /**
     * قيمة الكشف على الحجز = السعر المتفق عليه وقت الحجز نفسه (amount_due).
     * تغيير سعر الدكتور أو الخدمة بعد كده مينفعش يغيّر تقارير شهور قديمة.
     */
    public static function amountOf(Appointment $a): float
    {
        return (float) $a->amount_due;
    }

    /** @return array{clinic: float, doctor: float} */
    public static function split(float $amount, int $percent): array
    {
        $clinic = round($amount * ($percent / 100), 2);

        return ['clinic' => $clinic, 'doctor' => round($amount - $clinic, 2)];
    }
}
