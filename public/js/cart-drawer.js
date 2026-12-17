import { toast } from './toast.js';

const drawer = document.querySelector('[data-cart-drawer]');
const trigger = document.querySelector('[data-cart-trigger]');
if (drawer && trigger && typeof drawer.showModal === 'function') {
    const content = drawer.querySelector('[data-cart-content]');
    const status = drawer.querySelector('[data-cart-status]');
    const retry = drawer.querySelector('[data-cart-retry]');
    const close = drawer.querySelector('[data-cart-close]');
    const url = new URL(drawer.dataset.cartUrl, location.href);
    let request;
    let submitting = false;
    let opener;

    trigger.setAttribute('aria-haspopup', 'dialog');
    trigger.setAttribute('aria-controls', drawer.id);

    function show() {
        if (!drawer.open) {
            opener = document.activeElement;
            drawer.showModal();
        }
    }

    function apply(page) {
        const fragment = page.querySelector('[data-cart-preview]');
        const count = page.querySelector('[data-cart-count]');
        if (!fragment || !count) throw new Error('Panier indisponible');
        content.replaceChildren(fragment);
        document.querySelectorAll('[data-cart-count]').forEach(badge => {
            badge.textContent = count.textContent;
            badge.setAttribute('aria-label', count.getAttribute('aria-label') || count.textContent + ' articles');
        });
        status.textContent = '';
        retry.hidden = true;
    }

    async function load() {
        if (submitting) return;
        request?.abort();
        const current = new AbortController();
        request = current;
        content.replaceChildren();
        drawer.setAttribute('aria-busy', 'true');
        status.textContent = 'Chargement du panier…';
        retry.hidden = true;
        try {
            const response = await fetch(url, {credentials: 'same-origin', cache: 'no-store', signal: current.signal});
            if (!response.ok || new URL(response.url).origin !== url.origin) throw new Error('Réponse invalide');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (request !== current || !drawer.open) return;
            apply(page);
        } catch (error) {
            if (request !== current || error.name === 'AbortError') return;
            status.textContent = 'Impossible de charger le panier. Réessaie ou ouvre la page du panier.';
            retry.hidden = false;
        } finally {
            if (request === current) {
                request = null;
                drawer.removeAttribute('aria-busy');
            }
        }
    }

    trigger.addEventListener('click', event => {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        show();
        if (!submitting) load();
    });
    close.addEventListener('click', () => drawer.close());
    retry.addEventListener('click', load);
    drawer.addEventListener('click', event => {
        if (event.target === drawer && !submitting) drawer.close();
    });
    drawer.addEventListener('close', () => {
        request?.abort();
        request = null;
        drawer.removeAttribute('aria-busy');
        if (opener?.isConnected) opener.focus();
    });
    // Le formulaire produit possède déjà la réponse HTML du panier.
    document.addEventListener('cone:cart-added', event => {
        if (submitting) return;
        request?.abort(); request = null;
        drawer.removeAttribute('aria-busy');
        show();
        try { apply(event.detail.page); }
        catch { load(); }
    });

    drawer.addEventListener('submit', async event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const action = new URL(form.action);
        if (action.href !== url.href || form.method.toLowerCase() !== 'post') return;
        event.preventDefault();
        if (submitting || request) return;
        const data = new FormData(form);
        if (event.submitter?.name) data.append(event.submitter.name, event.submitter.value);
        submitting = true;
        drawer.setAttribute('aria-busy', 'true');
        const buttons = [...content.querySelectorAll('button[type="submit"]:not(:disabled)')];
        buttons.forEach(button => { button.disabled = true; });
        status.textContent = 'Mise à jour du panier…';
        try {
            const response = await fetch(url, {method: 'POST', body: data, credentials: 'same-origin'});
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (new URL(response.url).origin !== url.origin) throw new Error('Réponse invalide');
            if (!response.ok) {
                status.textContent = page.querySelector('[data-async-error]')?.textContent.trim() || 'Action refusée.';
                return;
            }
            apply(page);
            status.textContent = 'Panier actualisé.';
            if (drawer.open) close.focus();
            toast(page.querySelector('[data-toast-success]')?.textContent.trim() || 'Panier actualisé.');
        } catch {
            status.textContent = 'Connexion interrompue. Actualise le panier avant de réessayer.';
            retry.hidden = false;
        } finally {
            submitting = false;
            drawer.removeAttribute('aria-busy');
            buttons.forEach(button => { button.disabled = false; });
        }
    });
}
