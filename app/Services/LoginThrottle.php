<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * Protecting sign-in against brute force:
 * after 5 wrong attempts for the same account from the same device it locks temporarily, and the lock grows
 * (a minute, then 5, then 15, then 30, then an hour). There is no permanent lock. The user sees a wait X minutes message. A success resets the counter.
 */
class LoginThrottle
{
    public const MAX_ATTEMPTS = 5;

    /** The lock duration in seconds grows each time: a minute, 5, 15, 30, an hour (and the counter resets after 24 hours without a lock) */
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

    /** The remaining lock seconds, or null when there is no lock */
    public function lockedFor(string $scope, string $identifier): ?int
    {
        $until = Cache::get($this->lockKey($scope, $identifier));
        if (! $until) {
            return null;
        }
        $remaining = $until - time();

        return $remaining > 0 ? $remaining : null;
    }

    /** A ready-made message with the remaining minutes */
    public static function lockedMessage(int $seconds): string
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return "محاولات دخول كتير غلط. استنى {$minutes} دقيقة وجرب تاني.";
    }

    /** Record a wrong attempt and return the lock seconds if the limit was reached */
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
