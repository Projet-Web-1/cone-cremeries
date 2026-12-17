function fields(period) { return [...period.querySelectorAll('[data-hours-time]')]; }
function periods(day) { return [...day.querySelectorAll('[data-hours-period]')]; }
function refresh(day) {
    day.querySelector('[data-hours-add]').hidden = periods(day).every(period => !period.hidden);
    const ranges = periods(day).filter(period => !period.hidden).map(period => fields(period).map(input => input.value))
        .filter(pair => pair[0] && pair[1]).map(pair => pair.join('–'));
    day.querySelector('[data-hours-summary]').textContent = ranges.length ? ranges.join(' · ') : 'Fermé / non renseigné';
}

document.addEventListener('input', event => {
    if (!event.target.matches('[data-hours-time]')) return;
    const digits = event.target.value.replace(/\D/g, '').slice(0, 4);
    event.target.value = digits.length >= 2 ? digits.slice(0, 2) + ':' + digits.slice(2) : digits;
});
document.addEventListener('focusout', event => {
    if (!event.target.matches('[data-hours-time]')) return;
    const digits = event.target.value.replace(/\D/g, '');
    if (digits.length === 1 || digits.length === 2) event.target.value = digits.padStart(2, '0') + ':00';
    if (digits.length === 3) event.target.value = '0' + digits[0] + ':' + digits.slice(1);
    refresh(event.target.closest('[data-hours-day]'));
});
document.addEventListener('click', event => {
    const button = event.target.closest('[data-hours-add], [data-hours-remove], [data-hours-copy]');
    if (!button) return;
    const root = button.closest('.shop-hours-settings');
    const day = button.closest('[data-hours-day]');
    if (button.hasAttribute('data-hours-add')) {
        const next = periods(day).find(period => period.hidden);
        if (next) { next.hidden = false; fields(next)[0].focus(); }
        refresh(day);
    } else if (button.hasAttribute('data-hours-remove')) {
        const period = button.closest('[data-hours-period]');
        fields(period).forEach(input => { input.value = ''; });
        period.hidden = true;
        refresh(day);
        day.querySelector('[data-hours-add]').focus();
    } else {
        const days = [...root.querySelectorAll('[data-hours-day]')];
        const values = periods(days[0]).filter(p => !p.hidden).map(p => fields(p).map(input => input.value));
        days.slice(1).forEach(target => {
            periods(target).forEach((period, index) => {
                fields(period).forEach((input, column) => { input.value = values[index]?.[column] ?? ''; });
                period.hidden = index >= values.length;
            });
            refresh(target);
        });
        root.querySelector('[data-hours-status]').textContent = 'Horaires copiés. Modifie les jours différents, puis enregistre.';
    }
});

// Ouvrir le jour à corriger quand la validation HTML refuse une heure.
document.addEventListener('invalid', event => {
    if (event.target.matches('[data-hours-time]')) {
        event.target.closest('[data-hours-day]').open = true;
    }
}, true);
