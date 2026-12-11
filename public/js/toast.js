// Notifications communes : indépendantes du contenu et accessibles au clavier.
export function toast(text, error = false) {
    const region = document.querySelector('[data-toast-region]');
    if (!region || !text) return false;

    const item = document.createElement('div');
    item.className = `toast${error ? ' toast--error' : ''}`;
    const icon = document.createElement('span');
    icon.className = 'toast__icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = error ? '!' : '✓';
    const message = document.createElement('div');
    message.className = 'toast__message';
    message.setAttribute('role', error ? 'alert' : 'status');
    const title = document.createElement('strong');
    title.textContent = error ? 'Action impossible' : 'Succès';
    const body = document.createElement('span');
    body.textContent = text;
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn btn-outline toast__close';
    close.setAttribute('aria-label', 'Fermer la notification');
    close.textContent = '×';
    item.append(icon, message, close);
    region.append(item);
    message.append(title, body);

    let timer;
    const dismiss = () => {
        clearTimeout(timer);
        if (item.classList.contains('is-closing')) return;
        item.classList.add('is-closing');
        setTimeout(() => item.remove(), 250);
    };
    const pause = () => clearTimeout(timer);
    const resume = () => {
        clearTimeout(timer);
        if (!error && !item.matches(':hover, :focus-within')) {
            timer = setTimeout(dismiss, 4000);
        }
        if (item.classList.contains('is-closing')) return;
    };
    close.addEventListener('click', dismiss);
    item.addEventListener('pointerenter', pause);
    item.addEventListener('pointerleave', resume);
    item.addEventListener('focusin', pause);
    item.addEventListener('focusout', () => setTimeout(resume, 0));
    resume();
    return true;
}

// Les confirmations PHP restent visibles si JavaScript est désactivé.
for (const source of document.querySelectorAll('[data-toast-success]')) {
    if (toast(source.textContent.trim())) source.remove();
}
