import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = readFileSync(new URL('../public/js/cart-drawer.js', import.meta.url), 'utf8')
    .replace("import { toast } from './toast.js';", '');
function element() {
    return {events:{}, dataset:{}, hidden:false, attributes:{}, isConnected:true,
        addEventListener(name, fn){this.events[name]=fn;},
        setAttribute(name,value){this.attributes[name]=value;},
        removeAttribute(name){delete this.attributes[name];},
        focus(){this.focused=true;},
    };
}
const trigger = element(), drawer = element(), retry = element(), close = element(), badge = element();
const status = element(), button = element(), content = {...element(),
    replaceChildren(...nodes){this.children=nodes;},
    querySelectorAll(){return [button];}};
drawer.id='cart-drawer'; drawer.dataset.cartUrl='/panier'; drawer.open=false;
drawer.showModal=function(){this.open=true;};
drawer.close=function(){this.open=false;this.events.close();};
drawer.querySelector=selector=>({
    '[data-cart-content]':content, '[data-cart-status]':status, '[data-cart-retry]':retry, '[data-cart-close]':close
})[selector];
let page, sent, ok=true, count=2;
const fragment = element();
const docHandlers={};
const pageWithCart=()=>({querySelector(selector){
    if(selector==='[data-cart-preview]') return fragment;
    if(selector==='[data-cart-count]') return {textContent:String(count),getAttribute:()=>count+' articles'};
    return null;
}});
page=pageWithCart();
class Form { action='https://cone.test/panier'; method='post'; }
class FormData { constructor(){this.values=new Map();} append(k,v){this.values.set(k,v);} }
const context={
    document:{querySelector:s=>s==='[data-cart-drawer]'?drawer:trigger,
        querySelectorAll:()=>[badge],activeElement:trigger,addEventListener:(name,fn)=>{docHandlers[name]=fn;}},
    URL, AbortController, location:{href:'https://cone.test/shops/1/menu'}, HTMLFormElement:Form, FormData,
    DOMParser:class{parseFromString(){return page;}},
    fetch:async(url,options)=>{sent=options;return {url:'https://cone.test/panier',ok,text:async()=>''};},
    toast(){},
};
vm.runInNewContext(source,context);
let prevented=false;
trigger.events.click({button:0,preventDefault(){prevented=true;}});
await new Promise(resolve=>setImmediate(resolve));
assert.equal(prevented,true);
assert.equal(drawer.open,true);
assert.equal(content.children[0],fragment);
assert.equal(badge.textContent,'2');
assert.equal(status.textContent,'');
count=3;
await drawer.events.submit({target:new Form(),submitter:{name:'action',value:'update'},preventDefault(){}});
assert.equal(sent.method,'POST');
assert.equal(sent.body.values.get('action'),'update');
assert.equal(badge.textContent,'3');
assert.equal(button.disabled,false);
close.events.click();
assert.equal(drawer.open,false);
assert.equal(trigger.focused,true);
count=4;
docHandlers['cone:cart-added']({detail:{page:pageWithCart()}});
assert.equal(drawer.open,true);
assert.equal(badge.textContent,'4');
ok=false;
await retry.events.click();
assert.equal(retry.hidden,false);
assert.match(status.textContent,/Impossible/);
console.log('BILAN : 15 assertions — panneau, actualisation, erreurs et retour du focus.');
