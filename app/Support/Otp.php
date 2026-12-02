<?php

namespace App\Support;

use App\Contracts\MessageProvider;
use App\Models\Setting;
use App\Services\Messaging\EmailChannel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * OTP لتأكيد موبايل الزائر وقت الحجز (لما الميزة متفعّلة من الإعدادات).
 * - الكود 6 أرقام، بيتخزن كـ hash في الكاش 10 دقائق (مش نص صريح).
 * - الإرسال عن طريق مزوّد الرسائل الحالي (الافتراضي log — مفيش إرسال حقيقي).
 * - rate limit على الإرسال لكل رقم وكل IP، وحد لمحاولات التخمين.
 */
class Otp
{
    public const TTL_MINUTES = 10;

    public const MAX_VERIFY_ATTEMPTS = 5;

    public const MAX_SENDS_PER_PHONE = 3; // في 10 دقائق

    public const MAX_SENDS_PER_IP = 10; // في الساعة

    public static function enabled(): bool
    {
        return Setting::get('booking_otp_enabled', '0') === '1';
    }

    /**
     * قناة توصيل الكود: phone لو فيه مزوّد رسائل حقيقي، email لو الإيميل (SMTP) متظبط،
     * null لو مفيش أي قناة حقيقية (الكود هيتسجّل في اللوج بس).
     */
    public static function channel(): ?string
    {
        if (app(MessageProvider::class)->driver() !== 'log') {
            return 'phone';
        }

        return EmailChannel::available() ? 'email' : null;
    }

    /** إرسال كود جديد مسموح للرقم/الآي بي ده ولا لأ؟ */
    public static function sendAllowed(string $phone, string $ip): bool
    {
        return ! RateLimiter::tooManyAttempts('otp-phone:'.sha1($phone), self::MAX_SENDS_PER_PHONE)
            && ! RateLimiter::tooManyAttempts('otp-ip:'.sha1($ip), self::MAX_SENDS_PER_IP);
    }

    /** إنشاء كود جديد وإرساله بالمزوّد. بيرجع التوكن اللي بيتخزن في السيشن. */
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

    /** تحقق من الكود (من غير مسح البيانات — المسح بيتم عند نجاح الحجز) */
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

    /** استخراج بيانات الحجز ومسح الكود (استخدام واحد بس) */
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
