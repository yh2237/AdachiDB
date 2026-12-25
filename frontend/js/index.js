import { WIDGET_LOAD_TIMEOUT_MS, waitForTwitterWidgets, getTweetId } from './twitter.js';

const refreshButton = document.getElementById('refresh-button');
const refreshStatus = document.getElementById('refresh-status');
const tweetEmbedShell = document.getElementById('tweet-embed-shell');
const randomCountEl = document.getElementById('random-count');
let activeSlot = document.getElementById('tweet-slot-a');
let stagingSlot = document.getElementById('tweet-slot-b');
let hasActiveTweet = false;
let statusClearTimer;

const renderTweetOffscreen = async (post) => {
    const tweetId = getTweetId(post?.url);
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

const loadRandomCount = async () => {
    if (!randomCountEl) return;

    try {
        const res = await fetch('/api/status');
        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const data = await res.json();
        const item = data.find((obj) => obj.endpoint === '/api/posts/random');
        randomCountEl.textContent = item ? item.count.toLocaleString() : '対象データなし';
    } catch (err) {
        console.error(err);
        randomCountEl.textContent = '取得失敗';
    }
};

const fetchRandomPostAndEmbed = async () => {
    setLoadingState(true);

    try {
        const apiResponse = await fetch('/api/posts/random', {
            cache: 'no-store',
            headers: { Accept: 'application/json' },
        });
        const data = await apiResponse.json();

        if (!apiResponse.ok) {
            throw new Error(data.error || `APIエラー: ${apiResponse.status}`);
        }

        await renderTweetOffscreen(data);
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

document.addEventListener('DOMContentLoaded', () => {
    fetchRandomPostAndEmbed();
    loadRandomCount();
});
refreshButton.addEventListener('click', fetchRandomPostAndEmbed);
