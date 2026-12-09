main();

/**
 * Initialise les liens « Lire la suite » des cartes.
 * Revérifie chaque description quand son espace d'affichage change de taille.
 *
 * @returns {void}
 */
function main() {
    const previews = document.querySelectorAll('[data-description-preview]');

    const observer = new ResizeObserver((entries) => {
        for (const { target } of entries) {
            updateReadMoreLink(target);
        }
    });

    for (const preview of previews) {
        updateReadMoreLink(preview);
        observer.observe(preview);
    }
}

/**
 * Affiche le lien « Lire la suite » si la description est coupée.
 * Masque le lien si le texte tient au complet.
 *
 * @param {Element} preview L'élément qui contient le texte de la description.
 * @returns {void}
 */
function updateReadMoreLink(preview) {
    const card = preview.closest('.cremerie-card');
    const link = card?.querySelector('[data-description-more]');

    if (!link) {
        return;
    }

    link.hidden = !isDescriptionTruncated(preview);
}

/**
 * Compare la hauteur du texte complet à l'espace réservé à deux lignes.
 *
 * @param {Element} preview L'élément qui contient le texte de la description.
 * @returns {boolean} Vrai si le texte dépasse l'espace disponible.
 */
function isDescriptionTruncated(preview) {
    preview.setAttribute('data-measuring', '');

    const isTruncated = preview.scrollHeight > preview.clientHeight;

    preview.removeAttribute('data-measuring');

    return isTruncated;
}
