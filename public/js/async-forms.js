import { toast } from './toast.js';

// Les mêmes contrôleurs et vues restent utilisables lorsque JavaScript est désactivé.
// La réponse POST-Redirect-GET apporte les fragments HTML validés par le serveur.
export function formPayload(form, submitter) {
    const data = new FormData(form);
    if (submitter?.name) data.append(submitter.name, submitter.value);
    return data;
}

// Dialogue natif HTML, stylé par la charte du site, et non une alerte du navigateur.
function confirmAction(message) {
    if (typeof HTMLDialogElement === 'undefined' || !HTMLDialogElement.prototype.showModal) {
        return Promise.resolve(window.confirm(message));
    }
    return new Promise(resolve => {
        const dialog = document.createElement('dialog');
        dialog.className = 'admin-password-dialog cone-confirm-dialog';
        dialog.setAttribute('aria-label', 'Confirmation');
        const title = document.createElement('h2');
        title.textContent = message.includes('cette commande') ? 'Confirmer la commande' : 'Confirmer l’action';
        const description = document.createElement('p');
        description.textContent = message;
        const actions = document.createElement('div');
        actions.className = 'admin-password-dialog__actions';
        const cancel = document.createElement('button');
        cancel.type = 'button'; cancel.className = 'btn btn-outline'; cancel.textContent = 'Annuler'; cancel.autofocus = true;
        const accept = document.createElement('button');
        accept.type = 'button'; accept.className = 'btn btn-primary'; accept.textContent = message.includes('cette commande') ? 'Confirmer ma commande' : 'Confirmer';
        actions.append(cancel, accept); dialog.append(title, description, actions);
        const opener = document.activeElement;
        document.body.append(dialog);
        cancel.addEventListener('click', () => dialog.close('cancel'));
        accept.addEventListener('click', () => dialog.close('confirm'));
        dialog.addEventListener('close', () => {
            const accepted = dialog.returnValue === 'confirm';
            dialog.remove(); opener?.focus();
            resolve(accepted);
        }, {once: true});
        dialog.showModal();
    });
}

document.addEventListener('submit', async event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    const root = form.closest('[data-async-root]');
    if (!root) return;
    const submitter = event.submitter;
    const mode = form.dataset.asyncForm;
    if (!mode) return;
    const url = new URL(form.action);
    if (url.origin !== location.origin || form.method.toLowerCase() !== 'post') return;
    event.preventDefault();
    if (root.getAttribute('aria-busy') === 'true') return;
    const confirmMessage = submitter?.dataset.confirm;
    root.setAttribute('aria-busy', 'true');
    if (confirmMessage && !await confirmAction(confirmMessage)) {
        root.removeAttribute('aria-busy');
        return;
    }
    const data = formPayload(form, submitter);
    const newOption = form.hasAttribute('data-option-create');
    const newCategory = form.hasAttribute('data-category-create');
    const expected = mode === 'checkout' ? 'receipt' : (mode === 'cart-add' ? 'cart' : root.dataset.asyncRoot);
    const disabled = [...root.querySelectorAll('button[type="submit"]:not(:disabled)')];
    root.setAttribute('aria-busy', 'true');
    disabled.forEach(button => { button.disabled = true; });

    try {
        const response = await fetch(url, { method: 'POST', body: data, credentials: 'same-origin' });
        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const next = page.querySelector('[data-async-root="' + expected + '"]');
        if (!response.ok) {
            // Un prix ou un créneau peut avoir changé : utiliser le nouveau panier validé.
            const freshCart = mode === 'checkout' && page.querySelector('[data-async-root="cart"]');
            if (freshCart && new URL(response.url).origin === location.origin) root.replaceWith(freshCart);
            if (expected === 'admin-categories' && next && new URL(response.url).origin === location.origin) {
                root.replaceWith(next);
                document.dispatchEvent(new CustomEvent('cone:fragment-updated'));
            }
            toast(page.querySelector('[data-async-error]')?.textContent.trim() ||
                'Action refusée. Vérifie les informations ou reconnecte-toi.', true);
            return;
        }
        if (!next || new URL(response.url).origin !== location.origin) {
            toast('Réponse inattendue. Actualise la page avant de réessayer.', true);
            return;
        }

        if (mode === 'checkout') {
            // La réponse est le reçu, accessible par GET même après rechargement.
            location.assign(response.url);
            return;
        }
        if (mode !== 'cart-add') {
            if (mode === 'all') {
                if (expected === 'cart') {
                    const selectedPickup = root.querySelector('[name="pickup_at"]')?.value;
                    const newPickup = next.querySelector('[name="pickup_at"]');
                    if (selectedPickup && newPickup && [...newPickup.options].some(option => option.value === selectedPickup)) {
                        newPickup.value = selectedPickup;
                    }
                }
                root.replaceWith(next);
                if (response.url !== location.href) history.replaceState(null, '', response.url);
            } else {
                const parts = mode.split(',').map(name => [
                    root.querySelector('[data-async-part="' + name + '"]'),
                    next.querySelector('[data-async-part="' + name + '"]'),
                ]);
                if (parts.some(([oldPart, newPart]) => !oldPart || !newPart)) {
                    toast('Enregistrement effectué. Actualise la page pour afficher les modifications.', true);
                    return;
                }
                parts.forEach(([oldPart, newPart]) => oldPart.replaceWith(newPart));
                root.querySelector('[data-async-error]')?.remove();
            }
        }

        const currentRoot = document.querySelector('[data-async-root="' + root.dataset.asyncRoot + '"]');
        if (newOption) {
            // Ajouter plusieurs saveurs à la suite sans refaire défiler la page.
            const add = currentRoot?.querySelector('[data-option-create]');
            if (add) {
                if (mode === 'option-list') add.reset();
                add.elements.namedItem('type').value = data.get('type');
                add.elements.namedItem('name').focus({preventScroll: true});
            }
        } else if (newCategory) {
            const input = currentRoot?.querySelector('#menu-category-new');
            if (input) { input.value = ''; input.focus({preventScroll: true}); }
        } else if (mode === 'all' && expected === 'catalog') {
            currentRoot?.querySelector('[data-option-create] input[name="name"]')?.focus();
        }
        const count = page.querySelector('[data-cart-count]');
        if (count) {
            document.querySelectorAll('[data-cart-count]').forEach(badge => {
                badge.textContent = count.textContent;
                badge.setAttribute('aria-label', count.getAttribute('aria-label') || count.textContent);
            });
        }
        if (expected === 'admin-categories') document.dispatchEvent(new CustomEvent('cone:fragment-updated'));
        const message = page.querySelector('[data-toast-success]')?.textContent.trim();
        toast(message || 'Modification enregistrée.');
        if (mode === 'cart-add') {
            document.dispatchEvent(new CustomEvent('cone:cart-added', {detail: {page}}));
        }
    } catch {
        // Ne jamais rejouer automatiquement un POST : il a peut-être déjà été traité.
        toast('Connexion interrompue. Vérifie si la modification a été enregistrée avant de réessayer.', true);
    } finally {
        root.removeAttribute('aria-busy');
        disabled.forEach(button => { button.disabled = false; });
    }
});
