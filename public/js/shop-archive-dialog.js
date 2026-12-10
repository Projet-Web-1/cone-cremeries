function initShopArchiveDialog() {
    const details = document.querySelector('[data-shop-archive]');

    if (!details || typeof HTMLDialogElement === 'undefined'
        || typeof HTMLDialogElement.prototype.showModal !== 'function') {
        return;
    }

    const summary = details.querySelector('summary');
    const form = details.querySelector('form');
    const submit = form.querySelector('button[type="submit"]');

    const dialog = document.createElement('dialog');
    dialog.className = 'shop-archive-dialog';
    dialog.setAttribute('aria-labelledby', form.querySelector('h2').id);
    dialog.setAttribute('aria-describedby', form.querySelector('p').id);

    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = summary.className;
    trigger.textContent = summary.textContent.trim();
    trigger.setAttribute('aria-haspopup', 'dialog');

    const cancel = document.createElement('button');
    cancel.type = 'button';
    cancel.className = 'btn btn-outline';
    cancel.textContent = 'Annuler';
    cancel.autofocus = true;
    cancel.addEventListener('click', () => dialog.close());

    const actions = document.createElement('div');
    actions.className = 'shop-archive-dialog__actions';
    submit.before(actions);
    actions.append(cancel, submit);

    dialog.append(form);
    details.replaceWith(trigger, dialog);

    trigger.addEventListener('click', () => dialog.showModal());
    dialog.addEventListener('close', () => trigger.focus());
}

initShopArchiveDialog();