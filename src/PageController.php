<?php

declare(strict_types=1);

namespace AdachiDB;

final class PageController
{
    public static function handle(): void
    {
        if (!(bool) Config::get('server.frontend', true)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Not Found';
            return;
        }

        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($method !== 'GET' && $method !== 'HEAD') {
            self::renderError(405);
            return;
        }

        $rawUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($rawUri, PHP_URL_PATH);
        $path = is_string($path) ? rtrim($path, '/') : '/';
        if ($path === '') {
            $path = '/';
        }

        $pages = self::pageDefinitions();
        if (!isset($pages[$path])) {
            self::renderError(404);
            return;
        }

        StatsTracker::track('site_access');

        $page = $pages[$path];
        if (!empty($page['standalone'])) {
            http_response_code(200);
            header('Content-Type: text/html; charset=utf-8');
            if ($method === 'HEAD') {
                return;
            }
            require self::viewsDir() . '/pages/' . $page['view'] . '.php';
            return;
        }

        if ($method !== 'HEAD') {
            $page['vars'] = self::buildPageVars($path);
        }

        self::renderLayout(200, $page, $method === 'HEAD');
    }

    /**
     * @return array<string, mixed>
     */
    private static function buildPageVars(string $path): array
    {
        if ($path === '/') {
            $initialTweetId = null;
            $randomCount = null;
            try {
                $post = ApiController::fetchRandomPost();
                if ($post !== null && is_string($post['url'] ?? null)) {
                    $initialTweetId = Url::extractTweetId($post['url']);
                    $randomCount = StatsTracker::incrementAndGet('/api/posts/random');
                }
                if ($randomCount === null) {
                    $randomCount = StatsTracker::getRandomCount();
                }
            } catch (\Throwable $e) {
                error_log("[WARN] [PageController] home SSR preload failed: {$e->getMessage()}");
            }
            return [
                'initialTweetId' => $initialTweetId,
                'randomCount' => $randomCount,
            ];
        }

        if ($path === '/about') {
            $dbStatsText = 'ツイート数の取得に失敗しました。';
            try {
                $summary = ApiController::fetchSummaryStats();
                $fmt = static function (?string $str): string {
                    if ($str === null || $str === '') {
                        return '不明';
                    }
                    $ts = strtotime($str);
                    return $ts !== false ? date('Y年n月j日', $ts) : '不明';
                };
                $dbStatsText = sprintf(
                    '%sから%sまでの%s件のツイートが保存されています。',
                    $fmt($summary['oldest']),
                    $fmt($summary['newest']),
                    number_format($summary['count'])
                );
            } catch (\Throwable $e) {
                error_log("[WARN] [PageController] about SSR stats failed: {$e->getMessage()}");
            }
            return ['dbStatsText' => $dbStatsText];
        }

        return [];
    }

    public static function renderError(int $statusCode): void
    {
        $meta = match ($statusCode) {
            403 => [
                'heading' => '403 Forbidden',
                'title' => '403 Forbidden - 足立データベース',
                'description' => 'このページへのアクセスは許可されていません。',
                'message' => 'アクセスが拒否されました、お探しのページへのアクセスは許可されていません',
            ],
            404 => [
                'heading' => '404 Not Found',
                'title' => '404 Not Found - 足立データベース',
                'description' => 'お探しのページは見つかりませんでした。',
                'message' => 'お探しのページは削除されたか、URLが間違っている可能性があります',
            ],
            default => [
                'heading' => '500 Internal Server Error',
                'title' => '500 Internal Server Error - 足立データベース',
                'description' => 'サーバー内部で問題が発生しました。',
                'message' => 'サーバー内部で問題が発生しました、時間をおいて再度お試しください',
            ],
        };

        $code = in_array($statusCode, [403, 404, 500], true) ? $statusCode : 500;
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        self::renderLayout($statusCode, [
            'view' => 'error',
            'title' => $meta['title'],
            'description' => $meta['description'],
            'ogDescription' => '足立レイのツイートがすべてまとめられた非公式のデーターベースサイトです。',
            'ogSiteName' => '足立データベース - ランダム足立語録',
            'canonicalPath' => "/{$code}",
            'robots' => 'noindex, nofollow',
            'activeNav' => '/',
            'wrapperTag' => 'main',
            'wrapperClass' => 'error-content',
            'showFooter' => false,
            'scripts' => [],
            'twitterWidgets' => false,
            'vars' => [
                'heading' => $meta['heading'],
                'message' => $meta['message'],
            ],
        ], $method === 'HEAD');
    }

