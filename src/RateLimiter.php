<?php

declare(strict_types=1);

namespace AdachiDB;

final class RateLimiter
{
    /** @var array<string, array{count: int, expires: int}> */
    private static array $memoryStore = [];

    public static function check(string $bucket, int $limit, int $windowSeconds, string $clientIp): array
    {
        if ($limit <= 0 || $windowSeconds <= 0) {
            return ['allowed' => true, 'headers' => []];
        }

        $now = time();
        $windowStart = intdiv($now, $windowSeconds) * $windowSeconds;
        $resetIn = ($windowStart + $windowSeconds) - $now;
        $key = "rl:{$bucket}:{$clientIp}:{$windowStart}";

        if (function_exists('apcu_enabled') && apcu_enabled()) {
            $added = apcu_add($key, 1, $windowSeconds + 1);
            if ($added) {
                $count = 1;
            } else {
                $inc = apcu_inc($key, 1, $success);
                $count = $success && is_int($inc) ? $inc : 1;
            }
        } else {
            // In-process memory fallback for worker mode without APCu
            if (count(self::$memoryStore) > 2000) {
                foreach (self::$memoryStore as $k => $entry) {
                    if ($entry['expires'] <= $now) {
                        unset(self::$memoryStore[$k]);
                    }
                }
            }
            $entry = self::$memoryStore[$key] ?? null;
            if ($entry === null || $entry['expires'] <= $now) {
                $count = 1;
                self::$memoryStore[$key] = ['count' => 1, 'expires' => $windowStart + $windowSeconds + 1];
            } else {
                $count = $entry['count'] + 1;
                self::$memoryStore[$key]['count'] = $count;
            }
        }

        $remaining = max(0, $limit - $count);
        $headers = [
            'RateLimit-Limit' => (string) $limit,
            'RateLimit-Remaining' => (string) $remaining,
            'RateLimit-Reset' => (string) max(1, $resetIn),
        ];

        return [
            'allowed' => $count <= $limit,
            'headers' => $headers,
        ];
    }

    public static function resolveClientIp(): string
    {
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if (is_string($forwarded) && $forwarded !== '') {
            $parts = explode(',', $forwarded);
            $ip = trim($parts[0]);
            if ($ip !== '') {
                return $ip;
            }
        }
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
