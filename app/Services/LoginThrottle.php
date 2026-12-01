<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * حماية تسجيل الدخول من التخمين (brute force):
 * بعد 5 محاولات غلط لنفس الحساب من نفس الجهاز، القفل 15 دقيقة
 * وبيظهر للمستخدم رسالة "استنى X دقيقة". النجاح بيصفّر العداد.
 */
class LoginThrottle
{
    public const MAX_ATTEMPTS = 5;

    public const LOCK_MINUTES = 15;

    private function attemptsKey(string $scope, string $identifier): string
    {
        return 'login_attempts:'.$this->fingerprint($scope, $identifier);
    }

    private function lockKey(string $scope, string $identifier): string
    {
        return 'login_lock:'.$this->fingerprint($scope, $identifier);
    }

    private function fingerprint(string $scope, string $identifier): string
    {
        return sha1($scope.'|'.mb_strtolower(trim($identifier)));
    }

    /** ثواني القفل المتبقية، أو null لو مفيش قفل */
    public function lockedFor(string $scope, string $identifier): ?int
    {
        $until = Cache::get($this->lockKey($scope, $identifier));
        if (! $until) {
            return null;
        }
        $remaining = $until - time();

        return $remaining > 0 ? $remaining : null;
    }

    /** رسالة جاهزة بالدقايق المتبقية */
    public static function lockedMessage(int $seconds): string
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return "محاولات دخول كتير غلط. استنى {$minutes} دقيقة وجرب تاني.";
    }

    /** سجّل محاولة غلط وارجع ثواني القفل لو وصلنا للحد */
    public function hit(string $scope, string $identifier): ?int
    {
        $key = $this->attemptsKey($scope, $identifier);
        $attempts = (int) Cache::get($key, 0) + 1;
        Cache::put($key, $attempts, now()->addMinutes(self::LOCK_MINUTES));

        if ($attempts >= self::MAX_ATTEMPTS) {
            Cache::put($this->lockKey($scope, $identifier), time() + self::LOCK_MINUTES * 60, now()->addMinutes(self::LOCK_MINUTES));
            Cache::forget($key);

            return self::LOCK_MINUTES * 60;
        }

        return null;
    }

    public function clear(string $scope, string $identifier): void
    {
        Cache::forget($this->attemptsKey($scope, $identifier));
        Cache::forget($this->lockKey($scope, $identifier));
    }
}
