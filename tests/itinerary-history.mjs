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
    el('trip-history').dataset={change:'change',list:'list',invoice:'invoice/RECORD',open:'open/RECORD',save:'save'};
    el('trip-search').elements={_token:{value:'token'}};
    el('trip-plane').content={cloneNode:()=>new Element('svg')};
    el('history-query').value='ABC123';
    let prints=0, fail=false, saved;
    let approve=false, archived=false;
    const fetch=async(url,opts)=>{
        assert.equal(opts.headers['X-CSRF-TOKEN'],'token');
        if(url==='change'){
            assert.deepEqual(JSON.parse(opts.body),{ids:[12],restore:archived});
            archived=!archived;
            return {ok:true,status:204};
        }
        if(url==='list'){
            const {removed,...filters}=JSON.parse(opts.body);
            assert.deepEqual(filters,{page:1,search:'ABC123'});
            if(removed!==archived) return {ok:true,json:()=>({items:[]})};
            return {ok:true,json:()=>({items:[{id:12,names:'TEST PERSON',pnr:'ABC123',username:'tester'}]})};
        }
        if(url==='open/12') return {ok:true,json:()=>draft};
        assert.equal(url,'save');
        saved=JSON.parse(opts.body);
        return {ok:!fail,status:fail?419:204};
    };
    runInNewContext(script,{URL,AbortSignal,fetch,confirm:()=>approve,window:{print(){prints++}},
        document:{documentElement:{lang},getElementById:el,createElement:t=>new Element(t)}});
    el('trip-history').open=true;
    el('trip-history').ontoggle();
    await new Promise(resolve=>setImmediate(resolve));
    const select=()=>{
        const checkbox=el('history-results').querySelector('input');
        checkbox.checked=true;
        checkbox.onchange();
    };
    select();
    await el('history-action').onclick();
    assert.equal(archived,false);
    approve=true;
    await el('history-action').onclick();
    assert.equal(archived,true);
    assert.equal(el('history-results').children.length,0);
    await el('history-removed').onclick();
    assert.equal(el('history-results').querySelector('a'),undefined);
    assert.equal(el('history-results').querySelector('button'),undefined);
    select();
    await el('history-action').onclick();
    assert.equal(archived,false);
    await el('history-removed').onclick();
    approve=false;
    assert.equal(el('history-results').querySelector('a').href,'invoice/12');
    await el('history-results').querySelector('button').onclick();
    const controls=el('legs').querySelectorAll('input');
    const dates=controls.filter(field=>field.type==='date');
    assert.equal(dates.length,3);
    assert.equal(dates[0].value,'2027-01-10');
    assert.equal(controls.find(field=>field.name==='dep').value,'08:00');
    el('trip-edit').onsubmit({preventDefault(){}});
    await el('print-trip').onclick();
    assert.equal(saved.source_id,12);
    assert.deepEqual(saved.passengers,draft.passengers);
    assert.equal(saved.segments[0].flight,'3T202');
    assert.equal(saved.segments[0].dep,draft.segments[0].dep);
    assert.equal(saved.segments[0].arr,draft.segments[0].arr);
    assert.equal(prints,1);
    fail=true;
    await el('print-trip').onclick();
    assert.equal(prints,1);
    assert.equal(el('print-trip').disabled,false);
    assert.equal(el('trip-paper').hidden,false);
    el('back-trip').onclick();
    fail=false;
    dates[1].value='2027-01-11';
    dates[1].oninput();
    dates[2].value='2027-01-09';
    dates[2].oninput();
    controls.find(field=>field.name==='report').value='23:00';
    el('trip-edit').onsubmit({preventDefault(){}});
    await el('save-trip').onclick();
    assert.equal(saved.segments[0].arr,'11 Jan 2027 10:00');
    assert.equal(saved.segments[0].report,'09 Jan 2027 23:00');
    assert.equal(prints,1);
    el('back-trip').onclick();
    el('connect-leg').onclick();
    const optional=el('legs').children[1].querySelector('details');
    assert.ok(optional);
    assert.ok(!optional.open);
    assert.equal(el('legs').children[0].querySelector('details'),undefined);
    const next=el('legs').children[1].querySelectorAll('input');
    const report=next.find(input=>input.name==='report');
    assert.equal(report.required,false);
    assert.equal(report.readStamp(),'');
    optional.open=true;
    report.value='06:00';
    assert.equal(report.readStamp(),'06:00');
    assert.equal(next.find(input=>input.name==='from').value,'JED');
    assert.equal(next.find(input=>input.type==='date').value,'2027-01-11');
    next.find(input=>input.name==='to').value='DXB';
    el('return-leg').onclick();
    assert.equal(el('legs').children[2].querySelector('details'),undefined);
    const back=el('legs').children[2].querySelectorAll('input');
    assert.equal(back.find(input=>input.name==='from').value,'DXB');
    assert.equal(back.find(input=>input.name==='to').value,'PZU');
    assert.equal(back.find(input=>input.type==='date').value,'');

    // A saved connecting ticket can contain a second report before arrival.
    draft.passengers[0].passport='X01234567';
    draft.segments[0].aircraft='Airbus A320';
    draft.segments[0].report='05:00';
    draft.segments.push({flight:'3T203',airline:'Tarco Aviation',from:'JED',to:'DXB',
        dep:'10 Jan 27 12:30',arr:'10 Jan 27 16:00',report:'09:30'});
    el('trip-edit').hidden=true;
    el('trip-history').hidden=false;
    el('trip-history').open=true;
    el('trip-history').ontoggle();
    await new Promise(resolve=>setImmediate(resolve));
    await el('history-results').querySelector('button').onclick();
    el('trip-edit').onsubmit({preventDefault(){}});
    const cards=el('trip-output').querySelectorAll('section');
    assert.equal(cards.length,2);
    assert(cards[0].querySelectorAll('bdi').some(n=>n.textContent==='05:00'));
    assert(!cards[1].querySelectorAll('bdi').some(n=>n.textContent==='09:30'));
    await el('save-trip').onclick();
    assert.equal(saved.passengers[0].passport,'X01234567');
    assert.equal(saved.segments[0].aircraft,'Airbus A320');
    assert.equal(saved.segments[1].report,'09:30');
    el('trip-edit').oninput({target:controls[0]});
    await el('save-trip').onclick();
    assert.equal(saved.segments[1].report,'');
}
console.log('History checks passed');
