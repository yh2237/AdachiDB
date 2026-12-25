<!DOCTYPE html>
<html lang="ja">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>足立データベースリスト</title>
</head>

<body>
    <header>
        <p>デバック用ですよ</p>
        <p>
            <a href="/">戻る</a>
        </p>
        <div>
            <label for="limit-input">取得件数（最大1000件）:</label>
            <input type="number" id="limit-input" value="200" min="1" max="1000">
            <button id="refresh-btn">取得</button>
        </div>
    </header>
    <table id="db-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>URL</th>
                <th>Embed</th>
                <th>Text</th>
                <th>Status</th>
                <th>Created At</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <script src="/js/db.js"></script>
</body>

</html>
