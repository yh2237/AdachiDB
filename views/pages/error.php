<?php
/**
 * @var string $heading
 * @var string $message
 */
$e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
        <div class="static-page-container">
            <h2><?= $e($heading) ?></h2>
            <hr>
            <p><?= $e($message) ?></p>
            <p>とりあえず私が書いた足立でも見て落ち着いてください</p>
            <p><img src="/img/zumo_nui.jpg" alt="私が書いた足立" class="error-image"></p>
        </div>
        <div class="static-page-container">
            <a href="/">トップに戻る</a>
        </div>
