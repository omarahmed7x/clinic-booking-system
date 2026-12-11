<?php

namespace App\Support;

use App\Contracts\MessageProvider;
use App\Models\Setting;
use App\Services\Messaging\EmailChannel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * OTP for confirming a guest's mobile at booking time (when the feature is on in the settings).
 * - The code is 6 digits, stored as a hash in the cache for 10 minutes (never in plain text).
 * - Sending goes through the current message provider (log by default, which does not really send).
 * - Rate limits on sending per number and per IP, plus a limit on guessing attempts.
 */
class Otp
{
    public const TTL_MINUTES = 10;

    public const MAX_VERIFY_ATTEMPTS = 5;

    public const MAX_SENDS_PER_PHONE = 3; // in 10 minutes

    public const MAX_SENDS_PER_IP = 10; // per hour

    public static function enabled(): bool
    {
        return Setting::get('booking_otp_enabled', '0') === '1';
    }

    /**
     * The channel that delivers the code: phone when there is a real message provider, email when email (SMTP) is set up,
     * and null when there is no real channel (the code is only written to the log).
     */
    public static function channel(): ?string
    {
        if (app(MessageProvider::class)->driver() !== 'log') {
            return 'phone';
        }

        return EmailChannel::available() ? 'email' : null;
    }

    /** Is a new code allowed to be sent to this number or IP? */
    public static function sendAllowed(string $phone, string $ip): bool
    {
        return ! RateLimiter::tooManyAttempts('otp-phone:'.sha1($phone), self::MAX_SENDS_PER_PHONE)
            && ! RateLimiter::tooManyAttempts('otp-ip:'.sha1($ip), self::MAX_SENDS_PER_IP);
    }

    /** Creating a new code and sending it through the provider. It returns the token stored in the session. */
    public static function issue(array $payload, string $phone, string $ip, ?string $email = null): string
    {
        RateLimiter::hit('otp-phone:'.sha1($phone), self::TTL_MINUTES * 60);
        RateLimiter::hit('otp-ip:'.sha1($ip), 3600);

        $token = Str::random(40);
        $code = (string) random_int(100000, 999999);
        Cache::put('booking-otp:'.$token, [
            'payload' => encrypt($payload),
            'code_hash' => hash('sha256', $code.'|'.$token),
            'attempts' => 0,
            'phone' => $phone,
        ], now()->addMinutes(self::TTL_MINUTES));

        $clinic = Setting::get('clinic_name', config('clinic.name', 'العيادة'));
        $viaEmail = self::channel() === 'email' && filled($email);
        if (! $viaEmail || ! EmailChannel::otp((string) $email, $code, self::TTL_MINUTES)) {
            app(MessageProvider::class)->send($phone, "كود تأكيد حجزك في {$clinic}: {$code} (صالح ".self::TTL_MINUTES.' دقائق)');
        }
        Audit::log('otp.sent', null, null, '***'.substr($phone, -4));

        return $token;
    }

    public static function entry(string $token): ?array
    {
        $e = Cache::get('booking-otp:'.$token);

        return is_array($e) ? $e : null;
    }

    /** Checking the code (without clearing the data; clearing happens when the booking succeeds) */
    public static function verify(string $token, string $code): bool
    {
        $key = 'booking-otp:'.$token;
        $entry = Cache::get($key);
        if (! is_array($entry)) {
            return false;
        }
        if (($entry['attempts'] ?? 0) >= self::MAX_VERIFY_ATTEMPTS) {
            Cache::forget($key);

            return false;
        }
        $entry['attempts'] = ($entry['attempts'] ?? 0) + 1;
        Cache::put($key, $entry, now()->addMinutes(self::TTL_MINUTES));

        return hash_equals($entry['code_hash'], hash('sha256', $code.'|'.$token));
    }

    /** Taking out the booking data and clearing the code (single use only) */
    public static function pullPayload(string $token): ?array
    {
        $entry = self::entry($token);
        if (! $entry) {
            return null;
        }
        Cache::forget('booking-otp:'.$token);
        try {
            return decrypt($entry['payload']);
        } catch (\Throwable) {
            return null;
        }
    }
}
