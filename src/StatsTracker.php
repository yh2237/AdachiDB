<?php

declare(strict_types=1);

namespace AdachiDB;

final class StatsTracker
{
    private const FLUSH_INTERVAL_SECONDS = 5;
    private const FLUSH_BATCH_THRESHOLD = 20;

    /** @var array<string, int> */
    private static array $pending = [];
    private static int $pendingTotal = 0;
    private static int $lastFlushAt = 0;

    public static function track(string $endpoint): void
    {
        if (function_exists('frankenphp_handle_request')) {
            self::$pending[$endpoint] = (self::$pending[$endpoint] ?? 0) + 1;
            self::$pendingTotal++;
            return;
        }

        self::writeBatch([$endpoint => 1]);
    }

    public static function flushIfNeeded(bool $force = false): void
    {
        if (self::$pending === []) {
            return;
        }

        $now = time();
        if (
            !$force
            && self::$pendingTotal < self::FLUSH_BATCH_THRESHOLD
            && ($now - self::$lastFlushAt) < self::FLUSH_INTERVAL_SECONDS
        ) {
            return;
        }

        $batch = self::$pending;
        self::$pending = [];
        self::$pendingTotal = 0;
        self::$lastFlushAt = $now;

        self::writeBatch($batch);
    }

    public static function incrementAndGet(string $endpoint): ?int
    {
        $delta = 1 + (self::$pending[$endpoint] ?? 0);
        if (isset(self::$pending[$endpoint])) {
            self::$pendingTotal = max(0, self::$pendingTotal - self::$pending[$endpoint]);
            unset(self::$pending[$endpoint]);
        }

        try {
            $row = Database::fetchOne(
                'INSERT INTO access_counts (endpoint, count) VALUES (?, ?)
                 ON CONFLICT (endpoint) DO UPDATE SET count = access_counts.count + EXCLUDED.count
                 RETURNING count',
                [$endpoint, $delta]
            );
            return $row !== null ? (int) $row['count'] : null;
        } catch (\Throwable $e) {
            error_log("[ERROR] [StatsTracker] Failed to increment {$endpoint}: {$e->getMessage()}");
            return null;
        }
    }

    public static function getRandomCount(): ?int
    {
        try {
            $row = Database::fetchOne(
                'SELECT count FROM access_counts WHERE endpoint = ?',
                ['/api/posts/random']
            );
            $base = $row !== null ? (int) $row['count'] : null;
            $delta = self::$pending['/api/posts/random'] ?? 0;
            return $base !== null ? $base + $delta : ($delta > 0 ? $delta : null);
        } catch (\Throwable $e) {
            error_log("[ERROR] [StatsTracker] Failed to read random count: {$e->getMessage()}");
            return null;
        }
    }

    public static function getAll(): array
    {
        self::flushIfNeeded(true);
        $rows = Database::fetchAll('SELECT endpoint, count FROM access_counts ORDER BY count DESC');
        return array_map(static fn(array $row): array => [
            'endpoint' => (string) $row['endpoint'],
            'count' => (int) $row['count'],
        ], $rows);
    }

    /**
     * @param array<string, int> $batch
     */
    private static function writeBatch(array $batch): void
    {
        try {
            $placeholders = [];
            $params = [];
            foreach ($batch as $endpoint => $delta) {
                if ($delta <= 0) {
                    continue;
                }
                $placeholders[] = '(?, ?)';
                $params[] = $endpoint;
                $params[] = $delta;
            }
            if ($placeholders === []) {
                return;
            }

            $sql = 'INSERT INTO access_counts (endpoint, count) VALUES '
                . implode(', ', $placeholders)
                . ' ON CONFLICT (endpoint) DO UPDATE SET count = access_counts.count + EXCLUDED.count';
            Database::query($sql, $params);
        } catch (\Throwable $e) {
            error_log("[ERROR] [StatsTracker] Failed to flush stats: {$e->getMessage()}");
        }
    }
}
