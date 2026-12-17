import assert from 'node:assert/strict';
import vm from 'node:vm';
import { readFileSync, existsSync } from 'node:fs';

let Preview;
let timer;
const handlers = {};
const input = {value:'', validity:'', setCustomValidity(value){this.validity=value;}, addEventListener(name, cb){handlers[name]=cb;}};
const preview = {children:[], replaceChildren(...children){this.children=children;}};
const status = {textContent:''};
class HTMLElement {
    constructor(){this.dataset={base:'/cone',previewAlt:'Aperçu du produit'};}
    hasAttribute(name){return name==='data-catalog-image';}
    querySelector(selector) {
        if(selector.startsWith('[data-image-url]')) return input;
        if(selector==='[data-image-preview]') return preview;
        if(selector==='[data-image-status]') return status;
        return null;
    }
}
class Image { async decode(){ if(this.src.includes('missing')) throw new Error('404'); }}
vm.runInNewContext(readFileSync(new URL('../public/js/image-preview.js', import.meta.url), 'utf8'), {
    HTMLElement, Image, URL, decodeURIComponent,
    window:{location:{origin:'https://cone.test'}},
    customElements:{define(name,cls){Preview=cls;}},
    clearTimeout(){timer=null;}, setTimeout(cb){timer=cb;return 1;},
});
new Preview().connectedCallback();
const path='/public/assets/images/Creme_Glace/1_Boule/pistache.jpg';
assert.ok(existsSync(new URL('..'+path,import.meta.url)));
input.value=path; handlers.input(); await timer();
assert.equal(preview.children[0].src,'https://cone.test/cone'+path);
input.value='https://example.com/glace.jpg'; handlers.input(); await timer();
assert.equal(preview.children[0].src,'https://example.com/glace.jpg');
input.value='javascript:alert(1)'; handlers.input();
assert.notEqual(input.validity,'');
assert.equal(preview.children.length,0);
input.value='https://example.com/missing.jpg'; handlers.input(); await timer();
assert.match(status.textContent,/Impossible de charger/);
input.value=''; handlers.input();
assert.equal(input.validity,'');
assert.equal(status.textContent,'');
console.log('BILAN : 8 assertions aperçu image réussies.');