    /**
     * @param array<string, mixed> $page
     */
    private static function renderLayout(int $statusCode, array $page, bool $headOnly = false): void
    {
        http_response_code($statusCode);
        header('Content-Type: text/html; charset=utf-8');
        if ($headOnly) {
            return;
        }

        $viewsDir = self::viewsDir();
        $vars = $page['vars'] ?? [];

        ob_start();
        (static function (string $__viewFile, array $__vars): void {
            extract($__vars, EXTR_SKIP);
            require $__viewFile;
        })($viewsDir . '/pages/' . $page['view'] . '.php', $vars);
        $content = (string) ob_get_clean();

        $title = (string) ($page['title'] ?? '足立データベース');
        $description = (string) ($page['description'] ?? '');
        $ogDescription = (string) ($page['ogDescription'] ?? $description);
        $ogSiteName = (string) ($page['ogSiteName'] ?? $title);
        $canonicalPath = (string) ($page['canonicalPath'] ?? '/');
        $siteUrl = (string) Config::get('server.url', 'https://adachidb.net');
        $robots = $page['robots'] ?? null;
        $activeNav = (string) ($page['activeNav'] ?? '');
        $wrapperTag = (string) ($page['wrapperTag'] ?? 'div');
        $wrapperClass = (string) ($page['wrapperClass'] ?? 'main-content');
        $showFooter = (bool) ($page['showFooter'] ?? true);
        $modulePreloads = $page['modulePreloads'] ?? [];
        $scripts = $page['scripts'] ?? [];
        $twitterWidgets = (bool) ($page['twitterWidgets'] ?? false);
        $twitterWidgetsId = (bool) ($page['twitterWidgetsId'] ?? false);

        require $viewsDir . '/layout.php';
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function pageDefinitions(): array
    {
        return [
            '/' => [
                'view' => 'home',
                'title' => '足立データベース - ランダム足立語録',
                'description' => '足立レイの過去ツイートをデータベースからランダムに1件表示します。語句・日付検索や公開APIも利用できる非公式アーカイブです。',
                'ogDescription' => '足立レイの過去ツイートをデータベースからランダムに1件表示します。',
                'ogSiteName' => '足立データベース - ランダム足立語録',
                'canonicalPath' => '/',
                'activeNav' => '/',
                'wrapperClass' => 'main-content',
                'modulePreloads' => ['/js/twitter.js'],
                'scripts' => ['/js/index.js'],
                'twitterWidgets' => true,
                'twitterWidgetsId' => true,
            ],
            '/10cont' => [
                'view' => '10cont',
                'title' => '足立データベース - ランダム足立語録10連版',
                'description' => '足立レイの過去ツイートをデータベースからランダムに10件まとめて表示する、足立データベースの10連版です。',
                'ogDescription' => '足立レイの過去ツイートをランダムに10件まとめて表示します。',
                'ogSiteName' => '足立データベース - ランダム足立語録10連版',
                'canonicalPath' => '/10cont',
                'activeNav' => '/10cont',
                'wrapperClass' => 'main-content-wide',
                'modulePreloads' => ['/js/twitter.js'],
                'scripts' => ['/js/10cont.js'],
                'twitterWidgets' => true,
            ],
            '/search' => [
                'view' => 'search',
                'title' => '足立データベース - 足立語録サーチ',
                'description' => '足立レイの過去ツイートをキーワードと日付範囲で検索できます。表示件数を指定して発言を探せる非公式アーカイブです。',
                'ogDescription' => '足立レイの過去ツイートをキーワードと日付範囲で検索できます。',
                'ogSiteName' => '足立データベース - 足立語録サーチ',
                'canonicalPath' => '/search',
                'activeNav' => '/search',
                'wrapperClass' => 'main-content',
                'scripts' => ['/js/search.js'],
            ],
            '/about' => [
                'view' => 'about',
                'title' => '足立データベース - このサイトについて',
                'description' => '足立データベースの収録内容、データの取得方法、公開API、運営者、更新履歴について説明します。',
                'ogDescription' => '足立データベースの仕組み、公開API、運営者、更新履歴について説明します。',
                'ogSiteName' => '足立データベース - このサイトについて',
                'canonicalPath' => '/about',
                'activeNav' => '/about',
                'wrapperClass' => 'main-content-left',
                'scripts' => [],
                'twitterWidgets' => true,
            ],
            '/docs' => [
                'view' => 'docs',
                'title' => '足立データベース - APIドキュメント',
                'description' => '足立レイの投稿データをランダム取得、検索、エクスポートできる足立データベースAPIの仕様と実行例です。',
                'ogDescription' => '足立データベースAPIの仕様、パラメータ、実行例を掲載しています。',
                'ogSiteName' => '足立データベース',
                'canonicalPath' => '/docs',
                'activeNav' => '',
                'wrapperTag' => 'main',
                'wrapperClass' => 'docs-content',
                'scripts' => ['/js/docs.js'],
            ],
            '/db' => [
                'view' => 'db',
                'standalone' => true,
            ],
        ];
    }

    private static function viewsDir(): string
    {
        return Config::rootDir() . DIRECTORY_SEPARATOR . 'views';
    }
}
