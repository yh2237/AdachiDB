<?php

declare(strict_types=1);

namespace AdachiDB;

use PDO;
use PDOException;
use PDOStatement;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $host = Config::env('PGHOST', '127.0.0.1');
        $port = Config::env('PGPORT', '5432');
        $dbname = Config::env('PGDATABASE', 'adachidb');
        $user = Config::env('PGUSER', 'postgres');
        $password = Config::env('PGPASSWORD', '');

        $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $dbname);

        self::$pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        return self::$pdo;
    }

    public static function reset(): void
    {
        self::$pdo = null;
    }

    public static function query(string $sql, array $params = []): PDOStatement
    {
        try {
            return self::execute($sql, $params);
        } catch (PDOException $e) {
            if (self::isConnectionError($e)) {
                self::reset();
                return self::execute($sql, $params);
            }
            throw $e;
        }
    }

    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    public static function fetchOne(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function ensureSchema(): void
    {
        $pdo = self::connection();
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS posts (
                id          SERIAL PRIMARY KEY,
                url         TEXT UNIQUE NOT NULL,
                embed       TEXT,
                text        TEXT,
                status      TEXT NOT NULL DEFAULT \'pending\',
                "createdAt" TEXT
            )
        ');
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS access_counts (
                endpoint TEXT PRIMARY KEY,
                count    INTEGER NOT NULL DEFAULT 0
            )
        ');
    }

    private static function execute(string $sql, array $params): PDOStatement
    {
        $stmt = self::connection()->prepare($sql);
        foreach ($params as $index => $value) {
            $paramIndex = is_int($index) ? $index + 1 : $index;
            if (is_int($value)) {
                $stmt->bindValue($paramIndex, $value, PDO::PARAM_INT);
            } elseif (is_bool($value)) {
                $stmt->bindValue($paramIndex, $value, PDO::PARAM_BOOL);
            } elseif ($value === null) {
                $stmt->bindValue($paramIndex, null, PDO::PARAM_NULL);
            } else {
                $stmt->bindValue($paramIndex, (string) $value, PDO::PARAM_STR);
            }
        }
        $stmt->execute();
        return $stmt;
    }

    private static function isConnectionError(PDOException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        if (str_starts_with($sqlState, '08') || $sqlState === '57P01' || $sqlState === 'HY000') {
            return true;
        }
        $msg = strtolower($e->getMessage());
        return str_contains($msg, 'server closed the connection')
            || str_contains($msg, 'no connection to the server')
            || str_contains($msg, 'connection timed out');
    }
}
