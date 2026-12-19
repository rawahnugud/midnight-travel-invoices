import assert from 'node:assert/strict';
import {parsePdfPage, parseTicket, readPdf, combineTickets} from '../public/js/trip-reader.js';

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

const tarco = header+' Travel Itinerary 3T202 05:00 Port Sudan (PZU) Jeddah, King Abdulaziz Intl (JED) 10 Jan 27 08:00 10 Jan\n27 10:00 1 H Economy class OK Fare Details Hand baggage allowance 2Pc/23Kg 7kg SDG 99999 Fare Rules';
const a = parseTicket(tarco);
const b = parseTicket(tarco.replace('TEST PERSON','SECOND PERSON').replace('0001234567890','0001234567891'));
assert.deepEqual(a.segments[0],{flight:'3T202',airline:'Tarco Aviation',report:'05:00',from:'Port Sudan (PZU)',to:'Jeddah, King Abdulaziz Intl (JED)',dep:'10 Jan 27 08:00',arr:'10 Jan 27 10:00',originTerminal:'1',destinationTerminal:'H',cabin:'Economy class',bags:'2Pc/23Kg',hand:'7kg'});
assert.equal(combineTickets([a,b,a]).passengers.length,2);
assert.equal(combineTickets([a,b]).segments.length,1);
for (const changed of [tarco.replace('ABC123','ZXY123'),tarco.replace('7kg','5kg'),tarco.replace('08:00','08:30')])
    assert.throws(()=>combineTickets([a,parseTicket(changed)]),/different itineraries/);
const overnight = parseTicket(header+' '+first.replace('17-Dec-26 21:45','18-Dec-26 01:00')+' Fare Details 46 Kg Fare Rules 30 Kg');
assert.equal(overnight.segments[0].bags,'46 Kg');
assert.equal(overnight.segments[0].arr,'18-Dec-26 01:00');
assert.equal(parseTicket(header+' '+first.replace('J4321','SD 123')).segments[0].airline,'Sudan Airways');

const edited=header+' Travel Itinerary 3T123 03:00 Port Sudan (PZU) Entebbe/Kampala (EBB) 06:00 26 10:30 1 Economy class OK Fare Details Baggage allowance Excess bag paid Seat Hand baggage allowance PZU ➜ EBB 2Pc/23 Kg 0Pc/0 Kg 7kg USD 123 Fare Rules';
const item=(str,x,y,width=30)=>({str,transform:[1,0,0,1,x,y],width});
const table=[item('Departure',267,656),item('Arrival',309,656),item('terminal',356,656),
    item('terminal',412,656),item('Cabin',467,656),item('3T123',36,632),
    item('06:00',276,630),item('26',316,634),item('10:30',311,626),item('1',367,634),
    item('22',308,642),item('-',316,642),item('Feb',320,642),item('22',268,639),item('Feb 26',280,639)];
const corrected=parsePdfPage([{str:edited},...table]);
assert.equal(corrected.segments[0].dep,'22 Feb 26 06:00');
assert.equal(corrected.segments[0].arr,'22 Feb 26 10:30');
assert.equal(corrected.segments[0].originTerminal,'1');
assert.equal(corrected.segments[0].bags,'2Pc/23 Kg');
assert.equal(corrected.segments[0].hand,'7kg');
assert.equal(parseTicket(edited.replace('2Pc/23 Kg 0Pc/0 Kg 7kg','46 Kg 0 Kg').replace('Hand baggage allowance','')).segments[0].bags,'46 Kg');
console.log('Itinerary checks passed');
