# AdachiDB

足立レイのツイートをランダム表示、検索するためのAPIサーバーおよびフロントエンド

## セットアップ

### インストール

```bash
# FrankenPHP install
curl https://frankenphp.dev/install.sh | sh
sudo mv frankenphp /usr/local/bin/

# Repository clone
git clone https://github.com/yh2237/AdachiDB.git
cd AdachiDB
```

PostgreSQLの接続情報を `.env` に記載する。

```env
PGHOST=127.0.0.1
PGPORT=5432
PGDATABASE=adachidb
PGUSER=postgres
PGPASSWORD=your_password
```

### テーブル初期化

```bash
frankenphp php-cli cli.php init-db
```

### サーバー起動

```bash
frankenphp run --config Caddyfile
```

## コマンド

```bash
frankenphp php-cli cli.php collect              # 収集（since あり）
frankenphp php-cli cli.php collect --full       # since なしで直近20件を全件チェック・補完
frankenphp php-cli cli.php collect --pages=10   # カーソルで過去10ページ分（約200件）を遡って回収
frankenphp php-cli cli.php collect --dry-run    # DBに書き込まず未登録ツイートだけ確認（READ-ONLY）
frankenphp php-cli cli.php collect --no-replies # リプライを除外して収集
frankenphp php-cli cli.php gaps --year=2026     # DB上の月別件数と空き区間を確認（READ-ONLY）
frankenphp php-cli cli.php init-db              # posts / access_counts テーブルを作成
frankenphp php-cli cli.php delete <url>         # 指定URLをDBから削除
```

## エンドポイント

- `GET /api/posts/random` — ランダムなツイートを 1 件取得
- `GET /api/posts/random10` — ランダムなツイートを 10 件取得
- `GET /api/posts/search?q={query}&from={YYYY-MM-DD}&to={YYYY-MM-DD}&limit={limit}` — 本文検索
- `GET /api/posts/id?id={id}` — 指定 ID のツイートを取得
- `GET /api/posts/all?limit={limit}` — ID 降順でツイートを取得
- `GET /api/posts/export?format={json|csv|yml|yaml}&type={full|text|url|embed|meta}&fields={...}&from={...}&to={...}&limit={...}&all={true|1|yes|on}` — ファイルダウンロード
- `POST /api/posts/add` — ツイート URL を追加（`{ "url": "https://x.com/adachirei0/status/..." }`）。
- `GET /api/posts/count` — 総ツイート数を取得
- `GET /api/posts/date-range` — 最古・最新の投稿日時を取得
- `GET /api/posts/status-counts` — 未処理件数サマリーを取得
- `GET /api/status` — エンドポイント別アクセス数を取得