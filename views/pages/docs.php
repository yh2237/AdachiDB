
        <section class="docs-section">
            <div class="endpoint-header">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/posts/random</span>
            </div>
            <p class="section-description">
                ランダムな足立レイの投稿を1件取得します。
            </p>

            <div class="subsection-label">リクエスト例</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl "https://adachidb.net/api/posts/random"</code></pre>
            </div>

            <div class="subsection-label">レスポンス例</div>
            <div class="code-block">
                <div class="code-header"><span>JSON（実際のレスポンス）</span></div>
                <pre><code id="response-random">読み込み中...</code></pre>
            </div>
        </section>

        <section class="docs-section">
            <div class="endpoint-header">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/posts/random10</span>
            </div>
            <p class="section-description">
                ランダムな足立レイの投稿を10件取得します。
            </p>

            <div class="subsection-label">リクエスト例</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl "https://adachidb.net/api/posts/random10"</code></pre>
            </div>

            <div class="subsection-label">レスポンス例</div>
            <div class="code-block">
                <div class="code-header"><span>JSON（実際のレスポンス）</span></div>
                <pre><code id="response-random10">読み込み中...</code></pre>
            </div>
        </section>

        <section class="docs-section">
            <div class="endpoint-header">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/posts/search</span>
            </div>
            <p class="section-description">
                ツイート本文を検索し、一致するツイートを返します。
            </p>

            <div class="subsection-label">パラメータ</div>
            <table class="params-table">
                <thead>
                    <tr>
                        <th>パラメータ</th>
                        <th>必須</th>
                        <th>説明</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="param-name">q</span></td>
                        <td><span class="param-required required">必須</span></td>
                        <td>検索キーワード（200文字以内）</td>
                    </tr>
                    <tr>
                        <td><span class="param-name">limit</span></td>
                        <td><span class="param-required optional">任意</span></td>
                        <td>取得件数（デフォルト: 100、最大: 50000）</td>
                    </tr>
                    <tr>
                        <td><span class="param-name">from</span></td>
                        <td><span class="param-required optional">任意</span></td>
                        <td>検索開始日（例: 2024-01-01）</td>
                    </tr>
                    <tr>
                        <td><span class="param-name">to</span></td>
                        <td><span class="param-required optional">任意</span></td>
                        <td>検索終了日（例: 2024-12-31）</td>
                    </tr>
                </tbody>
            </table>

            <div class="subsection-label">リクエスト例</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl "https://adachidb.net/api/posts/search?q=おはよう&limit=10"</code></pre>
            </div>

            <div class="subsection-label">レスポンス例</div>
            <div class="code-block">
                <div class="code-header"><span>JSON（実際のレスポンス / limit=3）</span></div>
                <pre><code id="response-search">読み込み中...</code></pre>
            </div>
        </section>

        <section class="docs-section">
            <div class="endpoint-header">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/posts/id</span>
            </div>
            <p class="section-description">
                指定したIDのツイートを取得します。
            </p>

            <div class="subsection-label">パラメータ</div>
            <table class="params-table">
                <thead>
                    <tr>
                        <th>パラメータ</th>
                        <th>必須</th>
                        <th>説明</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="param-name">id</span></td>
                        <td><span class="param-required required">必須</span></td>
                        <td>データベース上のツイートID（数値）</td>
                    </tr>
                </tbody>
            </table>

            <div class="subsection-label">リクエスト例</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl "https://adachidb.net/api/posts/id?id=1"</code></pre>
            </div>

            <div class="subsection-label">レスポンス例</div>
            <div class="code-block">
                <div class="code-header"><span>JSON（実際のレスポンス）</span></div>
                <pre><code id="response-id">読み込み中...</code></pre>
            </div>
        </section>

        

        <section class="docs-section">
            <div class="endpoint-header">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/posts/all</span>
            </div>
            <p class="section-description">
                全ツイートを新しい順に取得します。
            </p>

            <div class="subsection-label">パラメータ</div>
            <table class="params-table">
                <thead>
                    <tr>
                        <th>パラメータ</th>
                        <th>必須</th>
                        <th>説明</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="param-name">limit</span></td>
                        <td><span class="param-required optional">任意</span></td>
                        <td>取得件数（デフォルト: 200、最大: 50000）</td>
                    </tr>
                </tbody>
            </table>

            <div class="subsection-label">リクエスト例</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl "https://adachidb.net/api/posts/all?limit=50"</code></pre>
            </div>
        </section>

        <section class="docs-section">
            <div class="endpoint-header">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/posts/count</span>
            </div>
            <p class="section-description">
                データベースに保存されているツイートの総数を返します。
            </p>

            <div class="subsection-label">リクエスト例</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl "https://adachidb.net/api/posts/count"</code></pre>
            </div>

            <div class="subsection-label">レスポンス例</div>
            <div class="code-block">
                <div class="code-header"><span>JSON（実際のレスポンス）</span></div>
                <pre><code id="response-count">読み込み中...</code></pre>
            </div>
        </section>

        <section class="docs-section">
            <div class="endpoint-header">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/posts/date-range</span>
            </div>
            <p class="section-description">
                保存されているツイートの最古・最新の日付を返します。
            </p>

            <div class="subsection-label">リクエスト例</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl "https://adachidb.net/api/posts/date-range"</code></pre>
            </div>

            <div class="subsection-label">レスポンス例</div>
            <div class="code-block">
                <div class="code-header"><span>JSON（実際のレスポンス）</span></div>
                <pre><code id="response-date-range">読み込み中...</code></pre>
            </div>
        </section>

        <section class="docs-section">
            <div class="endpoint-header">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/posts/status-counts</span>
            </div>
            <p class="section-description">
                oEmbed未取得・本文未取得・日付未取得のツイート数を一度に返します。
            </p>

            <div class="subsection-label">リクエスト例</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl "https://adachidb.net/api/posts/status-counts"</code></pre>
            </div>

            <div class="subsection-label">レスポンス例</div>
            <div class="code-block">
                <div class="code-header"><span>JSON（実際のレスポンス）</span></div>
                <pre><code id="response-status-counts">読み込み中...</code></pre>
            </div>
        </section>

        <section class="docs-section">
            <div class="endpoint-header">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/posts/export</span>
            </div>
            <p class="section-description">
                ツイートデータを条件付きで抽出し、JSON / CSV / YML ファイルとしてダウンロードします。
            </p>

            <div class="subsection-label">パラメータ</div>
            <table class="params-table">
                <thead>
                    <tr>
                        <th>パラメータ</th>
                        <th>必須</th>
                        <th>説明</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="param-name">format</span></td>
                        <td><span class="param-required optional">任意</span></td>
                        <td>出力形式（json / csv / yml / yaml、デフォルト: json）</td>
                    </tr>
                    <tr>
                        <td><span class="param-name">type</span></td>
                        <td><span class="param-required optional">任意</span></td>
                        <td>取得項目セット（full / text / url / embed / meta、デフォルト: full）</td>
                    </tr>
                    <tr>
                        <td><span class="param-name">fields</span></td>
                        <td><span class="param-required optional">任意</span></td>
                        <td>取得項目を個別指定（例: id,text,createdAt）。指定時は type より優先</td>
                    </tr>
                    <tr>
                        <td><span class="param-name">from</span></td>
                        <td><span class="param-required optional">任意</span></td>
                        <td>取得開始日（createdAt の下限、例: 2024-01-01）</td>
                    </tr>
                    <tr>
                        <td><span class="param-name">to</span></td>
                        <td><span class="param-required optional">任意</span></td>
                        <td>取得終了日（createdAt の上限、例: 2024-12-31）</td>
                    </tr>
                    <tr>
                        <td><span class="param-name">limit</span></td>
                        <td><span class="param-required optional">任意</span></td>
                        <td>取得件数（デフォルト: 50000、最大: 50000）</td>
                    </tr>
                    <tr>
                        <td><span class="param-name">all</span></td>
                        <td><span class="param-required optional">任意</span></td>
                        <td>true / 1 / yes / on のいずれかで limit を無視して全件取得</td>
                    </tr>
                </tbody>
            </table>

            <div class="subsection-label">リクエスト例（CSV）</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl -o posts.csv "https://adachidb.net/api/posts/export?format=csv&type=text&from=2024-01-01&to=2024-12-31&limit=1000"</code></pre>
            </div>

            <div class="subsection-label">リクエスト例（YML, fields 指定）</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl -o posts.yml "https://adachidb.net/api/posts/export?format=yml&fields=id,url,createdAt&limit=500"</code></pre>
            </div>

            <div class="subsection-label">リクエスト例（全件ダウンロード）</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl -o posts-all.json "https://adachidb.net/api/posts/export?format=json&all=true"</code></pre>
            </div>
        </section>

        <section class="docs-section" id="post-add">
            <div class="endpoint-header">
                <span class="endpoint-method post">POST</span>
                <span class="endpoint-path">/api/posts/add</span>
            </div>
            <p class="section-description">
                足立レイ（@adachirei0）の投稿URLをデータベースに追加します。
            </p>

            <div class="subsection-label">リクエストボディ</div>
            <table class="params-table">
                <thead>
                    <tr>
                        <th>フィールド</th>
                        <th>必須</th>
                        <th>説明</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="param-name">url</span></td>
                        <td><span class="param-required required">必須</span></td>
                        <td>追加する @adachirei0 の投稿URL（x.com または twitter.com）</td>
                    </tr>
                </tbody>
            </table>

            <div class="subsection-label">リクエスト例</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl -X POST "https://adachidb.net/api/posts/add" \
  -H "Content-Type: application/json" \
  -d '{"url": "https://x.com/adachirei0/status/1800000000000000000"}'</code></pre>
            </div>

            <div class="subsection-label">レスポンス例（201 Created）</div>
            <div class="code-block">
                <div class="code-header"><span>JSON（サンプル）</span></div>
                <pre><code>{
    "id": 81162,
    "url": "https://x.com/adachirei0/status/1800000000000000000",
    "embed": null,
    "text": "ツイート本文...",
    "status": "ok",
    "createdAt": "2024-06-10 12:00:00"
}</code></pre>
            </div>

            <div class="subsection-label">エラーレスポンス</div>
            <table class="params-table">
                <thead>
                    <tr>
                        <th>ステータス</th>
                        <th>説明</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="status-code status-400">400</span></td>
                        <td>URLが不正、または @adachirei0 の投稿URLではない</td>
                    </tr>
                    <tr>
                        <td><span class="status-code status-409">409</span></td>
                        <td>URLがすでにデータベースに存在する</td>
                    </tr>
                </tbody>
            </table>
        </section>

        <section class="docs-section">
            <div class="endpoint-header">
                <span class="endpoint-method get">GET</span>
                <span class="endpoint-path">/api/status</span>
            </div>
            <p class="section-description">
                APIおよびサイトへのアクセス数を返します。
            </p>

            <div class="subsection-label">リクエスト例</div>
            <div class="code-block">
                <div class="code-header"><span>bash</span></div>
                <pre><code>curl "https://adachidb.net/api/status"</code></pre>
            </div>

            <div class="subsection-label">レスポンス例</div>
            <div class="code-block">
                <div class="code-header"><span>JSON（実際のレスポンス）</span></div>
                <pre><code id="response-status">読み込み中...</code></pre>
            </div>
        </section>
