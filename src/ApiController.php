<?php

declare(strict_types=1);

namespace AdachiDB;

final class ApiController
{
    private const MAX_LIMIT = 50000;
    private const DEFAULT_LIMIT_SEARCH = 100;
    private const DEFAULT_LIMIT_ALL = 200;
    private const DEFAULT_LIMIT_EXPORT = 50000;
    private const MAX_QUERY_LENGTH = 200;

    private const EXPORT_FORMATS = ['json', 'csv', 'yml', 'yaml'];

    private const EXPORT_FIELD_MAP = [
        'id' => 'id',
        'url' => 'url',
        'embed' => 'embed',
        'text' => 'text',
        'status' => 'status',
        'createdAt' => '"createdAt"',
    ];

    private const EXPORT_TYPE_FIELDS = [
        'full' => ['id', 'url', 'embed', 'text', 'status', 'createdAt'],
        'text' => ['id', 'text', 'createdAt'],
        'url' => ['id', 'url', 'createdAt'],
        'embed' => ['id', 'url', 'embed', 'createdAt'],
        'meta' => ['id', 'status', 'createdAt'],
    ];

    private const TRACKED_PATHS = [
        '/api/status' => true,
        '/api/posts/random' => true,
        '/api/posts/random10' => true,
        '/api/posts/search' => true,
        '/api/posts/id' => true,
        '/api/posts/all' => true,
        '/api/posts/export' => true,
        '/api/posts/add' => true,
        '/api/posts/count' => true,
        '/api/posts/date-range' => true,
        '/api/posts/status-counts' => true,
    ];

    public static function handle(): void
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($rawUri, PHP_URL_PATH);
        $path = is_string($path) ? rtrim($path, '/') : '/';
        if ($path === '') {
            $path = '/';
        }

        if (!self::applyCors($method)) {
            self::jsonError(403, 'Forbidden (´・ω・｀)');
            return;
        }

        if ($method === 'OPTIONS') {
            http_response_code(204);
            return;
        }

        if (!self::enforceRateLimit($path)) {
            self::jsonError(429, 'Too many requests, please try again later.');
            return;
        }

        if (isset(self::TRACKED_PATHS[$path]) && $path !== '/api/posts/random') {
            StatsTracker::track($path);
        }

