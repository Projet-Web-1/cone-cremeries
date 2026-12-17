// Formatage des champs sans dépendance, sans modifier les données de Fred.
export function phoneDigits(value) { return value.replace(/[^0-9]/g, '').slice(0, 10); }
export function postalChars(value) {
    let result = '';
    for (const char of value.toUpperCase()) {
        if (result.length === 6) break;
        const allowed = result.length % 2 === 0 ? /[ABCEGHJKLMNPRSTVWXYZ]/ : /[0-9]/;
        if (allowed.test(char)) result += char;
    }
    return result;
}
export function formatPhone(value) {
    const d = phoneDigits(value);
    if (d.length < 3) return d;
    if (d.length === 3) return `(${d})`;
    return `(${d.slice(0, 3)}) ${d.slice(3, 6)}${d.length > 6 ? '-' + d.slice(6) : ''}`;
}
export function formatPostal(value) {
    const d = postalChars(value);
    return d.length > 3 ? d.slice(0, 3) + ' ' + d.slice(3) : d;
}
function bindFormat(field, clean, format, length, message) {
    function update() {
        const before = field.value;
        const caret = field.selectionStart ?? before.length;
        const count = clean(before.slice(0, caret)).length;
        const output = format(before);
        field.value = output;
        let pos = 0;
        let seen = 0;
        while (pos < output.length && seen < count) {
            if (/[A-Z0-9]/i.test(output[pos])) seen++;
            pos++;
        }
        while (pos < output.length && !/[A-Z0-9]/i.test(output[pos])) pos++;
        if (document.activeElement === field) field.setSelectionRange(pos, pos);
        field.setCustomValidity(!output || clean(output).length === length ? '' : message);
    }
    field.addEventListener('input', event => { if (!event.isComposing) update(); });
    field.addEventListener('compositionend', update);
    // Backspace après un séparateur : effacer le caractère utile précédent.
    field.addEventListener('beforeinput', event => {
        if (event.inputType !== 'deleteContentBackward' || field.selectionStart !== field.selectionEnd) return;
        const pos = field.selectionStart;
        if (!pos || /[A-Z0-9]/i.test(field.value[pos - 1])) return;
        event.preventDefault();
        let previous = pos - 1;
        while (previous >= 0 && !/[A-Z0-9]/i.test(field.value[previous])) previous--;
        if (previous >= 0) {
            field.setRangeText('', previous, pos, 'end');
            update();
        }
    });
    update();
}
if (typeof document !== 'undefined') {
    const form = document.querySelector('[data-profile-form]');
    if (form) {
        bindFormat(form.elements.phone, phoneDigits, formatPhone, 10, 'Entre les 10 chiffres du numéro de téléphone.');
        bindFormat(form.elements.postal_code, postalChars, formatPostal, 6, 'Entre un code postal au format A1A 1A1.');
        const province = form.elements.province_id;
        const city = form.elements.city_id;
        const status = form.querySelector('[data-city-status]');
        const retry = form.querySelector('[data-city-retry]');
        const submit = form.elements.namedItem('profile-save');
        let request;
        function syncValidity() { city.required = !!province.value; }
        async function loadCities() {
            request?.abort();
            const current = new AbortController(); request = current;
            city.replaceChildren(new Option('Choisir une ville', ''));
            status.hidden = retry.hidden = true;
            syncValidity();
            city.disabled = true;
            if (!province.value) { submit.disabled = false; return; }
            submit.disabled = true;
            status.textContent = 'Chargement des villes…'; status.hidden = false;
            try {
                const response = await fetch(form.dataset.citiesUrl, {method: 'POST', body: new URLSearchParams({province_id: province.value}), signal: current.signal});
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const data = await response.json();
                if (!Array.isArray(data) || !data.every(item => item && /^\d+$/.test(String(item.id)) && typeof item.name === 'string')) throw new Error('Réponse invalide');
                if (request !== current) return;
                for (const item of data) city.add(new Option(item.name, String(item.id)));
                city.disabled = false; submit.disabled = false;
                status.hidden = true;
                if (!data.length) { status.textContent = 'Aucune ville disponible.'; status.hidden = false; }
            } catch (error) {
                if (request !== current || error.name === 'AbortError') return;
                status.textContent = 'Impossible de charger les villes.'; status.hidden = retry.hidden = false;
            }
        }
        province.addEventListener('change', loadCities);
        retry.addEventListener('click', loadCities);
        // Sans JS, toutes les villes sont groupées par province. Avec JS, filtrer
        // la liste initiale sans effacer la ville existante avant le premier changement.
        for (const group of city.querySelectorAll('optgroup[data-province-id]')) {
            if (group.dataset.provinceId !== province.value) group.remove();
        }
        syncValidity(); city.disabled = !province.value;
    }
    const workspace = document.querySelector('[data-profile-workspace]');
    if (workspace) {
        const sections = [...workspace.querySelectorAll('[data-profile-section]')];
        const links = [...workspace.querySelectorAll('[data-profile-nav]')];
        function activate(id) {
            if (!sections.some(s => s.id === id)) id = 'personal';
            for (const panel of sections) panel.hidden = panel.id !== id;
            for (const link of links) {
                if (link.dataset.profileNav === id) link.setAttribute('aria-current', 'location');
                else link.removeAttribute('aria-current');
            }
        }
        const serverSection = workspace.dataset.activeSection;
        activate(serverSection !== 'personal' ? serverSection : location.hash.slice(1) || 'personal');
        for (const link of links) link.addEventListener('click', event => {
            event.preventDefault();
            activate(link.dataset.profileNav);
            history.replaceState(null, '', '#' + link.dataset.profileNav);
        });
        window.addEventListener('hashchange', () => activate(location.hash.slice(1)));

        // Amélioration progressive : le formulaire reste utilisable sans JavaScript.
        const confirmation = workspace.querySelector('[data-delete-confirmation]');
        if (confirmation && typeof HTMLDialogElement !== 'undefined' && typeof HTMLDialogElement.prototype.showModal === 'function') {
            const details = confirmation.querySelector('details');
            const form = details.querySelector('form');
            const showOnError = details.open;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-danger profile-settings__danger profile-settings__delete-toggle';
            button.textContent = 'Supprimer mon compte';
            button.setAttribute('aria-haspopup', 'dialog');
            const dialog = document.createElement('dialog');
            dialog.className = 'profile-delete-dialog';
            dialog.id = 'profile-delete-dialog';
            dialog.setAttribute('aria-labelledby', 'profile-delete-confirm-title');
            button.setAttribute('aria-controls', dialog.id);
            dialog.append(form);
            details.replaceWith(button, dialog);
            const password = form.elements.current_password;
            const cancel = form.querySelector('.profile-settings__delete-actions a');
            button.addEventListener('click', () => { dialog.showModal(); password.focus(); });
            cancel.addEventListener('click', event => { event.preventDefault(); dialog.close(); });
            dialog.addEventListener('close', () => {
                const eye = form.querySelector('[data-password-toggle]');
                if (password.type === 'text') eye?.click();
                password.value = '';
                button.focus();
            });
            if (showOnError) { dialog.showModal(); password.focus(); }
        }
    }
}

