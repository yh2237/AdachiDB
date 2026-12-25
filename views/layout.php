<?php
/**
 * Shared layout template for AdachiDB pages.
 *
 * Expected variables:
 * @var string      $title
 * @var string      $description
 * @var string      $ogDescription
 * @var string      $ogSiteName
 * @var string      $canonicalPath
 * @var string      $siteUrl
 * @var string|null $robots
 * @var string      $activeNav
 * @var string      $wrapperTag
 * @var string      $wrapperClass
 * @var bool        $showFooter
 * @var array       $scripts
 * @var bool        $twitterWidgets
 * @var bool        $twitterWidgetsId
 * @var string      $content
 */

$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$canonicalUrl = rtrim($siteUrl, '/') . ($canonicalPath === '/' ? '/' : '/' . ltrim($canonicalPath, '/'));
$ogImage = rtrim($siteUrl, '/') . '/img/ogp.png';

$navItems = [
    ['href' => '/', 'label' => 'ランダム足立語録', 'external' => false],
    ['href' => '/10cont', 'label' => 'ランダム足立語録10連版', 'external' => false],
    ['href' => '/search', 'label' => '足立語録サーチ', 'external' => false],
    ['href' => 'https://bot.adachidb.net/', 'label' => '足立レイ読み上げBot', 'external' => true],
    ['href' => '/about', 'label' => 'このサイトについて', 'external' => false],
];
?>
<!DOCTYPE html>
<html lang="ja">

<head>
    <meta name="google-site-verification" content="eKoRTvvjvKuWok8ieS6FOGkAzAsj5XzT2vIZzCI6ZSI">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title) ?></title>
    <meta name="description" content="<?= $e($description) ?>">
<?php if ($robots !== null): ?>
    <meta name="robots" content="<?= $e($robots) ?>">
<?php else: ?>
    <link rel="canonical" href="<?= $e($canonicalUrl) ?>">
<?php endif; ?>

    <meta property="og:title" content="<?= $e($title) ?>">
    <meta property="og:description" content="<?= $e($ogDescription) ?>">
    <meta property="og:site_name" content="<?= $e($ogSiteName) ?>">
    <meta property="og:type" content="article">
    <meta property="og:url" content="<?= $e($canonicalUrl) ?>">
    <meta property="og:image" content="<?= $e($ogImage) ?>">

    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?= $e($title) ?>">
    <meta name="twitter:description" content="<?= $e($ogDescription) ?>">
    <meta name="twitter:image" content="<?= $e($ogImage) ?>">

    <link rel="stylesheet" href="/css/base.css">
    <link rel="stylesheet" href="/css/pages.css">
<?php foreach ($modulePreloads as $preloadHref): ?>
    <link rel="modulepreload" href="<?= $e($preloadHref) ?>">
<?php endforeach; ?>
<?php if ($twitterWidgets): ?>
    <link rel="preconnect" href="https://platform.twitter.com" crossorigin>
    <link rel="preconnect" href="https://syndication.twitter.com" crossorigin>
<?php endif; ?>
    <link rel="icon" href="/img/favicon.ico">
</head>

<body>
    <header class="header">
        <div class="header-inner">
            <h4>足立データベース</h4>
            <a href="/" class="header-logo-link"><img src="/img/banner.png" alt="足立データベース" class="header-banner"></a>

            <nav class="header-nav" aria-label="メインナビゲーション">
                <ul class="header-nav-list">
<?php foreach ($navItems as $item): ?>
<?php $isSelected = !$item['external'] && $item['href'] === $activeNav; ?>
                    <li class="header-nav-item<?= $isSelected ? ' select' : '' ?>">
                        <a href="<?= $e($item['href']) ?>"<?= $item['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= $e($item['label']) ?></a>
                    </li>
<?php endforeach; ?>
                </ul>
            </nav>
        </div>
    </header>

    <nav class="slide-menu" id="slide-menu" aria-label="モバイルナビゲーション">
        <ul>
<?php foreach ($navItems as $item): ?>
<?php $isSelected = !$item['external'] && $item['href'] === $activeNav; ?>
            <li class="slide-menu-item<?= $isSelected ? ' select' : '' ?>">
                <a href="<?= $e($item['href']) ?>"<?= $item['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= $e($item['label']) ?></a>
            </li>
<?php endforeach; ?>
        </ul>
    </nav>

    <<?= $wrapperTag ?><?= $wrapperClass !== '' ? ' class="' . $e($wrapperClass) . '"' : '' ?>>
<?= $content ?>
<?php if ($showFooter): ?>
        <nav class="site-footer-nav" aria-label="サイト情報">
            <a href="/about">このサイトについて</a><span aria-hidden="true">|</span><a href="/docs">APIドキュメント</a>
        </nav>

        <footer class="site-footer">
            <p>© 2025 yh</p>
        </footer>
<?php endif; ?>
    </<?= $wrapperTag ?>>

<?php foreach ($scripts as $script): ?>
<?php if (is_array($script)): ?>
    <script<?= !empty($script['type']) ? ' type="' . $e($script['type']) . '"' : '' ?> src="<?= $e($script['src']) ?>"></script>
<?php else: ?>
    <script type="module" src="<?= $e($script) ?>"></script>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($twitterWidgets): ?>
    <script<?= $twitterWidgetsId ? ' id="twitter-wjs"' : '' ?> async src="https://platform.twitter.com/widgets.js" charset="utf-8"></script>
<?php endif; ?>
</body>

</html>
