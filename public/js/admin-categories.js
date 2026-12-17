function initCategoryDialogs() {
    if (typeof HTMLDialogElement === 'undefined'
        || typeof HTMLDialogElement.prototype.showModal !== 'function') {
        return;
    }

    for (const details of document.querySelectorAll('[data-category-dialog]')) {
        const summary = details.querySelector('summary');
        const form = details.querySelector('form');
        const title = form.querySelector('h2');
        const submit = form.querySelector('button[type="submit"]');
        const reopen = details.open;

        const dialog = document.createElement('dialog');
        dialog.className = 'admin-password-dialog admin-categories__dialog';
        dialog.setAttribute('aria-labelledby', title.id);

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = summary.className;
        trigger.textContent = summary.textContent.trim();
        trigger.setAttribute('aria-label', summary.getAttribute('aria-label'));
        trigger.setAttribute('aria-haspopup', 'dialog');

        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'btn btn-outline';
        cancel.textContent = 'Annuler';
        cancel.addEventListener('click', () => dialog.close());

        const actions = document.createElement('div');
        actions.className = 'admin-password-dialog__actions';
        submit.before(actions);
        actions.append(cancel, submit);

        const firstInput = form.querySelector('input[type="text"]');
        (firstInput ?? cancel).autofocus = true;

        dialog.append(form);
        details.replaceWith(trigger, dialog);

        trigger.addEventListener('click', () => dialog.showModal());
        dialog.addEventListener('close', () => trigger.focus());

        if (reopen) {
            dialog.showModal();
        }
    }
}

initCategoryDialogs();
document.addEventListener("cone:fragment-updated", initCategoryDialogs);
