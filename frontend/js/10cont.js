import { waitForTwitterWidgets, getTweetId } from './twitter.js';

const tweetsContainer = document.getElementById('tweets-container');
const refreshButton = document.getElementById('refresh-button');

const renderFallback = (container, url) => {
    container.replaceChildren();
    const p = document.createElement('p');
    p.className = 'message error';
    p.append('埋め込み表示に失敗しました');
    p.appendChild(document.createElement('br'));
    if (url) {
        const a = document.createElement('a');
        a.href = url;
        a.target = '_blank';
        a.rel = 'noopener noreferrer';
        a.textContent = url;
        p.appendChild(a);
    }
    container.appendChild(p);
};

const fetchRandomPosts = async () => {
    refreshButton.disabled = true;
    tweetsContainer.innerHTML = '<p class="message">読み込み中...</p>';

    try {
        const apiResponse = await fetch('/api/posts/random10', {
            cache: 'no-store',
            headers: { Accept: 'application/json' },
        });
        const data = await apiResponse.json();

        if (!apiResponse.ok) {
            throw new Error(data.error || `APIエラー: ${apiResponse.status}`);
        }

        if (!Array.isArray(data) || data.length === 0) {
            tweetsContainer.innerHTML = '<p class="message">投稿が見つかりませんでした(´・ω・｀)</p>';
            return;
        }

        const widgets = await waitForTwitterWidgets();
        tweetsContainer.replaceChildren();

        await Promise.all(data.map(async (post) => {
            const postDiv = document.createElement('div');
            postDiv.className = 'tweet-item';
            tweetsContainer.appendChild(postDiv);

            const tweetId = getTweetId(post?.url);
            if (!tweetId) {
                renderFallback(postDiv, post?.url);
                return;
            }

            try {
                const rendered = await widgets.createTweet(tweetId, postDiv, {
                    align: 'center',
                    conversation: 'none',
                    dnt: true,
                });
                if (!rendered) {
                    renderFallback(postDiv, post?.url);
                }
            } catch {
                renderFallback(postDiv, post?.url);
            }
        }));
    } catch (err) {
        console.error('投稿の取得または埋め込み中にエラーが発生しました:', err);
        tweetsContainer.innerHTML = `<p class="message error">エラー: ${err.message}</p>`;
    } finally {
        refreshButton.disabled = false;
    }
};

document.addEventListener('DOMContentLoaded', fetchRandomPosts);
refreshButton.addEventListener('click', fetchRandomPosts);
