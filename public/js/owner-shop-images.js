// Les trois champs existent dans Twig : sans JS, le formulaire reste utilisable.
for (const fieldset of document.querySelectorAll('[data-shop-images]')) {
    const rows = [...fieldset.querySelectorAll('[data-image-row]')];
    const add = fieldset.querySelector('[data-add-image]');
    const count = fieldset.querySelector('[data-image-count]');
    function refresh() {
        const visible = rows.filter(row => !row.hidden).length;
        add.hidden = visible === rows.length;
        count.hidden = false;
        count.textContent = `${visible} / ${rows.length} images`;
    }
    function setVisible(row, visible) {
        row.hidden = !visible;
        for (const input of row.querySelectorAll('input')) {
            input.disabled = !visible;
        }
        if (visible) row.querySelector('.owner-shop-form__image-purpose')?.dispatchEvent(new Event('change'));
    }
    function values(row) {
        return { url: row.querySelector('[data-image-url]').value,
            kind: row.querySelector('input[type="radio"]:checked')?.value ?? '',
            alt: row.querySelector('input[name^="image_alts["]').value };
    }
    function assign(row, value) {
        const url = row.querySelector('[data-image-url]');
        url.value = value.url;
        for (const radio of row.querySelectorAll('input[type="radio"]')) radio.checked = radio.value === value.kind;
        row.querySelector('input[name^="image_alts["]').value = value.alt;
        row.querySelector('.owner-shop-form__image-purpose')?.dispatchEvent(new Event('change'));
        url.dispatchEvent(new Event('input'));
    }
    for (const [index, row] of rows.entries()) {
        const url = row.querySelector('[data-image-url]');
        if (index === 0) continue;
        const remove = row.querySelector('[data-remove-image]');
        remove.hidden = false;
        setVisible(row, Boolean(url.value.trim()));
        remove.addEventListener('click', () => {
            const remaining = rows.filter(item => !item.hidden && item !== row).map(values);
            rows.forEach((item, i) => {
                setVisible(item, i < remaining.length);
                assign(item, remaining[i] ?? {url: '', kind: '', alt: ''});
                if (i >= remaining.length) setVisible(item, false);
            });
            refresh();
            add.focus();
        });
    }
    add.addEventListener('click', () => {
        const row = rows.find(item => item.hidden);
        if (row) { setVisible(row, true); row.querySelector('[data-image-url]').focus(); }
        refresh();
    });
    // Corriger aussi d'éventuels trous après une erreur de validation du serveur.
    const initial = rows.filter(row => !row.hidden).map(values);
    rows.forEach((row, i) => {
        setVisible(row, i < initial.length);
        assign(row, initial[i] ?? {url: '', kind: '', alt: ''});
        if (i >= initial.length) setVisible(row, false);
    });
    refresh();
}
