import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
const source = await readFile(new URL('../public/js/profile-controls.js', import.meta.url), 'utf8');
const {formatPhone, formatPostal} = await import('data:text/javascript;base64,' + Buffer.from(source).toString('base64'));
const cases = [
    [formatPhone, '', ''], [formatPhone, '51', '51'], [formatPhone, '514', '(514)'],
    [formatPhone, '5147', '(514) 7'], [formatPhone, '5147710000', '(514) 771-0000'],
    [formatPhone, '(514) 771-0000', '(514) 771-0000'], [formatPhone, 'abc514771000099', '(514) 771-0000'],
    [formatPostal, '', ''], [formatPostal, 'h2a', 'H2A'], [formatPostal, 'h2a2v7', 'H2A 2V7'],
    [formatPostal, 'H2A 2V7', 'H2A 2V7'], [formatPostal, 'h2a2v799', 'H2A 2V7'],
];
for (const [fn, input, expected] of cases) { assert.equal(fn(input), expected); console.log('[OK]', fn.name, JSON.stringify(input)); }
console.log(`BILAN : ${cases.length}/${cases.length}`);
