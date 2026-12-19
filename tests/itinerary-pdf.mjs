import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {runInNewContext} from 'node:vm';
const window={};
const source=readFileSync(new URL('../public/js/a4-pdf.js',import.meta.url),'utf8');
runInNewContext(source,{window,Blob,TextEncoder,URL});
const page=new Uint8Array([255,216,255,217]);
for (const n of [1,2,4]) {
    const pdf=window.midnightA4Pdf(Array(n).fill(page));
    const raw=Buffer.from(await pdf.arrayBuffer()).toString('latin1');
    assert.equal(pdf.type,'application/pdf');
    assert.equal(raw.match(/\/Type \/Page\b/g).length,n);
    assert.doesNotMatch(raw,/\/URI|\/Annots|https?:|\/CreationDate/);
    assert.ok(raw.slice(Number(raw.match(/startxref\n(\d+)/)[1])).startsWith('xref'));
    for (const [i,entry] of [...raw.matchAll(/(\d{10}) 00000 n/g)].entries())
        assert.ok(raw.slice(Number(entry[1])).startsWith((i+1)+' 0 obj'));
}
const invoice=await window.midnightA4Pdf([page,page],{page:1,rect:[35,35,110,110],href:'https://example.test/v/12'}).text();
assert.equal(invoice.match(/\/Annots/g).length,1);
assert.ok(invoice.includes('/URI (https://example.test/v/12)'));
console.log('PDF structure and invoice link checks passed');
