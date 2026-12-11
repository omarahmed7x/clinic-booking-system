<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Setting;

/**
 * The clinic's share of the examination value: a general default in the settings (30%), and it can be set per doctor.
 * The value counted is the service price when the appointment has a service, otherwise the doctor's examination fee.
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
     * The examination value on an appointment is the price agreed at booking time itself (amount_due).
     * Changing a doctor's or a service's price afterwards must not change the reports of past months.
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
