// Estimation visuelle uniquement : le serveur recalcule les montants à partir du catalogue.
const form = document.querySelector('[data-customize]');
if (form) {
    const total = form.querySelector('[data-customize-total]');
    const quantity = form.querySelector('[name="quantity"]');
    const currency = new Intl.NumberFormat('fr-CA', { style: 'currency', currency: 'CAD' });
    const update = () => {
        let cents = Number(form.dataset.baseCents);
        for (const input of form.querySelectorAll('[data-option-cents]:checked')) {
            cents += Number(input.dataset.optionCents);
        }
        const qty = Number(quantity.value);
        total.textContent = Number.isInteger(qty) && qty >= 1 && qty <= 99
            ? currency.format(cents * qty / 100) : 'Quantité invalide';
    };
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    update();
}
