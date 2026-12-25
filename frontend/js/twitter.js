export const WIDGET_LOAD_TIMEOUT_MS = 12000;

export const waitForTwitterWidgets = () => {
    if (window.twttr?.widgets?.createTweet) {
        return Promise.resolve(window.twttr.widgets);
    }

    if (!document.getElementById('twitter-wjs')) {
        const script = document.createElement('script');
        script.id = 'twitter-wjs';
        script.src = 'https://platform.twitter.com/widgets.js';
        script.async = true;
        script.charset = 'utf-8';
        document.head.appendChild(script);
    }

    return new Promise((resolve, reject) => {
        const startedAt = Date.now();

        const check = () => {
            if (window.twttr?.widgets?.createTweet) {
                resolve(window.twttr.widgets);
                return;
            }
            if (Date.now() - startedAt >= WIDGET_LOAD_TIMEOUT_MS) {
                reject(new Error('Xの埋め込み機能を読み込めませんでした！'));
                return;
            }
            window.setTimeout(check, 50);
        };

        check();
    });
};

export const getTweetId = (url) => {
    const match = String(url ?? '').match(/\/status\/(\d+)/);
    return match?.[1] ?? null;
};
