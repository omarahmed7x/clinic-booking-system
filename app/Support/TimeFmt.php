<?php

namespace App\Support;

use App\Models\Setting;

/** صيغة الوقت في كل الموقع: 12 ساعة (افتراضي) أو 24 ساعة — إعداد واحد للمالك */
class TimeFmt
{
    public static function is24(): bool
    {
        return Setting::get('time_format', '12') === '24';
    }

    /** '14:30' => '2:30 م' أو '14:30' حسب الإعداد */
    public static function display(?string $time): string
    {
        if (! $time) {
            return '';
        }
        $time = substr($time, 0, 5);
        if (self::is24()) {
            return $time;
        }
        [$h, $m] = array_map('intval', explode(':', $time));
        $suffix = $h >= 12 ? 'م' : 'ص';
        $h12 = $h % 12 === 0 ? 12 : $h % 12;

        return sprintf('%d:%02d %s', $h12, $m, $suffix);
    }

    /** للساعات في الجداول: من - لـ */
    public static function range(?string $from, ?string $to): string
    {
        return self::display($from).' - '.self::display($to);
    }
}
