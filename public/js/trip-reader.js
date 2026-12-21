const airlines = {J4:'Badr Airlines', '3T':'Tarco Aviation', SD:'Sudan Airways'};

// Only these structured values cross from the ticket into the editor.
export function parseTicket(raw) {
    const text = raw.replace(/[\u00ad‐‑–]/g, '-').replace(/\s+/g, ' ').trim();
    const pnr = text.match(/\b(?!TICKET\b)([A-Z\d]{6})\s+Booking reference\b/i)?.[1]
        || text.match(/(?:booking ref(?:erence)?|PNR|record locator)\b\s*[:#-]?\s*([A-Z\d]{5,8})\b/i)?.[1] || '';
    const passengers = [...text.split(/Payment Receipt/i)[0].matchAll(/\b((?:MISS|MRS|MR|MS|MSTR|DR)\.?\s+[A-Z][A-Z.'\/-]*(?:\s+[A-Z][A-Z.'\/-]*){0,9})\s+(\d{3}-?\d{10})\b/gi)]
        .map(m => ({name:m[1], ticket:m[2]}));
    const segments = [];
    const schedule = text.split(/Fare Details|Payment Receipt/i)[0];
    // Early departures can have a dated check-in on the previous evening.
    // Match the whole header so the reporting date never becomes the departure date.
    const rows = [...schedule.matchAll(/\b((?:[A-Z][A-Z0-9]|[0-9][A-Z])\s?\d{1,4})\s+((?:\d{1,2}[- /][A-Za-z]{3}[- /](?:\d{4}|\d{2})\s+)?(?:[01]\d|2[0-3]):[0-5]\d)\s+([A-Za-z ,.‘’'\/-]{1,75}\([A-Z]{3}\))\s+([A-Za-z ,.‘’'\/-]{1,75}\([A-Z]{3}\))/g)];
    for (const [index,m] of rows.entries()) {
        const [,number,report,from,to] = m;
        const flight = number.replace(' ','');
        const rest = schedule.slice(m.index+m[0].length,rows[index+1]?.index);
        const dates = [...rest.matchAll(/\b\d{1,2}[- /](?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[- /](?:\d{4}|\d{2})\b/gi)];
        const times = rest.match(/\b(?:[01]\d|2[0-3]):[0-5]\d\b/g) || [];
        const terminals = rest.match(/\b([A-Z\d])\s+([A-Z\d])\s+(?:Economy|Business|First)/i);
        const cabin = rest.match(/\b(?:Economy|Business|First)(?: class)?\b/i)?.[0];
        const aircraft=rest.match(/\b(?:Boeing\s*(?:737|747|757|767|777|787)(?:[ -](?:MAX\s*)?\d{1,3}[A-Z]{0,2})?|Airbus\s*A?3\d{2}(?:[ -]\d{3})?(?:neo)?|Canadair\s*\(Bombardier\)\s*Regional Jet\s*\d{3,4}|(?:Bombardier\s+)?CRJ[ -]?\d{3,4}|Embraer\s*E?\d{3}|ATR\s*(?:42|72)(?:-\d{3})?)\b/i)?.[0]?.replace(/^(Boeing 7\d7) (\d{3})/i,'$1-$2');
        const dep = dates[0] && times[0] ? dates[0][0]+' '+times[0] : '';
        const arr = dates[1] && times[1] ? dates[1][0]+' '+times[1] : '';
        segments.push({...(aircraft ? {aircraft} : {}),flight,report,from,to,dep,arr,cabin,originTerminal:terminals?.[1],destinationTerminal:terminals?.[2],
            airline:airlines[flight.slice(0,2)] || ''});
    }
    const allowance = text.split(/Fare Details/i)[1]?.split(/Fare Rules|Payment Receipt/i)[0] || '';
    // Excess baggage purchased is separate from both free and hand allowances.
    if (passengers.length===1 && /Excess bag paid/i.test(allowance)) {
        const rows=allowance.split(/\b[A-Z]{3}\s*[➜→]\s*[A-Z]{3}\b/).slice(1);
        // One through allowance may cover a connected journey. Never spread
        // a segment-only allowance to a return flight or separate itinerary.
        const route=allowance.match(/\b([A-Z]{3})\s*[➜→]\s*([A-Z]{3})\b/);
        if(rows.length===1 && segments.length>1 && route[1]!==route[2]
            && segments[0].from.endsWith('('+route[1]+')')
            && segments[segments.length-1].to.endsWith('('+route[2]+')')
            && segments.every((leg,i)=>!i || leg.from.slice(-5)===segments[i-1].to.slice(-5))){
            while(rows.length<segments.length) rows.push(rows[0]);
        }
        if(rows.length===segments.length) rows.forEach((row,i)=>{
            const weights=row.match(/\b(?:\d{1,2}\s*Pc\s*\/\s*)?\d{1,3}\s*Kg\b/gi)||[];
            const hand=/Hand baggage allowance/i.test(allowance);
            if(hand && weights.length===2 && !/pc/i.test(weights[1])) weights.splice(1,0,null);
            if(weights.length!==(hand?3:2)) return;
            segments[i].bags=weights[0];
            if(hand) segments[i].hand=weights[2];
        });
        return {pnr,passengers,segments};
    }
    const pieces = allowance.match(/\b\d{1,2}\s*Pc\s*\/\s*\d{1,3}\s*Kg\b/gi) || [];
    const weights = allowance.replace(/\b\d{1,2}\s*Pc\s*\/\s*\d{1,3}\s*Kg\b/gi,' ')
        .match(/\b\d{1,3}\s*Kg\b/gi) || [];
    if (passengers.length === 1 && segments.length) {
        const hand = /Hand baggage allowance/i.test(allowance);
        if (pieces.length === segments.length) {
            segments.forEach((leg,i) => leg.bags = pieces[i]);
            if (hand && weights.length === segments.length)
                segments.forEach((leg,i) => leg.hand = weights[i]);
        } else if (!hand && !pieces.length && weights.length === segments.length) {
            segments.forEach((leg,i) => leg.bags = weights[i]);
        }
    }
    return {pnr,passengers,segments};
}

// Passengers on the same booking may still have different routes or allowances.
// Some PDF editors append corrected dates and times after the receipt.
// Recover the two schedule cells by position, never by guessing missing dates.
export function parsePdfPage(items) {
    const words=items.filter(item=>item.str?.trim());
    const trip=parseTicket(words.map(item=>item.str).join(' '));
    const entries=words.filter(i=>i.transform);
    const x=i=>i.transform[4], y=i=>i.transform[5];
    // Only accept a unique passport cell aligned with its exact ticket number.
    // A missing cell must never fall back to a contact or another passenger.
    const columns=entries.filter(i=>/^Passport (?:Number|No\.?)$/i.test(i.str.trim()));
    if(columns.length===1){
        const header=columns[0];
        for(const passenger of trip.passengers){
            const tickets=entries.filter(i=>i.str.trim()===passenger.ticket);
            if(tickets.length!==1) continue;
            const ticket=tickets[0];
            const candidates=entries.filter(i=>y(i)<y(header) && Math.abs(y(i)-y(ticket))<3
                && x(i)>=x(header)-3 && x(i)+i.width<=x(header)+header.width+3
                && /^(?=.*\d)[A-Z0-9]{5,12}$/i.test(i.str.trim()));
            if(candidates.length===1) passenger.passport=candidates[0].str.trim();
        }
    }
    const flights=entries.filter(i=>/^(?:3T|J4|SD)\s?\d{1,4}$/i.test(i.str.trim()));
    if(!flights.length || flights.length!==trip.segments.length) return trip;
    const headers=entries.filter(i=>y(i)>y(flights[0]));
    const dep=headers.find(i=>i.str.trim()==='Departure');
    const arr=headers.find(i=>i.str.trim()==='Arrival');
    const terminal=headers.find(i=>/terminal/i.test(i.str) && arr && x(i)>x(arr));
    if(!dep || !arr || !terminal || x(arr)<=x(dep)) return trip;
    const split=(x(dep)+dep.width/2+x(arr)+arr.width/2)/2;
    const edge=x(terminal)-6;
    const scale=(x(arr)-x(dep))/42;
    for (const [index,leg] of trip.segments.entries()) {
        const flight=flights[index];
        if(flight.str.replace(/\s/g,'')!==leg.flight) continue;
        const row=entries.filter(i=>Math.abs(y(i)-y(flight))<=12*scale);
        for(const [field,low,high] of [['dep',x(dep)-6,split],['arr',split,edge]]){
            const cell=row.filter(i=>x(i)>=low && x(i)<high)
                .sort((a,b)=>Math.abs(y(a)-y(b))<2 ? x(a)-x(b) : y(b)-y(a))
                .map(i=>i.str).join(' ').replace(/[-\u00ad‐‑–/\s]+/g,' ').trim();
            const stamp=cell.match(/^(\d{1,2}) (Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec) (\d{2}|\d{4}) ([01]?\d|2[0-3]):([0-5]\d)$/i);
            if(stamp) leg[field]=cell;
            else if((cell.match(/\d{1,2}:\d{2}/g)||[]).length>1) leg[field]='';
        }
        const labels=headers.filter(i=>/terminal/i.test(i.str));
        const divider=labels.length===2 ? (x(labels[0])+labels[0].width+x(labels[1]))/2 : x(terminal)+terminal.width/2;
        const cabin=headers.find(i=>i.str.trim()==='Cabin');
        const values=row.filter(i=>x(i)>=edge && cabin && x(i)<x(cabin)-5 && /^[0-9A-Z]$/.test(i.str.trim()));
        if(values.length===1){
            leg[x(values[0])<divider?'originTerminal':'destinationTerminal']=values[0].str.trim();
        }
    }
    return trip;
}

export function combineTickets(tickets) {
    const first = tickets[0];
    const passengers = new Map();
    for (const t of tickets) {
        if (!first.pnr || t.pnr !== first.pnr || !t.passengers.length || !t.segments.length
            || t.segments.some(s=>!s.dep || !s.arr)
            || JSON.stringify(t.segments) !== JSON.stringify(first.segments))
            throw Error('different itineraries');
        for (const p of t.passengers) {
            const key = p.ticket.replace('-','');
            const previous=passengers.get(key);
            if (previous && (previous.name !== p.name ||
                (previous.passport && p.passport && previous.passport!==p.passport)))
                throw Error('different itineraries');
            passengers.set(key,previous?.passport ? previous : p);
        }
    }
    return {...first,passengers:[...passengers.values()]};
}

// Tarco appends a full-page conditions image. Skip OCR only for that exact artwork.
async function isTarcoConditions(page, pdf) {
    if (!globalThis.crypto?.subtle) return false;
    const ops = await page.getOperatorList();
    const images = ops.argsArray.filter((_,i)=>ops.fnArray[i] === pdf.OPS.paintImageXObject);
    if (images.length !== 1 || images[0][1] !== 1000 || images[0][2] !== 1414) return false;
    const [id] = images[0];
    const objects = id.startsWith('g_') ? page.commonObjs : page.objs;
    const img = await new Promise(resolve=>objects.get(id,resolve));
    if (!img?.data) return false;
    const digest = await crypto.subtle.digest('SHA-256',img.data);
    const hex = Array.from(new Uint8Array(digest),n=>n.toString(16).padStart(2,'0')).join('');
    return hex === '61002d84df2ba745623d34bf54bcca5a5eb4a272663eaa1a3995afaa91dcda37';
}

export async function readPdf(pdf, bytes, scan) {
    const task = pdf.getDocument({data:bytes, isEvalSupported:false, useSystemFonts:true, isOffscreenCanvasSupported:false});
    try {
        const doc = await task.promise;
        if (doc.numPages > 10) throw Error('page limit');
        const pages = [];
        for (let i=1; i<=doc.numPages; i++) {
            const page = await doc.getPage(i);
            const {items} = await page.getTextContent();
            const text = items.map(item => item.str).join(' ');
            if (text.trim().length > 50) pages.push(parsePdfPage(items));
            else {
                if (i===doc.numPages && pages.some(p=>p.segments.some(s=>s.flight.startsWith('3T')))
                    && await isTarcoConditions(page,pdf)) {
                    page.cleanup();
                    continue;
                }
                const base = page.getViewport({scale:1});
                const viewport = page.getViewport({scale:Math.min(3,2600/Math.max(base.width,base.height))});
                const canvas = document.createElement('canvas');
                canvas.width = viewport.width;
                canvas.height = viewport.height;
                await page.render({canvasContext:canvas.getContext('2d'),viewport}).promise;
                pages.push(await scan(canvas));
            }
            page.cleanup();
        }
        const codes = [...new Set(pages.map(p=>p.pnr).filter(Boolean))];
        if (codes.length > 1) throw Error('multiple bookings');
        const tickets = pages.filter(p=>p.passengers.length);
        if (tickets.length > 1) {
            if (pages.some(p=>p.segments.length && !p.passengers.length)) throw Error('different itineraries');
            return combineTickets(tickets);
        }
        const people = pages.flatMap(p=>p.passengers);
        const passengers = [...new Map(people.map(p=>[p.ticket,p])).values()];
        return {pnr:codes[0], passengers, segments:pages.flatMap(p=>p.segments)};
    } finally { await task.destroy(); }
}

// OCR splits the column title into two words. Use their combined bounds
// and the ticket's vertical centre so a blank cell cannot shift later rows.
function readScannedPassports(passengers, words) {
    const cells = words.map(w => ({
        left: +w[6], right: +w[6] + +w[8], middle: +w[7] + w[9]/2,
        height: +w[9], confidence: +w[10], text: w[11].trim()
    }));
    const headers = cells.filter(c => /^Passport$/i.test(c.text));
    if (headers.length !== 1) return;
    const header = headers[0];
    const titles = cells.filter(c => /^(Number|No\.?)$/i.test(c.text)
        && c.left >= header.right && c.left - header.right < header.height
        && Math.abs(c.middle - header.middle) < header.height/2);
    if (titles.length !== 1) return;
    for (const passenger of passengers) {
        const tickets = cells.filter(c => c.text === passenger.ticket);
        if (tickets.length !== 1 || tickets[0].middle <= header.middle) continue;
        const ticket = tickets[0];
        const matches = cells.filter(c => Math.abs(c.middle - ticket.middle) < ticket.height * 0.65
            && c.left >= header.left - header.height/3 && c.right <= titles[0].right + header.height/3);
        if (matches.length === 1 && matches[0].confidence >= 70
            && /^(?=.*\d)[A-Z0-9]{5,12}$/.test(matches[0].text)) {
            passenger.passport = matches[0].text;
        }
    }
}

export async function scanTicket(worker, canvas, crop) {
    await worker.setParameters({tessedit_pageseg_mode:'6'});
    const {data} = await worker.recognize(canvas, {}, {text:true,tsv:true});
    const trip = parseTicket(data.text);
    // Badr screenshots stack dates over times in two narrow cells.
    const words = data.tsv.split('\n').map(line=>line.split('\t')).filter(w=>w[0]==='5');
    readScannedPassports(trip.passengers, words);
    for (const leg of trip.segments) {
        if (!leg.flight.startsWith('J4') || (leg.dep && leg.arr)) continue;
        const f = words.find(w=>w[11]===leg.flight);
        if (!f) continue;
        const end = words.find(w=>w[11]===leg.to.slice(-5) && Math.abs(+w[7]-f[7]) < +f[9]);
        if (!end) continue;
        const x = +end[6]+ +end[8], unit = (x-f[6])/707;
        for (const [i,key] of ['dep','arr'].entries()) {
            if (leg[key]) continue;
            const part = crop(canvas, x+(3+156*i)*unit, f[7]-25*unit, 155*unit,70*unit);
            const result = await worker.recognize(part);
            const stamp = result.data.text.trim().replace(/^(\d{1,2})([a-z]{3})/i,'$1-$2').replace(/\s+/g,' ');
            if (/^\d{1,2}-[A-Za-z]{3}-\d{2,4} [0-2]\d:[0-5]\d$/.test(stamp)) leg[key]=stamp;
        }
    }
    if (trip.passengers.length === 1 && trip.segments.length === 1
        && trip.segments[0].flight.startsWith('J4') && !trip.segments[0].bags) {
        await worker.setParameters({tessedit_pageseg_mode:'11'});
        const sparse = await worker.recognize(canvas);
        const bags = sparse.data.text.match(/\b\d{1,2}\s*P[cCe]\s*\/\s*\d{1,3}\s*Kg\b/gi) || [];
        if (bags.length === 1) trip.segments[0].bags = bags[0].replace(/Pe/i,'Pc');
    }
    return trip;
}
