<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This script must be run from CLI (e.g. frankenphp php-cli cli.php <command>).\n");
    exit(1);
}

require_once __DIR__ . '/src/bootstrap.php';

use AdachiDB\Config;
use AdachiDB\Database;
use AdachiDB\FxTwitter;
use AdachiDB\Scheduler;
use AdachiDB\Url;

Config::all();

$command = $argv[1] ?? 'help';
$args = array_slice($argv, 2);

try {
    match ($command) {
        'collect' => cmdCollect($args),
        'daemon' => cmdDaemon($args),
        'gaps' => cmdGaps($args),
        'init-db' => cmdInitDb(),
        'delete' => cmdDelete($args),
        'help', '--help', '-h' => printHelp(),
        default => throw new \InvalidArgumentException("Unknown command: {$command}"),
    };
} catch (\Throwable $e) {
    fwrite(STDERR, "[ERROR] {$e->getMessage()}\n");
    exit(1);
}

function printHelp(): void
{
    echo <<<TEXT
AdachiDB CLI (run with: frankenphp php-cli cli.php <command>)

Commands:
  collect [--full] [--pages=<N>] [--no-replies] [--dry-run]
                                   Fetch tweets from FxTwitter and save to PostgreSQL
  gaps [--year=<YYYY>] [--min-hours=<N>] [--limit=<N>]
                                   Show missing date ranges in DB (read-only)
  daemon [--parent-pid=<pid>]      Run scheduled tweet collection loop (auto-started by server)
  init-db                          Create posts and access_counts tables if not exist
  delete <url>                     Delete a post by URL

TEXT;
}

