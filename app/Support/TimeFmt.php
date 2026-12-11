<?php

namespace App\Support;

use App\Models\Setting;

/** The time format across the site: 12 hours (the default) or 24 hours, a single owner setting */
class TimeFmt
{
    public static function is24(): bool
    {
        return Setting::get('time_format', '12') === '24';
    }

    /** '14:30' becomes the 12-hour form with the Arabic am/pm marker, or stays '14:30', depending on the setting */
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

    /** For hours in tables: from and to */
    public static function range(?string $from, ?string $to): string
    {
        return self::display($from).' - '.self::display($to);
    }
}
