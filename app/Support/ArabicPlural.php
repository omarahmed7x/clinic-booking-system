<?php

namespace App\Support;

/**
 * Arabic number forms, so the counters read correctly:
 * 1 takes the singular form, 2 the dual, 3 to 10 the plural, 11 to 99 the accusative singular, and 100 and above the singular.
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