// Réutilisation du masque postal et de l'API des villes dans la gestion des crèmeries.
if (typeof document !== 'undefined') {
    const form = document.querySelector('[data-owner-shop-form]');
    if (form) {
        bindFormat(form.elements.postal_code, postalChars, formatPostal, 6, 'Entre un code postal au format A1A 1A1.');
        const province = form.elements.province_id;
        const city = form.elements.city_id;
        const status = form.querySelector('[data-owner-city-status]');
        const retry = form.querySelector('[data-owner-city-retry]');
        const submit = form.querySelector('button[type="submit"]');
        let request;
        async function loadCities(keep = '') {
            request?.abort();
            const current = new AbortController(); request = current;
            city.replaceChildren(new Option('Choisir une ville', ''));
            city.disabled = submit.disabled = true;
            status.hidden = retry.hidden = true;
            if (!province.value) { submit.disabled = false; city.disabled = false; return; }
            status.textContent = 'Chargement des villes…'; status.hidden = false;
            try {
                const response = await fetch(form.dataset.citiesUrl, {method: 'POST', body: new URLSearchParams({province_id: province.value}), signal: current.signal});
                if (!response.ok) throw new Error('HTTP ' + response.status);
                const cities = await response.json();
                if (!Array.isArray(cities) || !cities.every(item => item && /^\d+$/.test(String(item.id)) && typeof item.name === 'string')) throw new Error('Réponse invalide');
                if (request !== current) return;
                for (const item of cities) city.add(new Option(item.name, String(item.id)));
                city.value = keep;
                if (city.selectedIndex < 0) city.value = '';
                city.disabled = submit.disabled = false;
                status.hidden = true;
                if (!cities.length) { status.textContent = 'Aucune ville disponible.'; status.hidden = false; }
            } catch (error) {
                if (request !== current || error.name === 'AbortError') return;
                status.textContent = 'Impossible de charger les villes.'; status.hidden = retry.hidden = false;
            }
        }
        province.addEventListener('change', () => loadCities());
        retry.addEventListener('click', () => loadCities());
        // En édition, conserver la ville actuelle lors du premier chargement.
        if (province.value) loadCities(city.value);
        else { city.replaceChildren(new Option('Choisir une ville', '')); }
    }
}
