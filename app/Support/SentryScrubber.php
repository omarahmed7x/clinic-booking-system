<?php

namespace App\Support;

/**
 * Scrubbing error events before they are sent to any external service (Sentry, for example): it removes any patient data.
 * Sentry itself is optional and not installed (it needs an account). The details are in the README.
 */
class SentryScrubber
{
    private const SENSITIVE = ['phone', 'patient', 'email', 'password', 'token', 'code', 'otp', 'note', 'name', 'authorization', 'cookie', 'secret'];

    public static function scrub(array $event): array
    {
        unset($event['user'], $event['request']['cookies'], $event['request']['data'], $event['request']['query_string'], $event['request']['env']);
        if (isset($event['request']['headers'])) {
            $event['request']['headers'] = self::redact($event['request']['headers']);
        }
        if (isset($event['extra'])) {
            $event['extra'] = self::redact($event['extra']);
        }
        if (isset($event['contexts'])) {
            $event['contexts'] = self::redact($event['contexts']);
        }

        return $event;
    }

    private static function redact(array $data): array
    {
        foreach ($data as $k => $v) {
            if (is_string($k) && self::isSensitive($k)) {
                $data[$k] = '[محجوب]';
            } elseif (is_array($v)) {
                $data[$k] = self::redact($v);
            }
        }

        return $data;
    }

    private static function isSensitive(string $key): bool
    {
        $key = strtolower($key);
        foreach (self::SENSITIVE as $s) {
            if (str_contains($key, $s)) {
                return true;
            }
        }

        return false;
    }
}
