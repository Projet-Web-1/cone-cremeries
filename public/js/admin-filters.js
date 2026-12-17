import { toast } from './toast.js';

let pending;
async function filter(url, push = true) {
    const root = document.querySelector('[data-admin-list]');
    if (!root) return;
    pending?.abort();
    const request = new AbortController(); pending = request;
    root.setAttribute('aria-busy', 'true');
    try {
        const response = await fetch(url, {credentials: 'same-origin', signal: request.signal});
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const next = page.querySelector('[data-admin-list]');
        if (!response.ok || !next || new URL(response.url).origin !== location.origin) throw new Error('Réponse invalide');
        if (pending !== request) return;
        root.replaceWith(next);
        if (push && location.href !== response.url) history.pushState(null, '', response.url);
    } catch (error) {
        if (error.name !== 'AbortError') toast('Impossible de filtrer. Réessaie.', true);
    } finally {
        if (pending === request) { pending = null; root.removeAttribute('aria-busy'); }
    }
}
document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.matches('[data-admin-list] .admin-filter')) return;
    event.preventDefault();
    const url = new URL(form.action);
    url.search = new URLSearchParams(new FormData(form));
    filter(url);
});
document.addEventListener('click', event => {
    const link = event.target.closest('[data-admin-list] .admin-filter a, [data-admin-list] .admin-pagination a');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault(); filter(new URL(link.href));
});
window.addEventListener('popstate', () => filter(new URL(location.href), false));
