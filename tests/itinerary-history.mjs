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
    const next=el('legs').children[1].querySelectorAll('input');
    assert.equal(next.find(input=>input.name==='from').value,'JED');
    assert.equal(next.find(input=>input.type==='date').value,'2027-01-11');
    const dep=next.find(input=>input.name==='dep');
    const report=next.find(input=>input.name==='report');
    const auto=next.find(input=>input.type==='checkbox');
    const [departure,arrival,reportDate]=next.filter(input=>input.type==='date');
    assert.equal(auto.checked,true);
    dep.value='02:45';
    dep.oninput();
    assert.equal(report.readStamp(),'10 Jan 2027 23:45');
    departure.value='2027-01-01';
    departure.oninput();
    assert.equal(arrival.value,departure.value);
    assert.equal(report.readStamp(),'31 Dec 2026 23:45');
    dep.value='03:00';
    dep.oninput();
    assert.equal(report.readStamp(),'00:00');
    assert.equal(reportDate.value,'');
    report.value='01:00';
    report.oninput();
    dep.value='10:30';
    dep.oninput();
    assert.equal(report.readStamp(),'01:00');
    auto.checked=true;
    auto.onchange();
    assert.equal(report.readStamp(),'07:30');
    assert.equal(controls.find(input=>input.type==='checkbox').checked,false);
    next.find(input=>input.name==='to').value='DXB';
    el('return-leg').onclick();
    const back=el('legs').children[2].querySelectorAll('input');
    assert.equal(back.find(input=>input.name==='from').value,'DXB');
    assert.equal(back.find(input=>input.name==='to').value,'PZU');
    assert.equal(back.find(input=>input.type==='date').value,'');
}
console.log('History checks passed');
