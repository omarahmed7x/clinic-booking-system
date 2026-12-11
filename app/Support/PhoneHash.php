<?php

namespace App\Support;

use App\Http\Controllers\Auth\RegisterController;

/**
 * A search fingerprint for the mobile: the mobile itself is encrypted in the database,
 * so it cannot be matched with LIKE. An HMAC of the number is stored (after normalising its form)
 * so a full number can be searched without decrypting anything.
 * It is derived from APP_KEY: if the key changes, the fingerprints have to be rewritten.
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