        try {
            match ("{$method} {$path}") {
                'GET /api/posts/random' => self::getRandom(),
                'GET /api/posts/random10' => self::getRandom10(),
                'GET /api/posts/search' => self::search(),
                'GET /api/posts/id' => self::getById(),
                'GET /api/posts/all' => self::getAll(),
                'GET /api/posts/export' => self::export(),
                'POST /api/posts/add' => self::addPost(),
                'GET /api/posts/count' => self::getCount(),
                'GET /api/posts/date-range' => self::getDateRange(),
                'GET /api/posts/status-counts' => self::getStatusCounts(),
                'GET /api/status' => self::getStatus(),
                default => self::notFound(),
            };
        } catch (\Throwable $e) {
            error_log("[ERROR] [{$method} {$path}] {$e->getMessage()}");
            self::jsonError(500, 'Internal Server Error (´・ω・｀)');
        }
    }

    private static function applyCors(string $method): bool
    {
        $openApi = (bool) Config::get('server.openAPI', true);
        $origin = $_SERVER['HTTP_ORIGIN'] ?? null;

        if ($openApi) {
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Accept');
            return true;
        }

        $allowedOrigin = rtrim((string) Config::get('server.url', ''), '/');
        if ($origin === null || $origin === '' || $origin === $allowedOrigin) {
            if ($origin !== null && $origin !== '') {
                header("Access-Control-Allow-Origin: {$origin}");
                header('Vary: Origin');
            }
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Accept');
            return true;
        }

        return false;
    }

    private static function enforceRateLimit(string $path): bool
    {
        $windowSeconds = (int) Config::get('rateLimit.windowSeconds', 60);
        $limitKey = match ($path) {
            '/api/status' => 'rateLimit.limits.api.status',
            '/api/posts/random' => 'rateLimit.limits.api.posts.random',
            '/api/posts/random10' => 'rateLimit.limits.api.posts.random10',
            '/api/posts/search' => 'rateLimit.limits.api.posts.search',
            '/api/posts/all' => 'rateLimit.limits.api.posts.all',
            '/api/posts/add' => 'rateLimit.limits.api.posts.add',
            '/api/posts/export' => Url::isTruthy($_GET['all'] ?? null)
                ? 'rateLimit.limits.api.posts.exportAll'
                : 'rateLimit.limits.api.posts.export',
            default => null,
        };

        if ($limitKey === null) {
            return true;
        }

        $max = (int) Config::get($limitKey, 0);
        if ($max <= 0) {
            return true;
        }

        $clientIp = RateLimiter::resolveClientIp();
        $result = RateLimiter::check($limitKey, $max, $windowSeconds, $clientIp);

        foreach ($result['headers'] as $name => $value) {
            header("{$name}: {$value}");
        }

        return $result['allowed'];
    }

    /**
     * @return int[]
     */
    private static function getAllPostIds(): array
    {
        return Cache::remember('api:posts:all-ids', 60, static function (): array {
            $stmt = Database::query('SELECT id FROM posts');
            return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
        });
    }

    public static function fetchRandomPost(): ?array
    {
        $ids = self::getAllPostIds();
        if ($ids === []) {
            return null;
        }

        $targetId = $ids[random_int(0, count($ids) - 1)];
        $row = Database::fetchOne(
            'SELECT id, url, embed, text, status, "createdAt" FROM posts WHERE id = ?',
            [$targetId]
        );
        if ($row === null) {
            Cache::forget('api:posts:all-ids');
            $row = Database::fetchOne(
                'SELECT id, url, embed, text, status, "createdAt" FROM posts ORDER BY RANDOM() LIMIT 1'
            );
        }
        return $row !== null ? self::formatPost($row) : null;
    }

    /**
     * @return array{count: int, oldest: ?string, newest: ?string}
     */
    public static function fetchSummaryStats(): array
    {
        $count = Cache::remember('api:posts:count', 60, static function (): array {
            $row = Database::fetchOne('SELECT COUNT(*) AS count FROM posts');
            return ['count' => (int) ($row['count'] ?? 0)];
        });
        $range = Cache::remember('api:posts:date-range', 60, static function (): array {
            $row = Database::fetchOne(
                'SELECT MIN("createdAt") AS oldest, MAX("createdAt") AS newest FROM posts WHERE "createdAt" IS NOT NULL'
            );
            return [
                'oldest' => $row['oldest'] ?? null,
                'newest' => $row['newest'] ?? null,
            ];
        });

        return [
            'count' => (int) $count['count'],
            'oldest' => $range['oldest'],
            'newest' => $range['newest'],
        ];
    }

    private static function getRandom(): void
    {
        $randomCount = StatsTracker::incrementAndGet('/api/posts/random');
        $post = self::fetchRandomPost();
        if ($post === null) {
            self::jsonError(404, 'No posts available');
            return;
        }
        if ($randomCount !== null) {
            header('X-Random-Count: ' . $randomCount);
        }
        self::jsonResponse(200, $post);
    }

    private static function getRandom10(): void
    {
        $ids = self::getAllPostIds();
        $total = count($ids);
        if ($total === 0) {
            self::jsonError(404, 'No posts available');
            return;
        }

        $pickCount = min(10, $total);
        $picked = [];
        while (count($picked) < $pickCount) {
            $id = $ids[random_int(0, $total - 1)];
            $picked[$id] = true;
        }
        $pgArray = '{' . implode(',', array_keys($picked)) . '}';

        $rows = Database::fetchAll(
            'SELECT id, url, embed, text, status, "createdAt" FROM posts WHERE id = ANY(?::int[])',
            [$pgArray]
        );
        shuffle($rows);

        if ($rows === []) {
            self::jsonError(404, 'No posts available');
            return;
        }
        self::jsonResponse(200, array_map([self::class, 'formatPost'], $rows));
    }

    private static function search(): void
    {
        $query = $_GET['q'] ?? null;
        if (!is_string($query) || $query === '') {
            self::jsonError(400, 'Query parameter "q" is required');
            return;
        }
        $queryLen = function_exists('mb_strlen') ? mb_strlen($query) : strlen($query);
        if ($queryLen > self::MAX_QUERY_LENGTH) {
            self::jsonError(400, 'Query parameter "q" must be ' . self::MAX_QUERY_LENGTH . ' characters or less');
            return;
        }

        try {
            $limit = self::parseLimitParam($_GET['limit'] ?? null, self::DEFAULT_LIMIT_SEARCH);
            $from = self::parseDateParam($_GET['from'] ?? null, 'from');
            $to = self::parseDateParam($_GET['to'] ?? null, 'to');
        } catch (\InvalidArgumentException $e) {
            self::jsonError(400, $e->getMessage());
            return;
        }

        $params = ["%{$query}%"];
        $sql = 'SELECT id, url, embed, text, status, "createdAt" FROM posts WHERE text ILIKE ?';

        if ($from !== null) {
            $params[] = $from;
            $sql .= ' AND "createdAt" >= ?';
        }
        if ($to !== null) {
            $params[] = $to;
            $sql .= ' AND "createdAt" <= ?';
        }

        $params[] = $limit;
        $sql .= ' ORDER BY id DESC LIMIT ?';

        $rows = Database::fetchAll($sql, $params);
        self::jsonResponse(200, array_map([self::class, 'formatPost'], $rows));
    }

    private static function getById(): void
    {
        $rawId = $_GET['id'] ?? null;
        if (!is_string($rawId) || $rawId === '' || filter_var($rawId, FILTER_VALIDATE_INT) === false) {
            self::jsonError(400, 'Query parameter "id" must be a valid integer');
            return;
        }

        $row = Database::fetchOne(
            'SELECT id, url, embed, text, status, "createdAt" FROM posts WHERE id = ?',
            [(int) $rawId]
        );
        if ($row === null) {
            self::jsonError(404, 'Post not found');
            return;
        }
        self::jsonResponse(200, self::formatPost($row));
    }

    private static function getAll(): void
    {
        try {
            $limit = self::parseLimitParam($_GET['limit'] ?? null, self::DEFAULT_LIMIT_ALL);
        } catch (\InvalidArgumentException $e) {
            self::jsonError(400, $e->getMessage());
            return;
        }

        $rows = Database::fetchAll(
            'SELECT id, url, embed, text, status, "createdAt" FROM posts ORDER BY id DESC LIMIT ?',
            [$limit]
        );
        self::jsonResponse(200, array_map([self::class, 'formatPost'], $rows));
    }

    private static function export(): void
    {
        $format = strtolower((string) ($_GET['format'] ?? 'json'));
        if (!in_array($format, self::EXPORT_FORMATS, true)) {
            self::jsonError(400, 'Query parameter "format" must be one of: json, csv, yml, yaml');
            return;
        }

        try {
            $from = self::parseDateParam($_GET['from'] ?? null, 'from');
            $to = self::parseDateParam($_GET['to'] ?? null, 'to');
            $limit = self::parseLimitParam($_GET['limit'] ?? null, self::DEFAULT_LIMIT_EXPORT);
            $selectedFields = self::parseExportFields(
                isset($_GET['type']) ? (string) $_GET['type'] : null,
                isset($_GET['fields']) ? (string) $_GET['fields'] : null
            );
        } catch (\InvalidArgumentException $e) {
            self::jsonError(400, $e->getMessage());
            return;
        }

        $downloadAll = Url::isTruthy($_GET['all'] ?? null);
        $sqlFields = implode(', ', array_map(
            static fn(string $field): string => self::EXPORT_FIELD_MAP[$field],
            $selectedFields
        ));

        $params = [];
        $sql = "SELECT {$sqlFields} FROM posts";

        if ($from !== null) {
            $params[] = $from;
            $sql .= ' WHERE "createdAt" >= ?';
        }
        if ($to !== null) {
            $params[] = $to;
            $sql .= $from !== null ? ' AND "createdAt" <= ?' : ' WHERE "createdAt" <= ?';
        }

        $sql .= ' ORDER BY id DESC';
        if (!$downloadAll) {
            $params[] = $limit;
            $sql .= ' LIMIT ?';
        }

        $rows = Database::fetchAll($sql, $params);
        $normalized = array_map(static function (array $row) use ($selectedFields): array {
            $item = [];
            foreach ($selectedFields as $field) {
                $val = $row[$field] ?? null;
                if ($field === 'id' && $val !== null) {
                    $val = (int) $val;
                }
                $item[$field] = $val;
            }
            return $item;
        }, $rows);

        if ($format === 'json') {
            $payload = json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $ext = 'json';
            $contentType = 'application/json';
        } elseif ($format === 'csv') {
            $payload = self::toCsv($normalized, $selectedFields);
            $ext = 'csv';
            $contentType = 'text/csv';
        } else {
            $payload = Yaml::dumpRows($normalized);
            $ext = 'yml';
            $contentType = 'application/x-yaml';
        }

        $timestamp = gmdate('Y-m-d\TH-i-s-000\Z');
        $filename = "posts-export-{$timestamp}.{$ext}";

        http_response_code(200);
        header("Content-Type: {$contentType}; charset=utf-8");
        header("Content-Disposition: attachment; filename=\"{$filename}\"");
        echo $payload;
    }

    private static function addPost(): void
    {
        $rawBody = file_get_contents('php://input');
        $body = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
        $url = is_array($body) ? ($body['url'] ?? null) : null;

        if (!is_string($url) || trim($url) === '') {
            self::jsonError(400, 'Request body must include "url"');
            return;
        }

        try {
            $normalizedUrl = Url::normalize($url);
        } catch (\InvalidArgumentException) {
            self::jsonError(400, 'Invalid URL format');
            return;
        }

        $handle = (string) Config::get('collector.handle', 'adachirei0');
        if (!Url::isAdachiPostUrl($normalizedUrl, $handle)) {
            self::jsonError(400, "URL must be a valid @{$handle} post URL (x.com or twitter.com)");
            return;
        }

        $existing = Database::fetchOne('SELECT id FROM posts WHERE url = ?', [$normalizedUrl]);
        if ($existing !== null) {
            self::jsonError(409, 'URL already exists in database');
            return;
        }

        $tweetId = Url::extractTweetId($normalizedUrl);
        $createdAt = $tweetId !== null ? Url::snowflakeToJst($tweetId) : null;
        $text = null;
        $status = 'ok';

        if ($tweetId !== null) {
            $fxStatus = FxTwitter::fetchStatus($tweetId);
            if ($fxStatus !== null) {
                if (isset($fxStatus['text']) && is_string($fxStatus['text'])) {
                    $text = $fxStatus['text'];
                }
                if (isset($fxStatus['created_timestamp']) && is_numeric($fxStatus['created_timestamp'])) {
                    $createdAt = Url::unixToJst((int) $fxStatus['created_timestamp']);
                }
            } else {
                $status = 'pending';
            }
        }

        $inserted = Database::fetchOne(
            'INSERT INTO posts (url, embed, text, status, "createdAt")
             VALUES (?, NULL, ?, ?, ?)
             RETURNING id, url, embed, text, status, "createdAt"',
            [$normalizedUrl, $text, $status, $createdAt]
        );

        Cache::forget(
            'api:posts:count',
            'api:posts:date-range',
            'api:posts:status-counts',
            'api:posts:all-ids'
        );

        error_log("[INFO] [posts/add] Added: {$normalizedUrl} (status={$status})");
        self::jsonResponse(201, self::formatPost($inserted ?? []));
    }

    private static function getCount(): void
    {
        $data = Cache::remember('api:posts:count', 60, static function (): array {
            $row = Database::fetchOne('SELECT COUNT(*) AS count FROM posts');
            return ['count' => (int) ($row['count'] ?? 0)];
        });
        self::jsonResponse(200, $data);
    }

    private static function getDateRange(): void
    {
        $data = Cache::remember('api:posts:date-range', 60, static function (): array {
            $row = Database::fetchOne(
                'SELECT MIN("createdAt") AS oldest, MAX("createdAt") AS newest FROM posts WHERE "createdAt" IS NOT NULL'
            );
            return [
                'oldest' => $row['oldest'] ?? null,
                'newest' => $row['newest'] ?? null,
            ];
        });
        self::jsonResponse(200, $data);
    }

    private static function getStatusCounts(): void
    {
        $data = Cache::remember('api:posts:status-counts', 60, static function (): array {
            $row = Database::fetchOne('
                SELECT
                    COUNT(*) FILTER (WHERE status = \'pending\') AS "pending",
                    COUNT(*) FILTER (WHERE text IS NULL OR text = \'\') AS "pendingText",
                    COUNT(*) FILTER (WHERE "createdAt" IS NULL) AS "uncreated"
                FROM posts
            ');
            return [
                'pending' => (int) ($row['pending'] ?? 0),
                'pendingText' => (int) ($row['pendingText'] ?? 0),
                'uncreated' => (int) ($row['uncreated'] ?? 0),
            ];
        });
        self::jsonResponse(200, $data);
    }

    private static function getStatus(): void
    {
        self::jsonResponse(200, StatsTracker::getAll());
    }

    private static function notFound(): void
    {
        $siteUrl = rtrim((string) Config::get('server.url', 'https://adachidb.net'), '/');
        self::jsonError(404, "404 Not Found (´・ω・｀). Please see {$siteUrl}/docs for API specifications etc.");
    }

    private static function formatPost(array $row): array
    {
        return [
            'id' => isset($row['id']) ? (int) $row['id'] : null,
            'url' => $row['url'] ?? null,
            'embed' => $row['embed'] ?? null,
            'text' => $row['text'] ?? null,
            'status' => $row['status'] ?? null,
            'createdAt' => $row['createdAt'] ?? null,
        ];
    }

    private static function parseDateParam(mixed $value, string $label): ?string
    {
        if (!is_string($value) || $value === '') {
            return null;
        }
        if (strtotime($value) === false) {
            throw new \InvalidArgumentException("Query parameter \"{$label}\" must be a valid date");
        }
        return $value;
    }

    private static function parseLimitParam(mixed $value, int $fallback): int
    {
        if ($value === null || $value === '') {
            return $fallback;
        }
        if (!is_string($value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new \InvalidArgumentException('Query parameter "limit" must be a valid integer');
        }
        $parsed = (int) $value;
        if ($parsed <= 0) {
            throw new \InvalidArgumentException('Query parameter "limit" must be greater than 0');
        }
        return min($parsed, self::MAX_LIMIT);
    }

    /**
     * @return string[]
     */
    private static function parseExportFields(?string $type, ?string $fields): array
    {
        if ($fields !== null && $fields !== '') {
            $parsed = array_values(array_filter(
                array_map('trim', explode(',', $fields)),
                static fn(string $f): bool => $f !== ''
            ));
            if ($parsed === []) {
                throw new \InvalidArgumentException('Query parameter "fields" must include at least one field');
            }
            $invalid = array_values(array_filter(
                $parsed,
                static fn(string $f): bool => !isset(self::EXPORT_FIELD_MAP[$f])
            ));
            if ($invalid !== []) {
                throw new \InvalidArgumentException('Unknown field(s): ' . implode(', ', $invalid));
            }
            return array_values(array_unique($parsed));
        }

        $selectedType = ($type !== null && $type !== '') ? $type : 'full';
        if (!isset(self::EXPORT_TYPE_FIELDS[$selectedType])) {
            throw new \InvalidArgumentException("Unknown type: {$selectedType}");
        }
        return self::EXPORT_TYPE_FIELDS[$selectedType];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param string[] $selectedFields
     */
    private static function toCsv(array $rows, array $selectedFields): string
    {
        $lines = [implode(',', $selectedFields)];
        foreach ($rows as $row) {
            $cells = [];
            foreach ($selectedFields as $field) {
                $val = $row[$field] ?? null;
                if ($val === null) {
                    $cells[] = '';
                    continue;
                }
                $str = (string) $val;
                if (preg_match('/[",\n\r]/', $str) === 1) {
                    $cells[] = '"' . str_replace('"', '""', $str) . '"';
                } else {
                    $cells[] = $str;
                }
            }
            $lines[] = implode(',', $cells);
        }
        return implode("\n", $lines) . "\n";
    }

    private static function jsonResponse(int $status, mixed $data): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private static function jsonError(int $status, string $message): void
    {
        self::jsonResponse($status, ['error' => $message]);
    }
}
