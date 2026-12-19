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
    const rows = schedule.split(/(?=\b(?:[A-Z][A-Z0-9]|[0-9][A-Z])\s?\d{1,4}\s+\d{2}:\d{2}\b)/);
    for (const row of rows) {
        const m = row.match(/^((?:[A-Z][A-Z0-9]|[0-9][A-Z])\s?\d{1,4})\s+(\d{2}:\d{2})\s+([A-Za-z ,.'-]{1,75}\([A-Z]{3}\))\s+([A-Za-z ,.'-]{1,75}\([A-Z]{3}\))/);
        if (!m) continue;
        const [,number,report,from,to] = m;
        const flight = number.replace(' ','');
        const rest = row.slice(m[0].length);
        const dates = [...rest.matchAll(/\b\d{1,2}[- /](?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[- /](?:\d{4}|\d{2})\b/gi)];
        const times = rest.match(/\b(?:[01]\d|2[0-3]):[0-5]\d\b/g) || [];
        const terminals = rest.match(/\b([A-Z\d])\s+([A-Z\d])\s+(?:Economy|Business|First)/i);
        const cabin = rest.match(/\b(?:Economy|Business|First)(?: class)?\b/i)?.[0];
        const dep = dates[0] && times[0] ? dates[0][0]+' '+times[0] : '';
        const arr = dates[1] && times[1] ? dates[1][0]+' '+times[1] : '';
        segments.push({flight,report,from,to,dep,arr,cabin,originTerminal:terminals?.[1],destinationTerminal:terminals?.[2],
            airline:airlines[flight.slice(0,2)] || ''});
    }
    const allowance = text.split(/Fare Details/i)[1]?.split(/Fare Rules|Payment Receipt/i)[0] || '';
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
            if (passengers.has(key) && passengers.get(key).name !== p.name)
                throw Error('different itineraries');
            passengers.set(key,p);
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
            if (text.trim().length > 50) pages.push(parseTicket(text));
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

export async function scanTicket(worker, canvas, crop) {
    await worker.setParameters({tessedit_pageseg_mode:'6'});
    const {data} = await worker.recognize(canvas, {}, {text:true,tsv:true});
    const trip = parseTicket(data.text);
    // Badr screenshots stack dates over times in two narrow cells.
    const words = data.tsv.split('\n').map(line=>line.split('\t')).filter(w=>w[0]==='5');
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
