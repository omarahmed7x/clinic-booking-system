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

    /** قيمة الكشف: سعر الخدمة إن وجدت، وإلا كشف الدكتور. */
    public static function amountOf(Appointment $a): float
    {
        // «كشف جديد» سعره لكل دكتور، وأي خدمة تانية سعرها واحد من الإعدادات
        $service = $a->service;
        if ($service && ! $service->isCheckup() && (float) $service->price > 0) {
            return (float) $service->price;
        }

        return (float) ($a->doctor->fee ?? 0);
    }

    /** @return array{clinic: float, doctor: float} */
    public static function split(float $amount, int $percent): array
    {
        $clinic = round($amount * ($percent / 100), 2);

        return ['clinic' => $clinic, 'doctor' => round($amount - $clinic, 2)];
    }
}
