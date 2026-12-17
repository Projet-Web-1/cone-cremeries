import { toast } from './toast.js';

// Délégation conservée après le remplacement des avis par Fetch.
document.addEventListener('change', event => {
    const input = event.target;
    if (!input.matches('.shop-review-form input[name="rating"]')) return;
    const score = input.form?.querySelector('[data-review-score]');
    if (score) score.textContent = input.value.replace('.', ',') + '/5';
});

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
function animateFavorite(form) {
    if (!form.matches('.cremerie-card__favorite') || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    form.querySelector('.favorite-burst')?.remove();
    const burst = document.createElement('span');
    burst.className = 'favorite-burst';
    burst.setAttribute('aria-hidden', 'true');
    for (let index = 0; index < 5; index++) {
        const heart = document.createElement('span');
        heart.textContent = '♥';
        burst.append(heart);
    }
    form.append(burst);
    window.setTimeout(() => burst.remove(), 1250);
}

document.addEventListener('submit', async event => {
    const form = event.target;
    const favorite = form.matches('[data-favorite-form]');
    const review = form.matches('[data-review-action]');
    const reviewAction = form.dataset.reviewAction;
    if (!favorite && !review) return;
    event.preventDefault();
    const reviewsLayout = review ? form.closest('[data-reviews-layout]') : null;
    if (form.dataset.pending || reviewsLayout?.dataset.pending) return;
    if (reviewAction === 'delete' && !window.confirm('Supprimer définitivement ton avis ?')) return;
    form.dataset.pending = '1';
    if (reviewsLayout) reviewsLayout.dataset.pending = '1';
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
            const added = data.favorite && form.dataset.favorite !== '1';
            for (const other of document.querySelectorAll('[data-favorite-form]')) {
                if (other.dataset.shopId === form.dataset.shopId) updateFavorite(other, data.favorite);
            }
            if (added) animateFavorite(form);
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
            if (!response.ok) throw new Error('Impossible de modifier cet avis. Vérifie ta connexion et tes autorisations.');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = page.querySelector('[data-reviews-layout]');
            const current = form.closest('[data-reviews-layout]');
            if (!next || !current) throw new Error('Session expirée ou réponse inattendue. Actualise la page.');
            const error = next.querySelector('[role="alert"]');
            const expected = reviewAction === 'delete' ? '0' : '1';
            if (error || next.dataset.hasReview !== expected) {
                throw new Error(error?.textContent || 'L’action n’a pas été enregistrée.');
            }
            current.replaceWith(next);
            toast({ publish: 'Avis publié.', update: 'Avis modifié.', delete: 'Avis supprimé.' }[reviewAction]);
        }
    } catch (error) {
        toast(error.message || 'Erreur de communication. Réessaie.', true);
    } finally {
        delete form.dataset.pending;
        if (reviewsLayout) delete reviewsLayout.dataset.pending;
        button.disabled = false;
    }
});
