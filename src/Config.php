<?php

declare(strict_types=1);

namespace AdachiDB;

final class Config
{
    private static ?array $config = null;
    private static bool $envLoaded = false;

    public static function rootDir(): string
    {
        return dirname(__DIR__);
    }

    public static function loadEnv(): void
    {
        if (self::$envLoaded) {
            return;
        }
        self::$envLoaded = true;

        $envPath = self::rootDir() . DIRECTORY_SEPARATOR . '.env';
        if (!is_file($envPath) || !is_readable($envPath)) {
            return;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $value = trim(substr($trimmed, $pos + 1));

            if ($key === '') {
                continue;
            }

            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }

            if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
            }
        }
    }

    public static function env(string $key, ?string $default = null): ?string
    {
        self::loadEnv();
        if (array_key_exists($key, $_ENV)) {
            return (string) $_ENV[$key];
        }
        $val = getenv($key);
        return $val === false ? $default : (string) $val;
    }

    public static function all(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        self::loadEnv();

        $configPath = self::env('ADACHIDB_CONFIG')
            ?? (self::rootDir() . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'config.yml');

        if (!is_file($configPath)) {
            throw new \RuntimeException("Config file not found: {$configPath}");
        }

        self::$config = Yaml::parseFile($configPath);
        return self::$config;
    }

    public static function get(string $dotKey, mixed $default = null): mixed
    {
        $data = self::all();
        foreach (explode('.', $dotKey) as $segment) {
            if (!is_array($data) || !array_key_exists($segment, $data)) {
                return $default;
            }
            $data = $data[$segment];
        }
        return $data;
    }
}
