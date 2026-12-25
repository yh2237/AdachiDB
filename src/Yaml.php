<?php

declare(strict_types=1);

namespace AdachiDB;

final class Yaml
{
    /**
     * Parse a simple YAML file (uses ext-yaml when available, otherwise pure-PHP fallback).
     *
     * @return array<string, mixed>
     */
    public static function parseFile(string $path): array
    {
        if (function_exists('yaml_parse_file')) {
            $parsed = yaml_parse_file($path);
            if (is_array($parsed)) {
                return $parsed;
            }
            throw new \RuntimeException("Failed to parse YAML file: {$path}");
        }

        $content = file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException("Failed to read YAML file: {$path}");
        }

        return self::parse($content);
    }

    /**
     * Pure-PHP parser for indentation-based mappings, sequences, and scalars.
     *
     * @return array<string, mixed>
     */
    public static function parse(string $yaml): array
    {
        $lines = preg_split("/\r\n|\n|\r/", $yaml) ?: [];
        $tokens = [];

        foreach ($lines as $rawLine) {
            $trimmed = ltrim($rawLine, ' ');
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $indent = strlen($rawLine) - strlen($trimmed);
            $tokens[] = ['indent' => $indent, 'text' => rtrim($trimmed)];
        }

        $index = 0;
        $result = self::parseBlock($tokens, $index, 0);
        return is_array($result) ? $result : [];
    }

    /**
     * Emit an array of associative arrays as YAML (uses ext-yaml when available).
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public static function dumpRows(array $rows): string
    {
        if (function_exists('yaml_emit')) {
            return (string) yaml_emit($rows, YAML_UTF8_ENCODING);
        }

        if ($rows === []) {
            return "[]\n";
        }

        $out = [];
        foreach ($rows as $row) {
            $first = true;
            foreach ($row as $key => $value) {
                $prefix = $first ? '- ' : '  ';
                $first = false;
                $out[] = $prefix . $key . ': ' . self::formatScalar($value);
            }
        }
        return implode("\n", $out) . "\n";
    }

    /**
     * @param array<int, array{indent: int, text: string}> $tokens
     */
    private static function parseBlock(array $tokens, int &$index, int $minIndent): mixed
    {
        $result = [];
        $count = count($tokens);

        while ($index < $count) {
            $token = $tokens[$index];
            if ($token['indent'] < $minIndent) {
                break;
            }

            $indent = $token['indent'];
            $text = $token['text'];

            if (str_starts_with($text, '- ')) {
                $valueStr = trim(substr($text, 2));
                $index++;
                $result[] = self::parseScalar($valueStr);
                continue;
            }

            $colonPos = strpos($text, ':');
            if ($colonPos === false) {
                $index++;
                continue;
            }

            $key = trim(substr($text, 0, $colonPos));
            $rest = trim(substr($text, $colonPos + 1));
            $index++;

            if ($rest === '') {
                if ($index < $count && $tokens[$index]['indent'] > $indent) {
                    $result[$key] = self::parseBlock($tokens, $index, $tokens[$index]['indent']);
                } else {
                    $result[$key] = null;
                }
            } else {
                $result[$key] = self::parseScalar($rest);
            }
        }

        return $result;
    }

    private static function parseScalar(string $raw): mixed
    {
        if (
            (str_starts_with($raw, "'") && str_ends_with($raw, "'")) ||
            (str_starts_with($raw, '"') && str_ends_with($raw, '"'))
        ) {
            return substr($raw, 1, -1);
        }

        $lower = strtolower($raw);
        if ($lower === 'true') {
            return true;
        }
        if ($lower === 'false') {
            return false;
        }
        if ($lower === 'null' || $lower === '~') {
            return null;
        }
        if (preg_match('/^-?\d+$/', $raw) === 1) {
            return (int) $raw;
        }
        if (is_numeric($raw)) {
            return (float) $raw;
        }

        return $raw;
    }

    private static function formatScalar(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $str = (string) $value;
        if ($str === '') {
            return "''";
        }

        $escaped = str_replace(
            ['\\', '"', "\n", "\r", "\t"],
            ['\\\\', '\\"', '\\n', '\\r', '\\t'],
            $str
        );
        return "\"{$escaped}\"";
    }
}
