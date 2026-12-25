<?php
$updateHistory = [
    '2026年01月04日23時頃：UIを少し変更',
    '2026年01月04日23時頃：12月04日までのツイートが表示されるように更新',
    '2025年12月14日3時頃：足立語録サーチで日付指定が可能になった',
    '2025年8月13日13時頃：APIサーバーとサイトを公開',
];
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
        <section class="contents">
            <p>
                <a href="https://x.com/@adachirei0" target="_blank" rel="noopener noreferrer">足立レイのBot</a>のツイートをランダムに表示したり、検索したりできます。<br>
                ツイートは動的に取得されることなく既にツイートのURLを保存したDBから引っ張ってきます。
            </p>
            <p id="db-stats">
                <?= $e((string) ($dbStatsText ?? 'ツイートデータを読み込み中...')) ?>
            </p>
            <p>
                <b>もちろんですがこのサイトは非公式です。</b>
            </p>
        </section>
        <section class="contents">
            <p>
                ソースコード（GitHub）：<a href="https://github.com/yh2237/AdachiDB/" target="_blank" rel="noopener noreferrer">yh2237/AdachiDB</a><br>
                データーベースリスト（デバック用）：<a href="/db" target="_blank">/db</a><br>
                APIドキュメント：<a href="/docs">/docs</a>
            </p>
        </section>

        <section class="contents">
            <p>
                開発：<a href="https://x.com/2237yh" target="_blank" rel="noopener noreferrer">@2237yh</a> - <a href="https://yh.contact" target="_blank" rel="noopener noreferrer">yh.contact</a><br>
                一部協力：<a href="https://x.com/herrkf" target="_blank" rel="noopener noreferrer">@herrkf</a> - <a href="https://herrkf.com/" target="_blank" rel="noopener noreferrer">herrkf.com</a>
            </p>
            <p>何かあれば <a href="https://x.com/2237yh" target="_blank" rel="noopener noreferrer">@2237yh</a> または <a href="https://yh.contact/contact" target="_blank" rel="noopener noreferrer">yh.contact/contact</a> までお願いします。</p>
        </section>

        <section class="contents">
            <a href="/">Topへ戻る</a>
        </section>

        <hr>

        <section class="update-history">
            <p><b>更新履歴</b></p>
            <ul class="update-history-list">
<?php foreach ($updateHistory as $item): ?>
                <li><?= $e($item) ?></li>
<?php endforeach; ?>
            </ul>
        </section>

        <hr>

        <p><a href="https://mechanicalgirl.jp/" target="_blank" rel="noopener noreferrer">メカニカルガール 公式サイト</a></p>
        <p><a href="https://x.com/adachirei0" target="_blank" rel="noopener noreferrer">@adachirei0</a></p>
