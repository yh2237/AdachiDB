<?php

declare(strict_types=1);

namespace AdachiDB;

final class Scheduler
{
    private const MAX_LOG_BYTES = 1048576; // 1 MB

    public static function lockFilePath(): string
    {
        return self::tmpDir() . DIRECTORY_SEPARATOR . 'scheduler.lock';
    }

    public static function stateFilePath(): string
    {
        return self::tmpDir() . DIRECTORY_SEPARATOR . 'scheduler-state.json';
    }

    public static function logFilePath(): string
    {
        return self::tmpDir() . DIRECTORY_SEPARATOR . 'scheduler.log';
    }

    /**
     * Spawn the background scheduler daemon once per server instance.
     * Safe to call from multiple FrankenPHP workers concurrently.
     */
    public static function ensureRunning(): void
    {
        if (!(bool) Config::get('collector.enable', true)) {
            return;
        }

        $tmpDir = self::tmpDir();
        if (!is_dir($tmpDir) && !@mkdir($tmpDir, 0755, true) && !is_dir($tmpDir)) {
            return;
        }

        $spawnLock = self::tmpDir() . DIRECTORY_SEPARATOR . 'scheduler-spawn.lock';
        $spawnFp = @fopen($spawnLock, 'c+');
        if ($spawnFp === false || !flock($spawnFp, LOCK_EX | LOCK_NB)) {
            if (is_resource($spawnFp)) {
                fclose($spawnFp);
            }
            return;
        }

        $lockFile = self::lockFilePath();
        $fp = @fopen($lockFile, 'c+');
        if ($fp === false) {
            flock($spawnFp, LOCK_UN);
            fclose($spawnFp);
            return;
        }

        // If another daemon already holds the lock, do nothing.
        if (!flock($fp, LOCK_EX | LOCK_NB)) {
            fclose($fp);
            flock($spawnFp, LOCK_UN);
            fclose($spawnFp);
            return;
        }

        // Release daemon lock before spawning; keep spawnLock briefly to avoid concurrent worker spawns.
        flock($fp, LOCK_UN);
        fclose($fp);

        $parentPid = getmypid() ?: 0;
        $cliScript = Config::rootDir() . DIRECTORY_SEPARATOR . 'cli.php';
        $logFile = self::logFilePath();

        if (PHP_OS_FAMILY === 'Windows') {
            $phpBin = self::resolveWindowsPhpBinary();
            $localIni = Config::rootDir() . DIRECTORY_SEPARATOR . 'php.ini';
            $iniFlag = is_file($localIni) ? ' -c ' . escapeshellarg($localIni) : '';
            $cmd = sprintf(
                'cmd /c start "" /B %s%s %s daemon --parent-pid=%d >> %s 2>&1',
                escapeshellarg($phpBin),
                $iniFlag,
                escapeshellarg($cliScript),
                $parentPid,
                escapeshellarg($logFile)
            );
            $proc = @popen($cmd, 'r');
            if (is_resource($proc)) {
                pclose($proc);
            }
            usleep(150000);
            flock($spawnFp, LOCK_UN);
            fclose($spawnFp);
            return;
        }

        $cliPrefix = self::resolveUnixCliPrefix();
        $cmd = sprintf(
            'nohup %s %s daemon --parent-pid=%d >> %s 2>&1 < /dev/null &',
            $cliPrefix,
            escapeshellarg($cliScript),
            $parentPid,
            escapeshellarg($logFile)
        );
        @exec($cmd);
        usleep(150000);
        flock($spawnFp, LOCK_UN);
        fclose($spawnFp);
    }

    public static function isProcessAlive(int $pid): bool
    {
        if ($pid <= 0) {
            return true;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $output = [];
            @exec("tasklist /FI \"PID eq {$pid}\" /NH 2>NUL", $output);
            foreach ($output as $line) {
                if (preg_match('/\b' . $pid . '\b/', $line) === 1) {
                    return true;
                }
            }
            return false;
        }

        if (is_dir('/proc')) {
            return is_dir("/proc/{$pid}");
        }

        if (function_exists('posix_kill')) {
            return @posix_kill($pid, 0);
        }

        return true;
    }

    /**
     * @return array<string, int>
     */
    public static function loadState(): array
    {
        $path = self::stateFilePath();
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array<string, int> $state
     */
    public static function saveState(array $state): void
    {
        $tmpDir = self::tmpDir();
        if (!is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }
        @file_put_contents(
            self::stateFilePath(),
            json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n",
            LOCK_EX
        );
    }

    public static function trimLogIfNeeded(): void
    {
        $logFile = self::logFilePath();
        if (!is_file($logFile)) {
            return;
        }
        clearstatcache(true, $logFile);
        $size = @filesize($logFile);
        if ($size === false || $size <= self::MAX_LOG_BYTES) {
            return;
        }
        $content = @file_get_contents($logFile);
        if (is_string($content)) {
            $tail = substr($content, -intdiv(self::MAX_LOG_BYTES, 2));
            @file_put_contents($logFile, $tail, LOCK_EX);
        }
    }

    private static function tmpDir(): string
    {
        return Config::rootDir() . DIRECTORY_SEPARATOR . 'tmp';
    }

    private static function resolveWindowsPhpBinary(): string
    {
        $dir = dirname(PHP_BINARY);
        $candidate = $dir . DIRECTORY_SEPARATOR . 'php.exe';
        if (is_file($candidate)) {
            return $candidate;
        }
        return 'php';
    }

    private static function resolveUnixCliPrefix(): string
    {
        $bin = PHP_BINARY;
        if ($bin !== '' && is_executable($bin)) {
            if (stripos(basename($bin), 'frankenphp') !== false) {
                return escapeshellarg($bin) . ' php-cli';
            }
            return escapeshellarg($bin);
        }
        return 'frankenphp php-cli';
    }
}
