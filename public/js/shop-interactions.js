import { toast } from './toast.js';

// Délégation : fonctionne également sur les cartes produites par la recherche.
function updateFavorite(form, favorite) {
    form.dataset.favorite = favorite ? '1' : '0';
    form.action = form.dataset.favoriteBase + (favorite ? 'retirer' : 'ajouter');
    const button = form.querySelector('button');
    const label = favorite ? 'Retirer des favoris' : 'Ajouter aux favoris';
    button.setAttribute('aria-label', label);
    button.setAttribute('aria-pressed', String(favorite));
    const text = button.querySelector('[data-favorite-label]');
    if (text) text.textContent = label;
    const image = button.querySelector('img');
    if (image) {
        const root = image.dataset.themeSrcLight.replace(/[^/]+$/, '');
        image.dataset.themeSrcLight = root + (favorite ? 'heart_actif.svg' : 'heart_clair.svg');
        image.dataset.themeSrcDark = root + (favorite ? 'heart_actif.svg' : 'heart_sombre.svg');
        image.src = document.documentElement.dataset.theme === 'dark' ? image.dataset.themeSrcDark : image.dataset.themeSrcLight;
    }
}
document.addEventListener('submit', async event => {
    const form = event.target;
    const favorite = form.matches('[data-favorite-form]');
    const review = form.matches('.shop-review-fields');
    if (!favorite && !review) return;
    event.preventDefault();
    if (form.dataset.pending) return;
    form.dataset.pending = '1';
    const button = form.querySelector('button[type="submit"]');
    const body = new URLSearchParams(new FormData(form));
    button.disabled = true;
    try {
        const response = await fetch(form.action, {
            method: 'POST', body, headers: { Accept: favorite ? 'application/json' : 'text/html' }, cache: 'no-store'
        });
        if (favorite) {
            if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('Le serveur ne peut pas traiter les favoris pour le moment.');
            const data = await response.json();
            if (!response.ok || typeof data.favorite !== 'boolean') throw new Error(data.error || 'Impossible de modifier les favoris.');
            for (const other of document.querySelectorAll('[data-favorite-form]')) {
                if (other.dataset.shopId === form.dataset.shopId) updateFavorite(other, data.favorite);
            }
            if (form.hasAttribute('data-remove-card') && !data.favorite) {
                const card = form.closest('article');
                const grid = card.parentElement;
                card.remove();
                if (!grid.querySelector('article')) grid.textContent = "Tu n'as pas encore de crèmerie en favori.";
                toast('Crèmerie retirée des favoris.');
            } else {
                toast(data.favorite ? 'Crèmerie ajoutée aux favoris.' : 'Crèmerie retirée des favoris.');
                if (!data.favorite && form.dataset.owned === '1') form.remove();
            }
        } else {
            if (!response.ok) throw new Error('Impossible de publier cet avis. Vérifie ta connexion et tes autorisations.');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = page.querySelector('[data-reviews-layout]');
            const current = form.closest('[data-reviews-layout]');
            if (!next || !current) throw new Error('Session expirée ou réponse inattendue. Actualise la page.');
            const retry = next.querySelector('.shop-review-fields');
            const error = next.querySelector('[role="alert"]');
            if (retry || error) throw new Error(error?.textContent || 'L’avis n’a pas été enregistré.');
            current.replaceWith(next);
            toast('Avis publié.');
        }
    } catch (error) {
        toast(error.message || 'Erreur de communication. Réessaie.', true);
    } finally {
        delete form.dataset.pending;
        button.disabled = false;
    }
});