function cmdCollect(array $args): void
{
    $handle = (string) Config::get('collector.handle', 'adachirei0');
    $withReplies = (bool) Config::get('collector.withReplies', true);
    $full = in_array('--full', $args, true);
    $dryRun = in_array('--dry-run', $args, true);
    if (in_array('--no-replies', $args, true)) {
        $withReplies = false;
    }

    $explicitPages = null;
    foreach ($args as $arg) {
        if (str_starts_with($arg, '--pages=')) {
            $parsed = (int) substr($arg, strlen('--pages='));
            if ($parsed > 0) {
                $explicitPages = $parsed;
            }
        }
    }

    if ($explicitPages !== null && $explicitPages > 1) {
        $full = true;
    }

    $since = null;
    if (!$full) {
        $latest = Database::fetchOne('SELECT MAX("createdAt") AS newest FROM posts WHERE "createdAt" IS NOT NULL');
        if (isset($latest['newest']) && is_string($latest['newest'])) {
            $since = Url::jstToUnix($latest['newest']);
        }
    }

    $autoCatchup = ($explicitPages === null && !$full && $since !== null);
    $maxPages = $explicitPages ?? ($autoCatchup ? 15 : 1);

    echo sprintf(
        "[INFO] [collect%s] Fetching @%s (mode=%s, max_pages=%d, with_replies=%s, since=%s)\n",
        $dryRun ? ':dry-run' : '',
        $handle,
        $autoCatchup ? 'auto-catchup' : 'fixed',
        $maxPages,
        $withReplies ? 'true' : 'false',
        $since !== null ? (string) $since : 'none'
    );

    $totalInserted = 0;
    $totalUpdated = 0;
    $totalSkipped = 0;
    $totalFetched = 0;
    $cursor = null;

    for ($page = 1; $page <= $maxPages; $page++) {
        $resp = FxTwitter::fetchUserStatusesPage($handle, $page === 1 ? $since : null, $withReplies, $cursor);
        $results = $resp['results'];
        $nextCursor = $resp['nextCursor'];

        if ($results === []) {
            if ($page === 1) {
                echo "[INFO] [collect] No new tweets (204 / empty).\n";
                return;
            }
            echo sprintf("[INFO] [collect] Page %d/%d empty. Reached end of timeline.\n", $page, $maxPages);
            break;
        }

        $pageInserted = 0;
        $pageUpdated = 0;
        $pageSkipped = 0;
        $reachedSince = false;

        foreach ($results as $item) {
            if (!is_array($item)) {
                continue;
            }
            $authorHandle = strtolower((string) ($item['author']['screen_name'] ?? ''));
            if ($authorHandle !== strtolower($handle)) {
                $pageSkipped++;
                continue;
            }

            $rawUrl = isset($item['url']) && is_string($item['url']) ? $item['url'] : null;
            $tweetId = isset($item['id']) ? (string) $item['id'] : null;
            if ($rawUrl === null && $tweetId !== null) {
                $rawUrl = "https://x.com/{$handle}/status/{$tweetId}";
            }
            if ($rawUrl === null) {
                continue;
            }

            try {
                $normalizedUrl = Url::normalize($rawUrl);
            } catch (\InvalidArgumentException) {
                continue;
            }

            $text = isset($item['text']) && is_string($item['text']) ? $item['text'] : null;
            $createdAt = null;
            $itemTimestamp = null;
            if (isset($item['created_timestamp']) && is_numeric($item['created_timestamp'])) {
                $itemTimestamp = (int) $item['created_timestamp'];
                $createdAt = Url::unixToJst($itemTimestamp);
            } elseif ($tweetId !== null && ctype_digit($tweetId)) {
                $createdAt = Url::snowflakeToJst($tweetId);
                $itemTimestamp = Url::jstToUnix($createdAt);
            }

            if ($autoCatchup && $since !== null && $itemTimestamp !== null && $itemTimestamp <= $since) {
                $reachedSince = true;
            }

            if ($dryRun) {
                $exists = Database::fetchOne('SELECT id FROM posts WHERE url = ?', [$normalizedUrl]);
                if ($exists === null) {
                    $pageInserted++;
                    echo sprintf("  [MISSING] %s  %s\n", $createdAt ?? 'unknown-date', $normalizedUrl);
                } else {
                    $pageUpdated++;
                }
                continue;
            }

            $row = Database::fetchOne(
                'INSERT INTO posts (url, embed, text, status, "createdAt")
                 VALUES (?, NULL, ?, \'ok\', ?)
                 ON CONFLICT (url) DO UPDATE SET
                     text = COALESCE(posts.text, EXCLUDED.text),
                     "createdAt" = COALESCE(posts."createdAt", EXCLUDED."createdAt"),
                     status = CASE WHEN posts.status = \'pending\' THEN \'ok\' ELSE posts.status END
                 RETURNING (xmax = 0) AS inserted',
                [$normalizedUrl, $text, $createdAt]
            );

            if ($row !== null && !empty($row['inserted'])) {
                $pageInserted++;
            } else {
                $pageUpdated++;
            }
        }

        $totalInserted += $pageInserted;
        $totalUpdated += $pageUpdated;
        $totalSkipped += $pageSkipped;
        $totalFetched += count($results);

        if ($maxPages > 1) {
            echo sprintf(
                "[INFO] [collect] Page %d/%d: %d inserted, %d existing, %d skipped%s\n",
                $page,
                $maxPages,
                $pageInserted,
                $pageUpdated,
                $pageSkipped,
                $reachedSince ? ' (caught up to DB latest)' : ''
            );
        }

        if ($reachedSince || $nextCursor === null || $nextCursor === $cursor) {
            break;
        }
        $cursor = $nextCursor;

        if ($page < $maxPages) {
            usleep(500000);
        }
    }

    echo sprintf(
        "[INFO] [collect] Done: %d inserted, %d existing/updated, %d non-author skipped (total fetched: %d)\n",
        $totalInserted,
        $totalUpdated,
        $totalSkipped,
        $totalFetched
    );
}

function cmdDaemon(array $args): void
{
    $parentPid = 0;
    foreach ($args as $arg) {
        if (str_starts_with($arg, '--parent-pid=')) {
            $parentPid = (int) substr($arg, strlen('--parent-pid='));
        }
    }

    $lockFile = Scheduler::lockFilePath();
    $lockDir = dirname($lockFile);
    if (!is_dir($lockDir)) {
        @mkdir($lockDir, 0755, true);
    }

    $fp = fopen($lockFile, 'c+');
    if ($fp === false) {
        throw new \RuntimeException("Failed to open lock file: {$lockFile}");
    }
    if (!flock($fp, LOCK_EX | LOCK_NB)) {
        fclose($fp);
        return;
    }

    ftruncate($fp, 0);
    fwrite($fp, (string) (getmypid() ?: 0) . "\n");
    fflush($fp);

    $collectEnabled = (bool) Config::get('collector.enable', true);
    $collectIntervalSec = max(60, ((int) Config::get('collector.intervalMinutes', 60)) * 60);

    echo sprintf(
        "[%s] [INFO] [daemon] Started (pid=%d, parent=%d, collect=%s/%dm)\n",
        date('Y-m-d H:i:s'),
        getmypid() ?: 0,
        $parentPid,
        $collectEnabled ? 'on' : 'off',
        intdiv($collectIntervalSec, 60)
    );

    $state = Scheduler::loadState();

    try {
        while (true) {
            if ($parentPid > 0 && !Scheduler::isProcessAlive($parentPid)) {
                echo sprintf("[%s] [INFO] [daemon] Parent process %d exited. Stopping.\n", date('Y-m-d H:i:s'), $parentPid);
                break;
            }

            $now = time();

            if ($collectEnabled && ($now - (int) ($state['lastCollectAt'] ?? 0)) >= $collectIntervalSec) {
                $state['lastCollectAt'] = $now;
                Scheduler::saveState($state);
                try {
                    cmdCollect([]);
                } catch (\Throwable $e) {
                    echo sprintf("[%s] [ERROR] [daemon/collect] %s\n", date('Y-m-d H:i:s'), $e->getMessage());
                }
            }

            Scheduler::trimLogIfNeeded();

            // Sleep in short slices so parent exit is detected promptly.
            for ($i = 0; $i < 6; $i++) {
                sleep(5);
                if ($parentPid > 0 && !Scheduler::isProcessAlive($parentPid)) {
                    echo sprintf("[%s] [INFO] [daemon] Parent process %d exited. Stopping.\n", date('Y-m-d H:i:s'), $parentPid);
                    break 2;
                }
            }
        }
    } finally {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

function cmdGaps(array $args): void
{
    $handle = (string) Config::get('collector.handle', 'adachirei0');
    $year = null;
    $minHours = 6.0;
    $limit = 30;

    foreach ($args as $arg) {
        if (str_starts_with($arg, '--year=')) {
            $val = substr($arg, strlen('--year='));
            if (preg_match('/^\d{4}$/', $val) === 1) {
                $year = $val;
            }
        } elseif (str_starts_with($arg, '--min-hours=')) {
            $val = (float) substr($arg, strlen('--min-hours='));
            if ($val > 0) {
                $minHours = $val;
            }
        } elseif (str_starts_with($arg, '--limit=')) {
            $val = (int) substr($arg, strlen('--limit='));
            if ($val > 0) {
                $limit = $val;
            }
        }
    }

    // 1. Monthly summary
    $monthParams = [];
    $monthWhere = '"createdAt" IS NOT NULL';
    if ($year !== null) {
        $monthWhere .= ' AND SUBSTRING("createdAt" FROM 1 FOR 4) = ?';
        $monthParams[] = $year;
    }

    $monthly = Database::fetchAll(
        "SELECT SUBSTRING(\"createdAt\" FROM 1 FOR 7) AS ym, COUNT(*) AS cnt
         FROM posts
         WHERE {$monthWhere}
         GROUP BY ym
         ORDER BY ym ASC",
        $monthParams
    );

    echo $year !== null
        ? "=== {$year}年 月別件数 (READ-ONLY) ===\n"
        : "=== 月別件数サマリー (READ-ONLY) ===\n";

    foreach ($monthly as $row) {
        $ym = (string) $row['ym'];
        $cnt = (int) $row['cnt'];
        $daysInMonth = (int) date('t', strtotime($ym . '-01'));
        $expected = $daysInMonth * 24;
        $pct = $expected > 0 ? ($cnt / $expected) * 100 : 0;
        echo sprintf("  %s: %4d / %3d 件 (%5.1f%%)\n", $ym, $cnt, $expected, $pct);
    }

    // 2. Time gaps >= minHours
    $gapParams = [];
    $gapWhere = '"createdAt" IS NOT NULL';
    if ($year !== null) {
        $gapWhere .= ' AND SUBSTRING("createdAt" FROM 1 FOR 4) = ?';
        $gapParams[] = $year;
    }
    $gapParams[] = $minHours;
    $gapParams[] = $limit;

    $gaps = Database::fetchAll(
        "WITH ordered AS (
            SELECT \"createdAt\"::timestamp AS ts,
                   LAG(\"createdAt\"::timestamp) OVER (ORDER BY \"createdAt\"::timestamp) AS prev_ts
            FROM posts
            WHERE {$gapWhere}
        )
        SELECT prev_ts, ts, ROUND(EXTRACT(EPOCH FROM (ts - prev_ts)) / 3600.0, 1) AS gap_hours
        FROM ordered
        WHERE prev_ts IS NOT NULL
          AND EXTRACT(EPOCH FROM (ts - prev_ts)) / 3600.0 >= ?
        ORDER BY prev_ts DESC
        LIMIT ?",
        $gapParams
    );

    echo sprintf("\n=== %.1f時間以上の空き区間（新しい順・最大%d件） ===\n", $minHours, $limit);
    if ($gaps === []) {
        echo "  該当する空き区間はありません。\n";
        return;
    }

    foreach ($gaps as $g) {
        $fromDate = substr((string) $g['prev_ts'], 0, 10);
        $toTs = strtotime(substr((string) $g['ts'], 0, 10) . ' +1 day');
        $untilDate = $toTs !== false ? date('Y-m-d', $toTs) : substr((string) $g['ts'], 0, 10);
        $hours = (float) $g['gap_hours'];
        echo sprintf(
            "  %s 〜 %s (%6.1fh / 約%4.1f日)  |  from:%s since:%s until:%s\n",
            $g['prev_ts'],
            $g['ts'],
            $hours,
            $hours / 24,
            $handle,
            $fromDate,
            $untilDate
        );
    }
}

function cmdInitDb(): void
{
    Database::ensureSchema();
    echo "[INFO] [init-db] Tables posts and access_counts are ready.\n";
}

function cmdDelete(array $args): void
{
    $target = $args[0] ?? '';
    if ($target === '') {
        throw new \InvalidArgumentException('Usage: cli.php delete <url>');
    }
    $normalized = Url::normalize($target);
    $stmt = Database::query('DELETE FROM posts WHERE url = ?', [$normalized]);
    if ($stmt->rowCount() > 0) {
        echo "[INFO] [delete] Deleted: {$normalized}\n";
    } else {
        echo "[WARN] [delete] Not found: {$normalized}\n";
    }
}
