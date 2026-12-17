import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const total = { textContent: '' };
const quantity = { value: '1' };
const options = [];
const listeners = {};
const form = {
    dataset: { baseCents: '550' },
    querySelector(selector) { return selector === '[data-customize-total]' ? total : quantity; },
    querySelectorAll() { return options; },
    addEventListener(event, callback) { listeners[event] = callback; },
};
const currency = new Intl.NumberFormat('fr-CA', { style: 'currency', currency: 'CAD' });
vm.runInNewContext(readFileSync(new URL('../public/js/product-customize.js', import.meta.url), 'utf8'), { document: { querySelector: () => form }, Intl });
assert.equal(total.textContent, currency.format(5.5));
options.push({ dataset: { optionCents: '125' } }, { dataset: { optionCents: '50' } });
listeners.change();
assert.equal(total.textContent, currency.format(7.25));
quantity.value = '2';
listeners.input();
assert.equal(total.textContent, currency.format(14.5));
quantity.value = '0'; listeners.input();
assert.equal(total.textContent, 'Quantité invalide');
quantity.value = '2.5'; listeners.input();
assert.equal(total.textContent, 'Quantité invalide');
console.log('BILAN : 5/5 tests JavaScript de personnalisation');
