<?php

declare(strict_types=1);

namespace AdachiDB;

final class Cache
{
    /** @var array<string, array{value: mixed, expires: int}> */
    private static array $memory = [];

    public static function remember(string $key, int $ttlSeconds, callable $loader): mixed
    {
        $now = time();

        if (function_exists('apcu_enabled') && apcu_enabled()) {
            $value = apcu_fetch($key, $hit);
            if ($hit) {
                return $value;
            }
            $value = $loader();
            apcu_store($key, $value, $ttlSeconds);
            return $value;
        }

        $entry = self::$memory[$key] ?? null;
        if ($entry !== null && $entry['expires'] > $now) {
            return $entry['value'];
        }

        $value = $loader();
        self::$memory[$key] = ['value' => $value, 'expires' => $now + $ttlSeconds];
        return $value;
    }

    public static function forget(string ...$keys): void
    {
        $useApcu = function_exists('apcu_enabled') && apcu_enabled();
        foreach ($keys as $key) {
            unset(self::$memory[$key]);
            if ($useApcu) {
                apcu_delete($key);
            }
        }
    }
}
