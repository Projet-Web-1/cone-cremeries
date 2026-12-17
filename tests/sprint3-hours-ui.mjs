import assert from 'node:assert/strict';
import vm from 'node:vm';
import {readFileSync} from 'node:fs';

const handlers = {};
const status = {};
const root = {querySelectorAll: () => days, querySelector: () => status};
function day() {
    const result = {summary: {}, add: {focus(){}}, periods: []};
    result.querySelectorAll = () => result.periods;
    result.querySelector = selector => selector === '[data-hours-add]' ? result.add : result.summary;
    result.periods = Array.from({length: 3}, (_, index) => {
        const period = {hidden: index !== 0};
        period.inputs = Array.from({length: 2}, () => ({
            value: '', matches: () => true, focus(){}, closest: () => result,
        }));
        period.querySelectorAll = () => period.inputs;
        return period;
    });
    return result;
}
const days = Array.from({length: 7}, day);
vm.runInNewContext(readFileSync(new URL('../public/js/shop-hours.js', import.meta.url), 'utf8'), {
    document: {addEventListener: (name, fn) => {handlers[name] = fn;}},
});
const monday = days[0];
const [open, close] = monday.periods[0].inputs;
open.value = '1a1'; handlers.input({target: open});
assert.equal(open.value, '11:');
handlers.focusout({target: open}); assert.equal(open.value, '11:00');
close.value = '2130'; handlers.input({target: close}); assert.equal(close.value, '21:30');
const click = (name, day, period = null) => {
    const button = {hasAttribute: key => key === name, closest: selector => selector === '.shop-hours-settings' ? root : selector === '[data-hours-day]' ? day : period};
    handlers.click({target: {closest: () => button}});
};
click('data-hours-add', monday);
assert.equal(monday.periods[1].hidden, false);
monday.periods[1].inputs[0].value = '22:00'; monday.periods[1].inputs[1].value = '24:00';
click('data-hours-copy', monday);
assert.equal(days[6].periods[0].inputs[0].value, '11:00');
assert.equal(days[6].periods[1].inputs[1].value, '24:00');
assert.equal(days[6].periods[1].hidden, false);
click('data-hours-remove', days[6], days[6].periods[1]);
assert.equal(days[6].periods[1].hidden, true);
assert.equal(days[6].periods[1].inputs[0].value, '');
assert.equal(monday.periods[1].inputs[0].value, '22:00');
console.log('BILAN : 10 assertions — formatage, créneaux, copie et exceptions.');
