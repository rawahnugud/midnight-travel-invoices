import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {runInNewContext} from 'node:vm';

const script=readFileSync(new URL('../public/js/itinerary.js',import.meta.url),'utf8')
    .replace(/^import .*$/m,'').replace('import.meta.url',"'https://example.test/js/itinerary.js'");
class Element {
    constructor(tag) {this.tag=tag; this.children=[];this.textContent='';this.dataset={};this.classList={toggle(){}};}
    get firstElementChild(){return this.children[0]}
    append(node){this.children.push(node)}
    replaceChildren(){this.children=[]}
    querySelectorAll(t){return this.children.flatMap(c=>c.tag===t?[c]:c.querySelectorAll(t))}
    querySelector(t){return this.querySelectorAll(t)[0]}
    closest(){return this}
    scrollIntoView(){}
}
for (const lang of ['en','ar']) {
    const nodes={}, el=id=>nodes[id]??=new Element(id);
    const draft={pnr:'ABC123',passengers:[{name:'TEST PERSON',ticket:'0001234567890'}],
        segments:[{flight:'3T202',airline:'Tarco Aviation',from:'PZU',to:'JED',dep:'10 Jan 27 08:00',arr:'10 Jan 27 10:00'}]};
    el('trip-edit').elements={reference:{value:''}};
    el('trip-edit').hidden=true;
    el('trip-history').dataset={list:'list',open:'open/RECORD',save:'save'};
    el('trip-search').elements={_token:{value:'token'}};
    el('trip-plane').content={cloneNode:()=>new Element('svg')};
    el('history-query').value='ABC123';
    let prints=0, fail=false, saved;
    const fetch=async(url,opts)=>{
        assert.equal(opts.headers['X-CSRF-TOKEN'],'token');
        if(url==='list'){
            assert.deepEqual(JSON.parse(opts.body),{page:1,search:'ABC123'});
            return {ok:true,json:()=>({items:[{id:12,names:'TEST PERSON',pnr:'ABC123',username:'tester'}]})};
        }
        if(url==='open/12') return {ok:true,json:()=>draft};
        assert.equal(url,'save');
        saved=JSON.parse(opts.body);
        return {ok:!fail,status:fail?419:204};
    };
    runInNewContext(script,{URL,AbortSignal,fetch,confirm:()=>false,window:{print(){prints++}},
        document:{documentElement:{lang},getElementById:el,createElement:t=>new Element(t)}});
    el('trip-history').open=true;
    el('trip-history').ontoggle();
    await new Promise(resolve=>setImmediate(resolve));
    await el('history-results').querySelector('button').onclick();
    el('trip-edit').onsubmit({preventDefault(){}});
    await el('print-trip').onclick();
    assert.equal(saved.source_id,12);
    assert.deepEqual(saved.passengers,draft.passengers);
    assert.equal(saved.segments[0].flight,'3T202');
    assert.equal(prints,1);
    fail=true;
    await el('print-trip').onclick();
    assert.equal(prints,1);
    assert.equal(el('print-trip').disabled,false);
    assert.equal(el('trip-paper').hidden,false);
}
console.log('History checks passed');
