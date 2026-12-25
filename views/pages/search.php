        <div class="search-form">
            <div class="search-line">
                <label for="search-input">検索：</label>
                <input type="text" id="search-input" placeholder="キーワードを入力..." class="search-input">
            </div>
            <div class="search-line">
                <label for="from-input">日付範囲：</label>
                <input type="date" id="from-input" class="search-date">
                〜
                <input type="date" id="to-input" class="search-date">
            </div>
            <div class="search-line">
                <label for="limit-input">表示件数：</label>
                <input type="number" id="limit-input" class="search-input search-input-narrow" value="100" min="1" max="50000">
            </div>
        </div>

        <div id="search-summary" class="search-summary"></div>

        <div id="search-results" class="search-results-list"></div>
