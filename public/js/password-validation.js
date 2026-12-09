// Complément au script password-visual-validation.js de Fred.
// Le champ natif conserve le vrai mot de passe, l'autocomplétion et le curseur.
for (const button of document.querySelectorAll('[data-password-toggle]')) {
    const field = document.getElementById(button.dataset.passwordToggle);
    if (!field) continue;
    const wrapper = field.closest('.password-control');
    if (!wrapper) continue;
    const preview = document.createElement('span');
    preview.className = 'password-control__preview';
    preview.setAttribute('aria-hidden', 'true');
    preview.hidden = true;
    const masked = document.createElement('span');
    preview.append(masked);
    wrapper.append(preview);
    let revealTimer;
    function clearPreview() {
        clearTimeout(revealTimer);
        masked.textContent = '';
        preview.hidden = true;
        field.classList.remove('password-control__previewing');
    }
    button.hidden = false;
    button.dataset.visible = 'false';
    const label = button.getAttribute('aria-label');
    button.addEventListener('click', () => {
        clearPreview();
        const show = field.type === 'password';
        const start = field.selectionStart;
        const end = field.selectionEnd;
        field.type = show ? 'text' : 'password';
        button.dataset.visible = String(show);
        button.setAttribute(
            'aria-label',
            show ? label.replace('Afficher', 'Masquer') : label,
        );
        field.focus();
        if (start !== null && end !== null) field.setSelectionRange(start, end);
    });
    field.addEventListener('input', (event) => {
        clearPreview();
        // Pas de révélation pour le collage, l'autoremplissage ou une édition au milieu.
        if (
            field.type !== 'password' ||
            event.isComposing ||
            event.inputType !== 'insertText' ||
            typeof event.data !== 'string' ||
            [...event.data].length !== 1 ||
            field.selectionStart !== field.value.length ||
            field.selectionEnd !== field.value.length ||
            !field.value.endsWith(event.data) ||
            document.activeElement !== field
        )
            return;
        const characters = [...field.value];
        masked.textContent = '•'.repeat(characters.length - 1);
        const lastCharacter = document.createElement('span');
        lastCharacter.textContent = characters.at(-1);
        masked.append(lastCharacter);
        preview.hidden = false;
        field.classList.add('password-control__previewing');
        preview.scrollLeft = preview.scrollWidth;
        revealTimer = setTimeout(clearPreview, 650);
    });
    field.addEventListener('blur', clearPreview);
    field.addEventListener('pointerdown', clearPreview);
    field.addEventListener('select', clearPreview);
    field.addEventListener('keydown', clearPreview);
    field.form?.addEventListener('submit', clearPreview);
    window.addEventListener('blur', clearPreview);
    document.addEventListener('visibilitychange', clearPreview);
}

const form = document.querySelector('form[data-password-api]');
if (form) {
    const password = form.elements[form.dataset.passwordField || 'password_hash'];
    const confirmation = form.elements.password_confirmation;
    const ids = {
        length: 'minLengthRequirement',
        lowercase: 'lowercaseRequirement',
        uppercase: 'uppercaseRequirement',
        digit: 'digitRequirement',
        symbol: 'symbolRequirement',
    };
    let timer,
        request,
        revision = 0;
    function criteria(p) {
        return {
            length: [...p].length >= 8,
            lowercase: /[a-z]/.test(p),
            uppercase: /[A-Z]/.test(p),
            digit: /[0-9]/.test(p),
            symbol: /[!@#$%?&*()]/.test(p),
            maxBytes:
                new TextEncoder().encode(p).length <= 72 && !p.includes('\0'),
        };
    }
    function display(result) {
        for (const [key, id] of Object.entries(ids)) {
            const item = document.getElementById(id);
            if (!item) continue;
            item.classList.toggle('valid', result[key] === true);
            item.classList.remove('invalid');
        }
    }
    function validationMessage(result) {
        if (result.maxBytes !== true)
            return 'Mot de passe trop long ou invalide. Choisis un mot de passe plus court.';
        return Object.values(result).every(Boolean)
            ? ''
            : 'Respecte tous les critères du mot de passe.';
    }
    function validateLocal() {
        const result = criteria(password.value);
        display(result);
        password.setCustomValidity(
            password.value ? validationMessage(result) : '',
        );
        confirmation.setCustomValidity(
            confirmation.value === password.value || !confirmation.value
                ? ''
                : 'Les mots de passe doivent être identiques.',
        );
    }
    password.addEventListener('focus', validateLocal);
    confirmation.addEventListener('input', validateLocal);
    form.addEventListener('submit', (event) => {
        validateLocal();
        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
        }
    });
    password.addEventListener('input', () => {
        validateLocal();
        clearTimeout(timer);
        request?.abort();
        const current = ++revision;
        if (!password.value || !window.isSecureContext) return;
        timer = setTimeout(async () => {
            request = new AbortController();
            try {
                const response = await fetch(form.dataset.passwordApi, {
                    method: 'POST',
                    body: new URLSearchParams({
                        password: password.value,
                        csrf_token: form.elements.csrf_token.value,
                    }),
                    signal: request.signal,
                    cache: 'no-store',
                });
                if (!response.ok && response.status !== 422) return;
                const data = await response.json();
                if (
                    current !== revision ||
                    typeof data.valid !== 'boolean' ||
                    !data.criteria ||
                    ![...Object.keys(ids), 'maxBytes'].every(
                        (key) => typeof data.criteria[key] === 'boolean',
                    )
                )
                    return;
                display(data.criteria);
                password.setCustomValidity(
                    data.valid
                        ? ''
                        : validationMessage(data.criteria) ||
                              'Mot de passe invalide.',
                );
            } catch (error) {
                // Aucun message répétitif : la validation locale et PHP restent actives.
            }
        }, 350);
    });
    validateLocal();
}

// Ne jamais envoyer des identifiants sur HTTP public.
if (!window.isSecureContext) {
    for (const authForm of document.querySelectorAll(
        '.register-form, .login-form, form[data-password-api], .profile-settings__confirmation',
    )) {
        authForm.addEventListener('submit', (event) => {
            event.preventDefault();
            alert('Utilise HTTPS pour envoyer tes identifiants.');
        });
    }
}
