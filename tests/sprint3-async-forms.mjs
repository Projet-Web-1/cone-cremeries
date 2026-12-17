import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = readFileSync(new URL('../public/js/async-forms.js', import.meta.url), 'utf8')
    .replace("import { toast } from './toast.js';", '')
    .replace('export function formPayload', 'function formPayload');
const messages = [];
let handle, response, sent, focused = false, applied = false, replaced = false;
let activeRoot;
const button = {disabled: false, name: 'action', value: 'option', dataset: {}};
const badge = {textContent: '0', setAttribute() {}};
const currentOption = {
    elements: {namedItem(name) {return name === 'type' ? {value: ''} : {focus() {focused = true;}};}},
};
const oldPart = {replaceWith() {replaced = true;}};
const newPart = {};
const root = {
    dataset: {asyncRoot: 'catalog'},
    attributes: {},
    setAttribute(key, value) {this.attributes[key] = value;},
    getAttribute(key) {return this.attributes[key] ?? null;},
    removeAttribute(key) {delete this.attributes[key];},
    querySelectorAll() {return [button];},
    querySelector(selector) {
        if (selector === '[data-option-create]') return currentOption;
        if (selector === '[data-async-part="options"]') return oldPart;
        return null;
    },
    replaceWith() {applied = true;},
};
activeRoot = root;
class Form {
    constructor() {
        this.dataset = {asyncForm:'options'};
        this.action = 'https://cone.test/catalog';
        this.method = 'post';
    }
    closest() {return activeRoot;}
    hasAttribute(name) {return name === 'data-option-create';}
}
class FormData {
    constructor() {this.values = new Map([['csrf_token','secret'], ['type','flavor'], ['name','Pistache']]);}
    append(key,value) {this.values.set(key,value);}
    get(key) {return this.values.get(key);}
}
const page = {
    querySelector(selector) {
        if (selector.startsWith('[data-async-root=')) return {querySelector:()=>newPart};
        if (selector === '[data-async-error]') return {textContent:'Doublon'};
        if (selector === '[data-toast-success]') return {textContent:'Option enregistrée'};
        if (selector === '[data-cart-count]') return {textContent:'2', getAttribute:()=> '2 articles'};
        return null;
    },
};
let confirm = true, dispatched = null, navigated = null;
const context = {
    document: {
        addEventListener(name, fn) {handle = fn;},
        dispatchEvent(event) {dispatched = event;},
        querySelector() {return activeRoot;},
        querySelectorAll() {return [badge];},
    },
    HTMLFormElement: Form,
    FormData,
    URL,
    location: {origin:'https://cone.test',href:'https://cone.test/catalog', assign(url){navigated=url;}},
    CustomEvent: class {constructor(type,options){this.type=type; this.detail=options.detail;}},
    history: {replaceState() {}},
    window: {confirm:()=>confirm},
    DOMParser: class {parseFromString(){return page;}},
    fetch: async (url, options) => {sent = options; return response;},
    toast: (message, error=false) => messages.push({message,error}),
};
vm.runInNewContext(source, context);
let prevented = false;
const form = new Form();
const event = {target:form, submitter:button, preventDefault(){prevented=true;}};
response = {ok:true,url:'https://cone.test/catalog',text:async()=>''};
await handle(event);
assert.equal(prevented,true);
assert.equal(sent.body.get('action'),'option');
assert.equal(sent.method,'POST');
assert.equal(sent.body.get('csrf_token'),'secret');
assert.equal(replaced,true);
assert.equal(applied,false);
assert.equal(focused,true);
assert.equal(button.disabled,false);
assert.equal(badge.textContent,'2');
assert.equal(root.getAttribute('aria-busy'),null);
assert.equal(messages.at(-1).error,false);

replaced=false; focused=false;
response = {ok:false,url:'https://cone.test/catalog',text:async()=>''};
await handle(event);
assert.equal(replaced,false);
assert.equal(focused,false);
assert.deepEqual(messages.at(-1),{message:'Doublon',error:true});
assert.equal(button.disabled,false);

confirm=false;
button.dataset.confirm='Vider ?';
sent=null;
await handle(event);
assert.equal(sent,null);
confirm=true; delete button.dataset.confirm;

root.dataset.asyncRoot='customize';
form.dataset.asyncForm='cart-add';
response = {ok:true,url:'https://cone.test/cart',text:async()=>''};
await handle(event);
assert.equal(replaced,false);
assert.equal(applied,false);
assert.equal(badge.textContent,'2');
assert.equal(dispatched.type,'cone:cart-added');
assert.equal(dispatched.detail.page,page);
assert.equal(messages.at(-1).error,false);
root.dataset.asyncRoot='cart';
form.dataset.asyncForm='checkout';
response = {ok:true,url:'https://cone.test/account/orders/5',text:async()=>''};
await handle(event);
assert.equal(navigated,'https://cone.test/account/orders/5');
assert.equal(root.getAttribute('aria-busy'),null);
console.log('BILAN : 24 assertions Fetch, fragments, confirmation, compteur et reçu réussies.');
