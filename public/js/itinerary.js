import {readPdf, scanTicket, combineTickets} from './trip-reader.js?v=2';

const el = id => document.getElementById(id);
const ar = document.documentElement.lang === 'ar';
const tr = (en, arabic) => ar ? arabic : en;
const reader = new URL('./ticket-reader-v1/',import.meta.url).href;
const editor = el('trip-edit'), paper = el('trip-paper'), file = el('ticket');
const fields = {
    name:tr('Passenger name','اسم المسافر'),ticket:tr('Ticket number','رقم التذكرة'),
    airline:tr('Airline','شركة الطيران'),flight:tr('Flight','رقم الرحلة'),
    from:tr('From','من'),to:tr('To','إلى'),dep:tr('Departure date and time','تاريخ ووقت الإقلاع'),
    arr:tr('Arrival date and time','تاريخ ووقت الوصول'),report:tr('Reporting time','وقت الحضور'),
    originTerminal:tr('Departure terminal','صالة المغادرة'),destinationTerminal:tr('Arrival terminal','صالة الوصول'),
    cabin:tr('Cabin','درجة السفر'),bags:tr('Checked baggage','الأمتعة المسجلة'),hand:tr('Hand baggage','أمتعة المقصورة')
};
const required = ['name','airline','flight','from','to','dep','arr'];
const originalTitle = document.title;
const historyPanel=el('trip-history');
const saveHint=el('save-status').textContent;
let sourceId=null;
function add(parent,tag,text,style) {
    const node = document.createElement(tag);
    if (text) node.textContent = text;
    if (style) node.className = style;
    parent.append(node);
    return node;
}
function row(id, values = {}) {
    const group = el(id);
    const person = id === 'people';
    const line = add(group,'fieldset');
    const keys = Object.keys(fields);
    add(line,'legend',person ? tr('Passenger','المسافر') : tr('Flight details','بيانات الرحلة'));
    const body = add(line,'div','','trip-fields');
    for (const key of person ? keys.slice(0,2) : keys.slice(2)) {
        const needed = required.includes(key);
        const label = add(body,'label',fields[key]+(needed?' *':''));
        const input = add(label,'input');
        input.name = key;
        input.dir = 'auto';
        input.required = needed;
        input.maxLength = 90;
        input.pattern = key==='ticket' ? '[0-9]{3}-?[0-9]{10}' : '.*\\S.*';
        input.value = values[key] || '';
        if (key==='dep'||key==='arr') input.placeholder='17 Dec 2026 20:30';
    }
    const remove = add(line,'button',tr('Remove','حذف'),'btn');
    remove.type='button';
    remove.onclick=()=>{
        if (group.children.length === 1) return;
        line.remove();
        group.firstElementChild.querySelector('button').hidden=group.children.length===1;
        el('reviewed').checked=false;
    };
    group.firstElementChild.querySelector('button').hidden=group.children.length===1;
    el('reviewed').checked=false;
}
function fill({pnr='',passengers=[],segments=[]}={},id=null) {
    sourceId=id;
    historyPanel.open=false;
    editor.elements.reference.value=pnr;
    el('people').replaceChildren();
    el('legs').replaceChildren();
    for (const person of passengers.length ? passengers : [{}]) row('people',person);
    for (const leg of segments.length ? segments : [{}]) row('legs',leg);
    editor.hidden=false;
    el('manual').hidden=true;
}
function canvasFrom(image,x,y,w,h,scale) {
    const canvas=document.createElement('canvas');
    canvas.width=Math.round(w*scale);
    canvas.height=Math.round(h*scale);
    const ctx=canvas.getContext('2d');
    ctx.fillStyle='white';
    ctx.fillRect(0,0,canvas.width,canvas.height);
    ctx.drawImage(image,x,y,w,h,0,0,canvas.width,canvas.height);
    return canvas;
}
async function read(source) {
    let worker;
    async function scan(canvas) {
        if (!worker) {
            const {default:ocr}=await import(reader+'ocr.js');
            worker=await ocr.createWorker('eng',1,{
                workerPath:reader+'worker.min.js',workerBlobURL:false,
                corePath:reader+'tesseract-core-lstm.js',langPath:reader.slice(0,-1),
                gzip:false,cacheMethod:'none'
            });
        }
        return scanTicket(worker,canvas,(...args)=>canvasFrom(...args,2));
    }
    try {
        if (source.type==='application/pdf' || /\.pdf$/i.test(source.name)) {
            const pdf=await import(reader+'pdf.js');
            pdf.GlobalWorkerOptions.workerSrc=reader+'pdf.worker.js';
            return await readPdf(pdf,new Uint8Array(await source.arrayBuffer()),scan);
        }
        if (!['image/jpeg','image/png','image/webp'].includes(source.type)) throw Error('format');
        const image=await createImageBitmap(source);
        try {
            const {width,height}=image;
            return await scan(canvasFrom(image,0,0,width,height,Math.min(3,2600/Math.max(width,height))));
        } finally {image.close();}
    } finally {if (worker) await worker.terminate();}
}
file.onchange=async()=>{
    const files=Array.from(file.files);
    if (!files.length) return;
    file.value='';
    const status=el('trip-status');
    if (files.length>10 || files.some(f=>f.size>10485760)) {
        status.textContent=tr('Select up to 10 files, each up to 10 MB.','اختر حتى ١٠ ملفات بحد أقصى ١٠ ميغابايت لكل ملف.');
        return;
    }
    if (!editor.hidden && !confirm(tr('Replace this draft?','استبدال المسودة الحالية؟'))) return;
    historyPanel.hidden=file.disabled=el('manual').disabled=true;
    editor.hidden=true;
    status.textContent=tr('Reading ticket on this device…','جارٍ قراءة التذكرة على جهازك…');
    try {
        const tickets=[];
        for (const source of files) tickets.push(await read(source));
        const draft=tickets.length===1 ? tickets[0] : combineTickets(tickets);
        fill(draft);
        status.textContent=tr('Passengers: ','المسافرون: ')+draft.passengers.length+
            tr(' · Flights: ',' · الرحلات: ')+draft.segments.length+
            tr('. Check every field and add missing flights.','، راجع جميع الحقول وأضف الرحلات الناقصة.');
    } catch (error) {
        status.textContent=['multiple bookings','different itineraries'].includes(error.message)
            ? tr('Booking, flight or baggage details do not match. Open each ticket separately.','بيانات الحجز أو الرحلة أو الأمتعة غير متطابقة. افتح كل تذكرة على حدة.')
            : tr('Could not read this file. Try an unlocked PDF of up to 10 pages, a clearer image or manual entry.','تعذّرت قراءة الملف. جرّب ملف PDF غير محمي حتى ١٠ صفحات أو صورة أوضح أو أدخل البيانات يدوياً.');
        editor.hidden=!el('legs').children.length;
    } finally {historyPanel.hidden=file.disabled=el('manual').disabled=false;}
};
el('manual').onclick=()=>fill();
el('add-person').onclick=()=>row('people');
el('add-leg').onclick=()=>row('legs');
editor.oninput=e=>{if(e.target!==el('reviewed')) el('reviewed').checked=false;};
function entries(id) {
    return [...el(id).children].map(line=>Object.fromEntries(
        [...line.querySelectorAll('input')].map(node=>[node.name,node.value.trim()])));
}
function preview(show) {
    file.closest('section').hidden=show;
    editor.hidden=historyPanel.hidden=show;
    el('save-status').textContent=saveHint;
    paper.hidden=el('trip-actions').hidden=!show;
    document.title=show ? 'Midnight Travel - '+el('trip-code').textContent : originalTitle;
    el('trip-tool').scrollIntoView();
}
el('reset-trip').onclick=()=>{
    if (!confirm(tr('Clear this itinerary?','مسح برنامج السفر؟'))) return;
    sourceId=null;
    editor.reset();
    el('people').replaceChildren();
    el('legs').replaceChildren();
    el('trip-output').replaceChildren();
    el('trip-code').textContent=el('trip-status').textContent='';
    editor.hidden=true;
    el('manual').hidden=false;
};
editor.onsubmit=e=>{
    e.preventDefault();
    const output=el('trip-output');
    output.replaceChildren();
    el('trip-code').textContent=editor.elements.reference.value.toUpperCase();
    const people=entries('people');
    const heading=add(output,'div','','traveller trip-labels');
    add(heading,'small',tr('Passenger','المسافر'));
    if (people.some(p=>p.ticket)) add(heading,'small',fields.ticket);
    for (const p of people) {
        const line=add(output,'div','','traveller');
        add(line,'strong',p.name).dir='auto';
        if (p.ticket) add(line,'bdi',p.ticket);
    }
    const legs=entries('legs');
    paper.classList.toggle('trip-compact',legs.length>=3);
    for (const leg of legs) {
        const card=add(output,'section');
        const heading=add(card,'h3');
        add(heading,'bdi',leg.airline);
        add(heading,'bdi',leg.flight,'trip-flight');
        const route=add(card,'div','','trip-route');
        for (const [city,time,terminal] of [['from','dep','originTerminal'],['to','arr','destinationTerminal']]) {
            if (city==='to') {
                const connector=add(route,'div','','trip-connector');
                connector.append(el('trip-plane').content.cloneNode(true));
            }
            const col=add(route,'div','','trip-stop');
            const airport=leg[city].match(/^(.+?)\s*\(([A-Z]{3})\)$/i);
            const stamp=leg[time].match(/^(.+?)\s+([0-2]?\d:[0-5]\d)$/);
            add(col,'small',city==='from' ? tr('Departure','المغادرة') : tr('Arrival','الوصول'));
            const main=add(col,'div','','trip-time');
            if (airport) add(main,'bdi',airport[2].toUpperCase());
            add(main,'strong',stamp ? stamp[2] : leg[time]).dir='auto';
            add(col,'bdi',airport ? airport[1] : leg[city],'trip-city');
            const meta=add(col,'div','','trip-meta');
            if (stamp) add(meta,'bdi',stamp[1]);
            if (leg[terminal]) {
                if (stamp) add(meta,'span',' · ');
                add(meta,'span',tr('Terminal','صالة')+' ');
                add(meta,'bdi',leg[terminal]);
            }
        }
        const details=add(card,'div','','trip-details');
        for (const key of ['report','cabin','bags','hand']) {
            if (!leg[key]) continue;
            const detail=add(details,'div','','trip-'+key);
            add(detail,'small',fields[key]);
            const value=['bags','hand'].includes(key)
                ? leg[key].replace(/(\d)\s*pc\s*\/\s*/i,'$1 pc / ').replace(/(\d)\s*kg\b/i,'$1 kg')
                : leg[key];
            add(detail,'bdi',value);
        }
    }
    preview(true);
};
el('back-trip').onclick=()=>preview(false);

