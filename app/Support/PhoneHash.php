<?php

namespace App\Support;

use App\Http\Controllers\Auth\RegisterController;

/**
 * بصمة بحث للموبايل: الموبايل نفسه متشفّر في قاعدة البيانات،
 * فمينفعش نعمل عليه LIKE. بنخزّن HMAC من الرقم (بعد توحيد صيغته)
 * عشان نقدر نبحث بالرقم الكامل بدون ما نفك التشفير.
 * مبني على APP_KEY: لو المفتاح اتغيّر لازم تتعاد كتابة البصمات.
 */
class PhoneHash
{
    public static function hash(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        return hash_hmac('sha256', RegisterController::normalizePhone($phone), (string) config('app.key'));
    }
}
