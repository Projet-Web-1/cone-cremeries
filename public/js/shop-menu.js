// Réutilise la page Twig existante : seuls les produits et le filtre actif changent.
const filters = document.querySelector('[data-menu-filters]');
const products = document.querySelector('[data-menu-products]');
const status = document.querySelector('[data-menu-status]');

if (filters && products && status) {
    let pending;
    let displayedUrl = location.href;
    const menuPath = location.pathname;

    async function loadMenu(url, pushHistory = true) {
        pending?.abort();
        const request = new AbortController();
        pending = request;
        products.setAttribute('aria-busy', 'true');
        status.textContent = 'Chargement du menu…';
        try {
            const response = await fetch(url, { signal: request.signal });
            if (!response.ok || new URL(response.url).pathname !== menuPath) {
                throw new Error('Menu indisponible');
            }
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextProducts = page.querySelector('[data-menu-products]');
            const nextFilters = page.querySelector('[data-menu-filters]');
            if (!nextProducts || !nextFilters) throw new Error('Menu invalide');
            if (pending !== request) return;

            // Conserver le focus sur le lien cliqué et le reste de la page.
            const active = nextFilters.querySelector('a[aria-current]');
            for (const link of filters.querySelectorAll('a')) {
                if (active && new URL(active.getAttribute('href'), url).href === link.href) {
                    link.setAttribute('aria-current', 'page');
                } else {
                    link.removeAttribute('aria-current');
                }
            }
            products.replaceChildren(...nextProducts.childNodes);
            if (pushHistory && url !== location.href) history.pushState(null, '', url);
            displayedUrl = url;
            status.textContent = 'Menu actualisé.';
        } catch (error) {
            if (request.signal.aborted || pending !== request) return;
            // Si Fetch échoue, le lien standard reste fonctionnel.
            location.assign(url);
        } finally {
            if (pending === request) {
                products.setAttribute('aria-busy', 'false');
            }
        }
    }

    filters.addEventListener('click', event => {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey ||
            event.metaKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href);
        if (url.origin !== location.origin || url.pathname !== menuPath) return;
        event.preventDefault();
        if (url.href === displayedUrl && products.getAttribute('aria-busy') !== 'true') return;
        loadMenu(url.href);
    });

    window.addEventListener('popstate', () => {
        if (location.pathname === menuPath) loadMenu(location.href, false);
    });
}