async function request(url, data) {
    const response=await fetch(url,{
        method:data ? 'POST' : 'GET', mode:'same-origin', cache:'no-store',
        headers:{'Accept':'application/json','Content-Type':'application/json',
            'X-CSRF-TOKEN':el('trip-search').elements._token.value},
        body:data ? JSON.stringify(data) : undefined,
        signal:AbortSignal.timeout?.(15000)
    });
    if (!response.ok || response.redirected) throw Error('request failed');
    if (response.status!==204) return response.json();
}

const historyStatus=el('history-status');
const results=el('history-results');
let page=0, search='', generation=0;
async function listHistory(more=false) {
    const current=++generation;
    if (!more) {
        page=0;
        search=el('history-query').value.trim();
        results.replaceChildren();
    }
    el('history-more').hidden=true;
    historyStatus.textContent=tr('Loading…','جارٍ التحميل…');
    try {
        const data=await request(historyPanel.dataset.list,{page:page+1,search});
        if (current!==generation) return;
        page++;
        historyStatus.textContent=data.items.length ? '' : tr('No saved itineraries found.','لا توجد برامج سفر محفوظة.');
        for (const item of data.items) {
            const line=add(results,'div','','history-line');
            const info=add(line,'div');
            add(info,'strong',item.pnr+' · '+item.names).dir='auto';
            add(info,'small',item.updated_at+' · '+item.username).dir='ltr';
            const button=add(line,'button',tr('Open','فتح'),'btn');
            button.type='button';
            button.onclick=async()=>{
                if (!editor.hidden && !confirm(tr('Replace this draft?','استبدال المسودة الحالية؟'))) return;
                button.disabled=true;
                try {
                    const draft=await request(historyPanel.dataset.open.replace('RECORD',item.id));
                    if (current!==generation || !historyPanel.open || historyPanel.hidden) return;
                    fill(draft,item.id);
                    el('trip-status').textContent=tr('Saved itinerary. Check the current flight times before reprinting.','برنامج سفر محفوظ. راجع مواعيد الرحلات قبل إعادة الطباعة.');
                    editor.scrollIntoView();
                } catch { historyStatus.textContent=tr('Could not open itinerary.','تعذّر فتح برنامج السفر.'); }
                finally { button.disabled=false; }
            };
        }
        el('history-more').hidden=!data.more;
    } catch {
        if (current===generation) historyStatus.textContent=tr('Could not load history. Check your session and try again.','تعذّر تحميل السجل. تحقق من تسجيل الدخول وحاول مجدداً.');
    }
}
historyPanel.ontoggle=()=>{
    if (historyPanel.open) listHistory();
    else { generation++; results.replaceChildren(); }
};
el('trip-search').onsubmit=event=>{event.preventDefault();listHistory();};
el('history-more').onclick=()=>listHistory(true);

