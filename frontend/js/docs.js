const fetchJson = async (url) => {
    const res = await fetch(url, {
        cache: 'no-store',
        headers: { Accept: 'application/json' },
    });
    if (!res.ok) {
        throw new Error(`HTTP ${res.status}`);
    }
    return res.json();
};

const renderExample = async (elementId, fetcher) => {
    const element = document.getElementById(elementId);
    if (!element) return;

    try {
        const data = await fetcher();
        element.textContent = JSON.stringify(data, null, 2);
    } catch (err) {
        element.textContent = `読み込み失敗: ${err.message}`;
    }
};

let randomPostPromise = null;
const getRandomPost = () => {
    if (!randomPostPromise) {
        randomPostPromise = fetchJson('/api/posts/random');
    }
    return randomPostPromise;
};

const examples = [
    { id: 'response-random', run: () => getRandomPost() },
    { id: 'response-random10', run: () => fetchJson('/api/posts/random10') },
    { id: 'response-search', run: () => fetchJson('/api/posts/search?q=' + encodeURIComponent('おはよう') + '&limit=3') },
    {
        id: 'response-id',
        run: async () => {
            try {
                return await fetchJson('/api/posts/id?id=1');
            } catch {
                const post = await getRandomPost();
                return fetchJson(`/api/posts/id?id=${encodeURIComponent(post.id)}`);
            }
        },
    },
    { id: 'response-count', run: () => fetchJson('/api/posts/count') },
    { id: 'response-date-range', run: () => fetchJson('/api/posts/date-range') },
    { id: 'response-status-counts', run: () => fetchJson('/api/posts/status-counts') },
    { id: 'response-status', run: () => fetchJson('/api/status') },
];

examples.forEach(({ id, run }) => {
    renderExample(id, run);
});
