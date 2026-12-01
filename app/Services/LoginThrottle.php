<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * حماية تسجيل الدخول من التخمين (brute force):
 * بعد 5 محاولات غلط لنفس الحساب من نفس الجهاز بيتقفل مؤقتًا، ومدة القفل بتزيد تدريجيًا
 * (دقيقة ثم 5 ثم 15 ثم 30 ثم ساعة). مفيش قفل دائم. وبيظهر للمستخدم رسالة "استنى X دقيقة". النجاح بيصفّر العداد.
 */
class LoginThrottle
{
    public const MAX_ATTEMPTS = 5;

    /** مدة القفل بالثواني بتزيد كل مرة: دقيقة، 5، 15، 30، ساعة (والعداد بيتصفّر بعد 24 ساعة من غير قفل) */
    public const LOCK_STEPS = [60, 300, 900, 1800, 3600];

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
        Cache::put($key, $attempts, now()->addMinutes(15));

        if ($attempts >= self::MAX_ATTEMPTS) {
            $countKey = 'login_lockcount:'.$this->fingerprint($scope, $identifier);
            $level = (int) Cache::get($countKey, 0);
            Cache::put($countKey, $level + 1, now()->addDay());
            $seconds = self::LOCK_STEPS[min($level, count(self::LOCK_STEPS) - 1)];
            Cache::put($this->lockKey($scope, $identifier), time() + $seconds, now()->addSeconds($seconds));
            Cache::forget($key);

            return $seconds;
        }

        return null;
    }

    public function clear(string $scope, string $identifier): void
    {
        Cache::forget($this->attemptsKey($scope, $identifier));
        Cache::forget($this->lockKey($scope, $identifier));
        Cache::forget('login_lockcount:'.$this->fingerprint($scope, $identifier));
    }
}
