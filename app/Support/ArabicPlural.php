<?php

namespace App\Support;

/**
 * صيغ العدد بالعربي — عشان العدادات تتقرا صح:
 * ١ = «حجز واحد»، ٢ = «حجزان»، ٣-١٠ = «حجوزات»، ١١-٩٩ = «حجزًا»، ١٠٠+ = «حجز».
 */
final class ArabicPlural
{
    public static function bookings(int $n): string
    {
        if ($n === 1) {
            return 'حجز واحد';
        }

        if ($n === 2) {
            return 'حجزان';
        }

        if ($n >= 3 && $n <= 10) {
            return $n.' حجوزات';
        }

        if ($n >= 11 && $n <= 99) {
            return $n.' حجزًا';
        }

        return $n.' حجز';
    }
}
