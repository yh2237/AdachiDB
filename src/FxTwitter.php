<?php

declare(strict_types=1);

namespace AdachiDB;

final class FxTwitter
{
    private const BASE_URL = 'https://api.fxtwitter.com';
    private const USER_AGENT = 'AdachiDB/2.0 (+https://adachidb.net)';
    private const MAX_RETRIES = 3;

    /**
     * Fetch recent statuses for a handle via FxTwitter v2 API.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function fetchUserStatuses(
        string $handle,
        ?int $since = null,
        bool $withReplies = true
    ): array {
        return self::fetchUserStatusesPage($handle, $since, $withReplies)['results'];
    }

    /**
     * Fetch one timeline page with pagination cursor via FxTwitter v2 API.
     *
     * @return array{results: array<int, array<string, mixed>>, nextCursor: string|null}
     */
    public static function fetchUserStatusesPage(
        string $handle,
        ?int $since = null,
        bool $withReplies = true,
        ?string $cursor = null
    ): array {
        $query = [];
        if ($withReplies) {
            $query['with_replies'] = 'true';
        }
        if ($cursor !== null && $cursor !== '') {
            $query['cursor'] = $cursor;
        } elseif ($since !== null && $since > 0) {
            $query['since'] = (string) $since;
        }

        $url = self::BASE_URL . '/2/profile/' . rawurlencode($handle) . '/statuses';
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        $response = self::requestJson($url);
        if ($response['status'] === 204) {
            return ['results' => [], 'nextCursor' => null];
        }

        $data = $response['body'];
        if (!is_array($data) || !isset($data['results']) || !is_array($data['results'])) {
            throw new \RuntimeException('Unexpected FxTwitter timeline response format');
        }

        $nextCursor = null;
        if (isset($data['cursor']['bottom']) && is_string($data['cursor']['bottom']) && $data['cursor']['bottom'] !== '') {
            $nextCursor = $data['cursor']['bottom'];
        }

        return [
            'results' => $data['results'],
            'nextCursor' => $nextCursor,
        ];
    }

    /**
     * Fetch a single status by tweet ID via FxTwitter v2 API.
     *
     * @return array<string, mixed>|null
     */
    public static function fetchStatus(string $tweetId): ?array
    {
        $url = self::BASE_URL . '/2/status/' . rawurlencode($tweetId);
        try {
            $response = self::requestJson($url, timeoutSeconds: 5, maxRetries: 1);
        } catch (\Throwable) {
            return null;
        }

        if ($response['status'] !== 200 || !is_array($response['body'])) {
            return null;
        }

        $body = $response['body'];
        if (isset($body['status']) && is_array($body['status'])) {
            return $body['status'];
        }
        if (isset($body['tweet']) && is_array($body['tweet'])) {
            return $body['tweet'];
        }
        return null;
    }

    /**
     * @return array{status: int, body: array<string, mixed>|null}
     */
    private static function requestJson(
        string $url,
        int $timeoutSeconds = 15,
        int $maxRetries = self::MAX_RETRIES
    ): array {
        $lastError = 'Unknown error';

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            $ch = curl_init($url);
            if ($ch === false) {
                throw new \RuntimeException('Failed to initialize cURL');
            }

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => $timeoutSeconds,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'User-Agent: ' . self::USER_AGENT,
                ],
            ]);

            $raw = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);

            if ($raw === false) {
                $lastError = "cURL error: {$curlErr}";
            } elseif ($httpCode === 204) {
                return ['status' => 204, 'body' => null];
            } elseif ($httpCode >= 200 && $httpCode < 300) {
                $decoded = json_decode((string) $raw, true);
                if (is_array($decoded)) {
                    return ['status' => $httpCode, 'body' => $decoded];
                }
                $lastError = 'Invalid JSON response from FxTwitter';
            } elseif ($httpCode >= 500 || $httpCode === 429 || $httpCode === 404) {
                $lastError = "FxTwitter HTTP {$httpCode}";
            } else {
                throw new \RuntimeException("FxTwitter returned HTTP {$httpCode} for {$url}");
            }

            if ($attempt < $maxRetries) {
                sleep($attempt * 2);
            }
        }

        throw new \RuntimeException("FxTwitter request failed after {$maxRetries} attempts: {$lastError}");
    }
}
