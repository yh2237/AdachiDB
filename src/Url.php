<?php

declare(strict_types=1);

namespace AdachiDB;

final class Url
{
    private const TWITTER_EPOCH_MS = 1288834974657;
    private const JST_OFFSET_SEC = 9 * 3600;

    public static function normalize(string $url): string
    {
        $trimmed = trim($url);
        $modified = str_ireplace('twitter.com', 'x.com', $trimmed);
        $parts = parse_url($modified);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new \InvalidArgumentException('Invalid URL format');
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '';

        return "{$scheme}://{$host}{$path}";
    }

    public static function isAdachiPostUrl(string $url, string $handle = 'adachirei0'): bool
    {
        $quoted = preg_quote($handle, '/');
        return (bool) preg_match("/^https:\/\/(x\.com|twitter\.com)\/{$quoted}\/status\/\d+$/i", $url);
    }

    public static function extractTweetId(string $url): ?string
    {
        if (preg_match('/\/status\/(\d+)/', $url, $matches) === 1) {
            return $matches[1];
        }
        return null;
    }

    public static function snowflakeToJst(string $tweetId): string
    {
        if (!ctype_digit($tweetId)) {
            throw new \InvalidArgumentException("Invalid snowflake ID: {$tweetId}");
        }
        $timestampMs = ((int) $tweetId >> 22) + self::TWITTER_EPOCH_MS;
        $timestampSec = intdiv($timestampMs, 1000);
        return gmdate('Y-m-d H:i:s', $timestampSec + self::JST_OFFSET_SEC);
    }

    public static function unixToJst(int $unixTimestamp): string
    {
        return gmdate('Y-m-d H:i:s', $unixTimestamp + self::JST_OFFSET_SEC);
    }

    public static function jstToUnix(string $jstDateTime): ?int
    {
        $ts = strtotime($jstDateTime . ' +09:00');
        return $ts === false ? null : $ts;
    }

    public static function isTruthy(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }
        return in_array(strtolower(trim($value)), ['1', 'true', 'yes', 'on'], true);
    }
}
