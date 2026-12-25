import { WIDGET_LOAD_TIMEOUT_MS, waitForTwitterWidgets, getTweetId } from './twitter.js';

const refreshButton = document.getElementById('refresh-button');
const refreshStatus = document.getElementById('refresh-status');
const tweetEmbedShell = document.getElementById('tweet-embed-shell');
const randomCountEl = document.getElementById('random-count');
let activeSlot = document.getElementById('tweet-slot-a');
let stagingSlot = document.getElementById('tweet-slot-b');
let hasActiveTweet = false;
let statusClearTimer;
let displayedRandomCount = (() => {
    const raw = randomCountEl?.textContent?.replace(/,/g, '').trim() ?? '';
    const parsed = Number.parseInt(raw, 10);
    return Number.isFinite(parsed) ? parsed : null;
})();

const RANDOM_COUNT_POLL_INTERVAL_MS = 10000;

const setRandomCount = (count) => {
    if (!randomCountEl || !Number.isFinite(count)) return;
    if (displayedRandomCount !== null && count < displayedRandomCount) return;
    displayedRandomCount = count;
    randomCountEl.textContent = count.toLocaleString();
};

const renderTweetIdOffscreen = async (tweetId) => {
    if (!tweetId) {
        throw new Error('投稿URLからIDを取得できませんでした！');
    }

    const widgets = await waitForTwitterWidgets();
    stagingSlot.replaceChildren();

    const renderedTweet = await new Promise((resolve, reject) => {
        const timeoutId = window.setTimeout(() => {
            reject(new Error('投稿の埋め込みがタイムアウトしました！'));
        }, WIDGET_LOAD_TIMEOUT_MS);

        Promise.resolve(
            widgets.createTweet(tweetId, stagingSlot, {
                align: 'center',
                conversation: 'none',
                dnt: true,
            })
        ).then((result) => {
            window.clearTimeout(timeoutId);
            resolve(result);
        }).catch((error) => {
            window.clearTimeout(timeoutId);
            reject(error);
        });
    });

    if (!renderedTweet) {
        stagingSlot.replaceChildren();
        throw new Error('投稿を埋め込めませんでした！');
    }
};

const showStagedTweet = () => {
    const previousActiveSlot = activeSlot;

    previousActiveSlot.classList.remove('is-active');
    previousActiveSlot.classList.add('is-staging');
    previousActiveSlot.setAttribute('aria-hidden', 'true');

    stagingSlot.classList.remove('is-staging');
    stagingSlot.classList.add('is-active');
    stagingSlot.removeAttribute('aria-hidden');

    activeSlot = stagingSlot;
    stagingSlot = previousActiveSlot;
    hasActiveTweet = true;

    window.requestAnimationFrame(() => {
        stagingSlot.replaceChildren();
    });
};

const setLoadingState = (isLoading) => {
    refreshButton.disabled = isLoading;
    tweetEmbedShell.setAttribute('aria-busy', String(isLoading));

    if (isLoading) {
        window.clearTimeout(statusClearTimer);
        refreshStatus.classList.remove('error');
        refreshStatus.textContent = 'ツイートを読み込んでいます…';
    }
};

const showStatus = (message, isError = false) => {
    window.clearTimeout(statusClearTimer);
    refreshStatus.textContent = message;
    refreshStatus.classList.toggle('error', isError);

    if (!isError) {
        statusClearTimer = window.setTimeout(() => {
            refreshStatus.textContent = '';
        }, 1500);
    }
};

const loadRandomCount = async ({ force = false } = {}) => {
    if (!randomCountEl) return;
    if (!force && displayedRandomCount !== null) return;

    try {
        const res = await fetch('/api/status', {
            cache: 'no-store',
            headers: { Accept: 'application/json' },
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const data = await res.json();
        const item = data.find((obj) => obj.endpoint === '/api/posts/random');
        if (item && Number.isFinite(Number(item.count))) {
            setRandomCount(Number(item.count));
        } else if (displayedRandomCount === null) {
            randomCountEl.textContent = '対象データなし';
        }
    } catch (err) {
        console.error(err);
        if (displayedRandomCount === null) {
            randomCountEl.textContent = '取得失敗';
        }
    }
};

const fetchRandomPostAndEmbed = async (initialTweetId = null) => {
    setLoadingState(true);

    try {
        let tweetId = initialTweetId;
        const isManualReload = !tweetId;
        if (isManualReload) {
            const apiResponse = await fetch('/api/posts/random', {
                cache: 'no-store',
                headers: { Accept: 'application/json' },
            });
            const data = await apiResponse.json();

            if (!apiResponse.ok) {
                throw new Error(data.error || `APIエラー: ${apiResponse.status}`);
            }
            tweetId = getTweetId(data?.url);
            const serverCount = Number.parseInt(apiResponse.headers.get('X-Random-Count') ?? '', 10);
            if (Number.isFinite(serverCount)) {
                setRandomCount(serverCount);
            } else if (displayedRandomCount !== null) {
                setRandomCount(displayedRandomCount + 1);
            }
        }

        await renderTweetIdOffscreen(tweetId);
        showStagedTweet();
        window.clearTimeout(statusClearTimer);
        refreshStatus.classList.remove('error');
        refreshStatus.textContent = '';
    } catch (err) {
        console.error('投稿の取得または埋め込み中にエラーが発生しました！:', err);
        stagingSlot.replaceChildren();
        showStatus(`エラー: ${err.message}`, true);

        if (!hasActiveTweet) {
            activeSlot.innerHTML = '<p class="message error">投稿を表示できませんでした (´・ω・｀)</p>';
        }
    } finally {
        refreshButton.disabled = false;
        tweetEmbedShell.setAttribute('aria-busy', 'false');
    }
};

refreshButton.addEventListener('click', () => fetchRandomPostAndEmbed());

const ssrTweetId = tweetEmbedShell?.dataset?.initialTweetId || null;
fetchRandomPostAndEmbed(ssrTweetId);
loadRandomCount();

window.setInterval(() => {
    if (document.visibilityState === 'visible') {
        loadRandomCount({ force: true });
    }
}, RANDOM_COUNT_POLL_INTERVAL_MS);

document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
        loadRandomCount({ force: true });
    }
});
