<?php

declare(strict_types=1);

namespace AdachiDB;

final class StatsTracker
{
    public static function track(string $endpoint): void
    {
        try {
            Database::query(
                'INSERT INTO access_counts (endpoint, count) VALUES (?, 1)
                 ON CONFLICT (endpoint) DO UPDATE SET count = access_counts.count + 1',
                [$endpoint]
            );
        } catch (\Throwable $e) {
            error_log("[ERROR] [StatsTracker] Failed to track {$endpoint}: {$e->getMessage()}");
        }
    }

    public static function getAll(): array
    {
        $rows = Database::fetchAll('SELECT endpoint, count FROM access_counts ORDER BY count DESC');
        return array_map(static fn(array $row): array => [
            'endpoint' => (string) $row['endpoint'],
            'count' => (int) $row['count'],
        ], $rows);
    }
}
