import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {runInNewContext} from 'node:vm';

const source=readFileSync(new URL('../public/js/itinerary.js',import.meta.url),'utf8');
const timing=source.slice(source.indexOf('const zones ='),source.indexOf('function entries('));
for(const ar of [false,true]){
    const {instant,elapsed,connection}=runInNewContext(timing+'\n;({instant,elapsed,connection})',
        {tr:(en,arabic)=>ar?arabic:en});
    const first={from:'Port Sudan (PZU)',to:'Khartoum (KRT)',arr:'22-Dec-26 07:15'};
    const next={from:'KRT',to:'CAI',dep:'22 Dec 2026 11:30'};
    assert.equal(connection(first,next),ar?'توقف في KRT · 4 س 15 د':'Layover in KRT · 4 h 15 min');
    for(const change of [{from:'JED'},{dep:'23 Dec 26 07:15'},{to:'PZU'},{dep:'21 Dec 26 10:00'}])
        assert.equal(connection(first,{...next,...change}),'');
    const late=instant('PZU','22/Dec/26 22:30');
    assert.equal(elapsed(late,instant('JED','23 Dec 26 01:00')),ar?'1 س 30 د':'1 h 30 min');
    for(const input of ['31 Feb 26 20:00','22 Dec 26 25:00','unknown'])
        assert.equal(instant('KRT',input),undefined);
    assert.equal(elapsed(late,instant('XYZ','23 Dec 26 01:00')),'');
    assert.equal(instant('IST','22 Dec 26 00:00'),Date.UTC(2026,11,21,21));
}
console.log('Itinerary time and connection checks passed');