el('print-trip').onclick=()=>outputTrip(false);
el('download-trip').onclick=()=>outputTrip(true);

async function outputTrip(download) {
    const status=el('save-status');
    el('back-trip').disabled=el('download-trip').disabled=el('print-trip').disabled=true;
    status.textContent=tr('Saving…','جارٍ الحفظ…');
    let saved=false;
    try {
        await request(historyPanel.dataset.save,{
            source_id:sourceId, pnr:el('trip-code').textContent,
            passengers:entries('people'), segments:entries('legs')
        });
        saved=true;
        status.textContent=tr('Saved to itinerary history.','تم الحفظ في سجل برامج السفر.');
    } catch {
        status.textContent=tr('History save failed. Your preview is still here.','تعذّر الحفظ في السجل. المعاينة ما زالت متاحة.');
    }
    try {
        if (!saved && !confirm(tr('Could not confirm saving to history. Continue anyway?','تعذّر تأكيد الحفظ في السجل. هل تريد المتابعة؟'))) return;
        if (!download) return window.print();
        const blob=await window.itineraryPdf(paper);
        const link=document.createElement('a');
        link.download=document.title+'.pdf';
        link.href=URL.createObjectURL(blob);
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(()=>URL.revokeObjectURL(link.href),60000);
    } catch {
        status.textContent=tr('Could not export. Please try again or use browser print.','تعذّر التصدير. حاول مجدداً أو استخدم الطباعة من المتصفح.');
    } finally {
        el('back-trip').disabled=el('download-trip').disabled=el('print-trip').disabled=false;
    }
}
