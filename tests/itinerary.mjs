import assert from 'node:assert/strict';
import {parseTicket, readPdf} from '../public/js/trip-reader.js';

const first = 'J4321 17:30 Port Sudan (PZU) Khartoum (KRT) 17-Dec-26 20:30 17-Dec-26 21:45 1 1 Economy class OK';
const second = 'J4320 04:00 Khartoum (KRT) Port Sudan (PZU) 24 Dec 26 07:00 24 Dec 26 08:15 1 1 Economy class OK';
const header = 'ABC123 Booking reference # Passenger Name Ticket Number Mr. TEST PERSON 0001234567890 Adult(s) +249123456789 P9999999';
const ticket = parseTicket(header+' Travel Itinerary '+first+' '+second+' Fare Details 1Pc/20 Kg SDG 2,860,000 1Pc/23 Kg Payment Receipt');
assert.equal(ticket.pnr,'ABC123');
assert.deepEqual(ticket.passengers,[{name:'Mr. TEST PERSON',ticket:'0001234567890'}]);
assert.equal(ticket.segments.length,2);
assert.equal(ticket.segments[0].report,'17:30');
assert.equal(ticket.segments[0].dep,'17-Dec-26 20:30');
assert.equal(ticket.segments[1].arr,'24 Dec 26 08:15');
assert.equal(ticket.segments[1].bags,'1Pc/23 Kg');
assert.doesNotMatch(JSON.stringify(ticket),/2,860|SDG|Payment|Fare|P9999999|249123/);
assert.equal(parseTicket('Booking reference # 02PWCB').pnr,'02PWCB');
assert.equal(parseTicket('Random receipt SDG 3500').segments.length,0);
const two = parseTicket(header+' Mrs. SAMPLE TWO 0001234567891 '+first+' Fare Details 1Pc/20 Kg');
assert.equal(two.passengers.length,2);
assert.equal(two.segments[0].bags,undefined);
const pdf={getDocument:()=>({destroy:async()=>{},promise:Promise.resolve({numPages:2,getPage:async i=>({
    getTextContent:async()=>({items:[{str:i===1?header:header.replace('ABC123','D45678')}]}),cleanup(){}
})})})};
await assert.rejects(readPdf(pdf,new Uint8Array()),/multiple bookings/);
console.log('Itinerary checks passed');
