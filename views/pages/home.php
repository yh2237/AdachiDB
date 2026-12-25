<?php
/**
 * @var string|null $initialTweetId
 * @var int|null    $randomCount
 */
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$tweetAttr = is_string($initialTweetId ?? null) && $initialTweetId !== ''
    ? ' data-initial-tweet-id="' . $e($initialTweetId) . '"'
    : '';
$countText = is_int($randomCount ?? null) ? number_format($randomCount) : '';
?>
        <div id="tweet-embed-shell" class="tweet-embed-shell" aria-busy="true"<?= $tweetAttr ?>>
            <div id="tweet-slot-a" class="tweet-embed-container tweet-embed-slot is-active">
                <p class="message">読み込み中…</p>
            </div>
            <div id="tweet-slot-b" class="tweet-embed-container tweet-embed-slot is-staging" aria-hidden="true"></div>
        </div>

        <section class="contents">
            <div>今までに <span id="random-count"><?= $e($countText) ?></span> 回ツイートが再読み込みされました</div>
        </section>

        <section class="tweet-controls">
            <button id="refresh-button" class="refresh-button" type="button">
                再読み込み
            </button>
            <p id="refresh-status" class="tweet-refresh-status" role="status" aria-live="polite"></p>
        </section>

        <section class="contents">
            <a href="https://twitter.com/adachirei0?ref_src=twsrc%5Etfw" class="twitter-follow-button"
                data-show-count="false">Follow @adachirei0</a>
        </section>
