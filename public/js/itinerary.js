import {readPdf, scanTicket, combineTickets} from './trip-reader.js?v=6';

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
fields.passport=tr('Passport number','رقم الجواز');
fields.aircraft=tr('Aircraft type','نوع الطائرة');
fields.legTicket=tr('Flight ticket number (solo travel only)','رقم تذكرة الرحلة (لمسافر واحد فقط)');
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
const months='Jan Feb Mar Apr May Jun Jul Aug Sep Oct Nov Dec'.split(' ');
const pad=n=>String(n).padStart(2,'0');
const carriers={'3T':'Tarco Aviation',J4:'Badr Airlines',SD:'Sudan Airways',MS:'EgyptAir',ET:'Ethiopian Airlines',
    QR:'Qatar Airways',EK:'Emirates',FZ:'flydubai',G9:'Air Arabia',SV:'Saudia',TK:'Turkish Airlines'};
const airports={PZU:'Port Sudan',KRT:'Khartoum',KSL:'Kassala',EBD:'El Obeid',CAI:'Cairo Intl',SPX:'Sphinx',
    ADD:'Addis Ababa',NBO:'Nairobi',JUB:'Juba',EBB:'Entebbe/Kampala',ASM:'Asmara',DOH:'Doha',JED:'Jeddah',
    RUH:'Riyadh',MED:'Madinah',DMM:'Dammam',DXB:'Dubai Intl',SHJ:'Sharjah',AUH:'Abu Dhabi',MCT:'Muscat',IST:'Istanbul'};
const suggestions={
    aircraft:['Boeing 737-800','Boeing 737-500','Boeing 737-400','Airbus A320','Airbus A321','CRJ-200','ATR 72'],
    airport:Object.entries(airports).map(([code,city])=>city+' ('+code+')'),
    airline:Object.values(carriers),cabin:['Economy class','Premium economy','Business class','First class'],
    bags:['1Pc/20Kg','1Pc/23Kg','2Pc/23Kg','2Pc/32Kg','20 Kg','23 Kg','30 Kg','46 Kg','0Pc/0 Kg'],
    hand:['5 Kg','7 Kg','8 Kg','10 Kg']
};
for(const [key,choices] of Object.entries(suggestions)){
    const list=add(editor,'datalist');
    list.id='options-'+key;
    for(const value of choices) add(list,'option').value=value;
}
function splitStamp(value) {
    const match=value.match(/^(?:(\d{1,2})[- /]([a-z]{3})[- /](\d{2}|\d{4})\s+)?([01]?\d|2[0-3]):([0-5]\d)$/i);
    if(!match) return;
    const time=pad(match[4])+':'+match[5];
    if(!match[1]) return {date:'',time};
    const month=months.findIndex(m=>m.toLowerCase()===match[2].toLowerCase())+1;
    const year=match[3].length===2?'20'+match[3]:match[3];
    if(!month || new Date(Date.UTC(+year,month-1,+match[1])).getUTCDate()!==+match[1]) return;
    return {date:year+'-'+pad(month)+'-'+pad(match[1]),time};
}
function stamp(date,time) {
    if(!date || !time) return time;
    const [year,month,day]=date.split('-');
    return day+' '+months[+month-1]+' '+year+' '+time;
}
function scheduleField(body,key,value,initialDate) {
    const optional=key==='report';
    const original=splitStamp(value);
    // Keep unrecognised historical text available for correction.
    if(value && (!original || (!optional && !original.date))) return;
    const pair=add(body,'div','','trip-pair');
    const title=key==='dep'?tr('Departure','المغادرة'):key==='arr'?tr('Arrival','الوصول'):tr('Report at airport','الحضور للمطار');
    const date=add(add(pair,'label',title+tr(' date',' • التاريخ')+(optional?'':' *')),'input');
    date.type='date';
    date.required=!optional;
    date.min='2000-01-01';
    date.max='2099-12-31';
    date.value=original?.date||initialDate||'';
    const time=add(add(pair,'label',title+tr(' time',' • الوقت')+(optional?'':' *')),'input');
    time.type='time';
    time.name=key;
    time.required=!optional || !!date.value;
    time.value=original?.time||'';
    if(optional) date.oninput=()=>time.required=!!date.value;
    // Preserve untouched stamps byte-for-byte for the history fingerprint.
    time.readStamp=()=>original && original.date===date.value && original.time===time.value
        ? value : stamp(date.value,time.value);
    return {date,time};
}
function row(id, values = {}, initialDate='', connecting=false) {
    const group = el(id);
    const person = id === 'people';
    const line = add(group,'fieldset');
    add(line,'legend',person ? tr('Passenger','المسافر') : tr('Flight details','بيانات الرحلة'));
    const body = add(line,'div','','trip-fields');
    const inputs={},schedule={};
    const keys=person?['name','ticket','passport']:['flight','airline','from','to','dep','arr','report','originTerminal',
        'destinationTerminal','cabin','bags','hand','legTicket','aircraft'];
    for (const key of keys) {
        const value=values[key]||'';
        if(['dep','arr','report'].includes(key)){
            let target=body;
            if(key==='report' && connecting && !value){
                target=add(body,'details','','trip-optional-report');
                add(target,'summary',tr('Add reporting time (optional)','إضافة وقت الحضور (اختياري)'));
                line.optionalReport=target;
            }
            schedule[key]=scheduleField(target,key,value,key==='report'?'':initialDate);
            if(schedule[key]) continue;
        }
        const needed = required.includes(key);
        const label = add(body,'label',fields[key]+(needed?' *':''),'field-'+key);
        const input = inputs[key]=add(label,'input');
        input.name = key;
        input.dir = 'auto';
        input.required = needed;
        input.maxLength = 90;
        const ticket=['ticket','legTicket'].includes(key);
        input.pattern = ticket ? '[0-9]{3}-?[0-9]{10}' : '.*\\S.*';
        if(key==='passport'){
            input.dir='ltr';
            input.autocomplete='off';
            input.maxLength=20;
            input.pattern='[A-Za-z0-9]+';
            input.oninput=()=>{input.value=input.value.replace(/\s/g,'').toUpperCase();};
        }
        if(ticket){
            input.inputMode='numeric';
            input.placeholder='000-1234567890';
            input.oninput=()=>{input.value=input.value.replace(/\s/g,'');};
        }
        const list=['from','to'].includes(key)?'airport':key;
        if(suggestions[list]) input.setAttribute?.('list','options-'+list);
        input.value=value;
        if(list==='airport'){
            input.placeholder=tr('City or airport code','المدينة أو رمز المطار');
            input.onchange=()=>{
                const code=input.value.trim().toUpperCase();
                if(Object.hasOwn(airports,code)) input.value=airports[code]+' ('+code+')';
            };
        }
    }
    if(!person){
        inputs.flight.placeholder='3T117';
        let automatic='';
        inputs.flight.oninput=()=>{
            const code=inputs.flight.value.trim().toUpperCase().replace(/\s/g,'');
            if(!inputs.airline.value || inputs.airline.value===automatic){
                automatic=carriers[code.slice(0,2)]||'';
                inputs.airline.value=automatic;
            }
        };
        inputs.flight.onchange=()=>inputs.flight.value=inputs.flight.value.trim().toUpperCase();
        if(schedule.dep && schedule.arr){
            let linked=!values.arr;
            schedule.arr.date.oninput=()=>linked=false;
            schedule.dep.date.oninput=()=>{
                if(linked || !schedule.arr.date.value) schedule.arr.date.value=schedule.dep.date.value;
            };
        }
    }
    const remove = add(line,'button',tr('Remove','حذف'),'btn');
    remove.type='button';
    remove.onclick=()=>{
        if (group.children.length === 1) return;
        line.remove();
        // A former connection may now be the first departure.
        if(group.firstElementChild.optionalReport) group.firstElementChild.optionalReport.open=true;
        group.firstElementChild.querySelector('button').hidden=group.children.length===1;
        el('reviewed').checked=false;
    };
    group.firstElementChild.querySelector('button').hidden=group.children.length===1;
    el('reviewed').checked=false;
    return line;
}
function fill({pnr='',passengers=[],segments=[]}={},id=null) {
    sourceId=id;
    historyPanel.open=false;
    editor.elements.reference.value=pnr;
    el('people').replaceChildren();
    el('legs').replaceChildren();
    for (const person of passengers.length ? passengers : [{}]) row('people',person);
    if(!segments.length) row('legs');
    segments.forEach((leg,i)=>{
        const transfer=!!connection(segments[i-1],leg);
        // A ticket may give a second check-in before the passenger even lands.
        // Start with no transfer report. Staff can explicitly enter one if needed.
        const line=row('legs',transfer ? {...leg,report:''} : leg,'',transfer);
        if(transfer && id!==null && leg.report) line.savedReport=leg.report;
    });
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
el('manual').onclick=()=>{
    fill();
    editor.scrollIntoView({block:'start'});
    editor.elements.reference.focus?.();
};
el('add-person').onclick=()=>row('people');
el('add-leg').onclick=()=>row('legs').querySelector('input').focus?.();
el('connect-leg').onclick=()=>{
    const legs=entries('legs'),last=legs[legs.length-1];
    row('legs',{from:last.to},splitStamp(last.arr)?.date,true).querySelector('input').focus?.();
};
el('return-leg').onclick=()=>{
    const legs=entries('legs'),last=legs[legs.length-1];
    row('legs',{from:last.to,to:legs[0].from}).querySelector('input').focus?.();
};
editor.oninput=e=>{
    if(e.target===el('reviewed')) return;
    el('reviewed').checked=false;
    for(const line of el('legs').children) delete line.savedReport;
};
// Local schedule times are airport wall times. Omit estimates on ambiguous dates.
const zones = {
    PZU:'Africa/Khartoum', KRT:'Africa/Khartoum', KSL:'Africa/Khartoum', EBD:'Africa/Khartoum',
    CAI:'Africa/Cairo', SPX:'Africa/Cairo', ADD:'Africa/Addis_Ababa', NBO:'Africa/Nairobi',
    JUB:'Africa/Juba', EBB:'Africa/Kampala', ASM:'Africa/Asmara', DOH:'Asia/Qatar',
    JED:'Asia/Riyadh', RUH:'Asia/Riyadh', MED:'Asia/Riyadh', DMM:'Asia/Riyadh',
    DXB:'Asia/Dubai', SHJ:'Asia/Dubai', AUH:'Asia/Dubai', MCT:'Asia/Muscat', IST:'Europe/Istanbul'
};
function airportCode(city) {
    return city?.trim().match(/^(?:.*\(([a-z]{3})\)|([a-z]{3}))$/i)?.slice(1).join('').toUpperCase();
}
function instant(city,stamp) {
    const zone=zones[airportCode(city)];
    const m=stamp?.match(/^(\d{1,2})[- /]([a-z]{3})[- /](\d{2}|\d{4})\s+([01]?\d|2[0-3]):([0-5]\d)$/i);
    if (!zone || !m) return;
    const month='jan feb mar apr may jun jul aug sep oct nov dec'.split(' ').indexOf(m[2].toLowerCase());
    if(month<0) return;
    const year=Number(m[3])+(m[3].length===2?2000:0);
    const target=Date.UTC(year,month,+m[1],+m[4],+m[5]);
    if(new Date(target).getUTCDate()!==+m[1]) return;
    try {
        const format=new Intl.DateTimeFormat('en-GB',{timeZone:zone,year:'numeric',month:'numeric',
            day:'numeric',hour:'numeric',minute:'numeric',hourCycle:'h23'});
        const local=ms=>{
            const f=Object.fromEntries(format.formatToParts(ms).map(p=>[p.type,+p.value]));
            return Date.UTC(f.year,f.month-1,f.day,f.hour%24,f.minute);
        };
        // Check both sides of a possible daylight-saving transition.
        const candidates=new Set();
        for(const ms of [target-86400000,target+86400000]){
            const utc=target-(local(ms)-ms);
            if(local(utc)===target) candidates.add(utc);
        }
        if(candidates.size===1) return [...candidates][0];
    } catch { /* Unsupported time zone on this device. */ }
}
function elapsed(start,end,limit=24) {
    const n=(end-start)/60000;
    if(!(n>0 && n<limit*60)) return '';
    const h=Math.floor(n/60), m=n%60;
    return [h?h+tr(' h',' س'):'',m?m+tr(' min',' د'):''].filter(Boolean).join(' ');
}
function connection(previous,leg) {
    const code=airportCode(leg.from);
    if(!previous || !code || code!==airportCode(previous.to) || airportCode(previous.from)===airportCode(leg.to)) return '';
    const wait=elapsed(instant(previous.to,previous.arr),instant(leg.from,leg.dep));
    return wait ? tr('Layover in ','توقف في ')+code+' · '+wait : '';
}

function entries(id, preserveHistory=false) {
    // Save in the original field order even when the editor displays flight first.
    return [...el(id).children].map(line=>{
        const data={};
        for(const node of line.querySelectorAll('input')){
            if(!node.name || (['legTicket','passport','aircraft'].includes(node.name) && !node.value.trim())) continue;
            data[node.name]=node.readStamp ? node.readStamp() : node.value.trim();
        }
        // Preserve the original fingerprint on an unchanged history reprint.
        if(preserveHistory && line.savedReport && !data.report) data.report=line.savedReport;
        return Object.fromEntries(Object.keys(fields).filter(key=>key in data).map(key=>[key,data[key]]));
    });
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
    const legs=entries('legs');
    const invalid=legs.findIndex(leg=>{
        const start=instant(leg.from,leg.dep),end=instant(leg.to,leg.arr);
        return start!==undefined && end!==undefined && start>=end;
    });
    if(invalid!==-1 && !confirm(tr('Arrival is not after departure. Check flight ','وقت الوصول لا يلي وقت المغادرة. راجع الرحلة ')+legs[invalid].flight+tr('. Continue anyway?','، هل تريد المتابعة؟'))) return;
    if(people.length!==1 && legs.some(leg=>leg.legTicket)){
        alert(tr('For groups, enter ticket numbers beside each passenger and clear flight ticket numbers.',
            'للمجموعات، أدخل أرقام التذاكر بجانب كل مسافر وامسح أرقام التذاكر من الرحلات.'));
        return;
    }
    const passports=people.some(p=>p.passport);
    const tickets=people.length>1 && people.some(p=>p.ticket);
    const classes='traveller'+(passports?' with-passport':'')+(tickets?' with-ticket':'');
    const heading=add(output,'div','',classes+' trip-labels');
    add(heading,'small',tr('Passenger','المسافر'));
    if(passports) add(heading,'small',fields.passport,'passport-heading');
    if(tickets) add(heading,'small',fields.ticket,'ticket-heading');
    for (const p of people) {
        const line=add(output,'div','',classes);
        add(line,'strong',p.name).dir='auto';
        if(passports) add(line,'bdi',p.passport||'—','traveller-passport').dir='ltr';
        if(tickets) add(line,'bdi',p.ticket||'—','traveller-ticket').dir='ltr';
    }
    paper.classList.toggle('trip-compact',legs.length>=3);
    const art=new URL('../itinerary-art/',reader);
    for (const [i,leg] of legs.entries()) {
        const wait=connection(legs[i-1],leg);
        if(wait) add(output,'div',wait,'trip-wait');
        const card=add(output,'section');
        const heading=add(card,'h3');
        const carrier=leg.flight.trim().slice(0,2).toUpperCase();
        if ((carrier==='J4' && /badr|بدر/i.test(leg.airline)) || (carrier==='3T' && /tarco|تاركو/i.test(leg.airline))) {
            const logo=add(heading,'img','','trip-airline');
            logo.alt=leg.airline;
            logo.src=art+carrier+'.png';
        } else add(heading,'bdi',leg.airline,'trip-name');
        add(heading,'bdi',leg.flight,'trip-flight');
        if(leg.aircraft) add(heading,'bdi',leg.aircraft,'trip-aircraft');
        if(people.length===1 && (leg.legTicket || people[0].ticket)) {
            const ticket=add(heading,'div','','trip-ticket');
            add(ticket,'span',tr('Ticket','التذكرة')+' ');
            add(ticket,'bdi',leg.legTicket || people[0].ticket).dir='ltr';
        }
        const route=add(card,'div','','trip-route');
        for (const [city,time,terminal] of [['from','dep','originTerminal'],['to','arr','destinationTerminal']]) {
            if (city==='to') {
                const connector=add(route,'div','','trip-connector');
                const map=add(connector,'img','','trip-map');
                map.alt='';
                map.src=art+'map.svg';
                connector.append(el('trip-plane').content.cloneNode(true));
                const duration=elapsed(instant(leg.from,leg.dep),instant(leg.to,leg.arr));
                if(duration) add(connector,'bdi',duration,'trip-duration');
            }
            const col=add(route,'div','','trip-stop');
            const airport=leg[city].match(/^(.+?)\s*\(([A-Z]{3})\)$/i);
            const stamp=leg[time].match(/^(.+?)\s+([0-2]?\d:[0-5]\d)$/);
            add(col,'small',city==='from' ? tr('Departure','المغادرة') : tr('Arrival','الوصول'));
            const main=add(col,'div','','trip-time');
            const code=airportCode(leg[city]);
            if (code) add(main,'bdi',code);
            add(main,'strong',stamp ? stamp[2] : leg[time]).dir='auto';
            add(col,'bdi',airport ? airport[1] : code ? '' : leg[city],'trip-city');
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
const selected=new Map();
const action=el('history-action');
const removedTab=el('history-removed');
let removed=false,updating=false;
function selectionChanged(){
    action.disabled=updating || !selected.size;
    action.textContent=(removed?tr('Restore selected','استعادة المحدد'):tr('Remove selected','إزالة المحدد'))+' ('+selected.size+')';
    removedTab.textContent=removed?tr('Back to history','العودة للسجل'):tr('Removed items','العناصر المُزالة');
    removedTab.disabled=updating;
    el('history-clear').hidden=!selected.size;
}
function clearSelection(){
    for(const check of selected.values()) check.checked=false;
    selected.clear();
    selectionChanged();
}
el('history-clear').onclick=clearSelection;
removedTab.onclick=()=>{
    removed=!removed;
    return listHistory();
};
action.onclick=async()=>{
    if(updating || !selected.size) return;
    const message=removed
        ? tr('Restore the selected itineraries to history and departures?', 'استعادة برامج السفر المحددة إلى السجل والمغادرات؟')
        : tr('Remove the selected itineraries from history and departures? You can restore them from Removed items.',
            'إزالة برامج السفر المحددة من السجل والمغادرات؟ يمكنك استعادتها من العناصر المُزالة.');
    if(!confirm(message+' ('+selected.size+')')) return;
    updating=true;
    selectionChanged();
    try {
        await request(historyPanel.dataset.change,{ids:[...selected.keys()],restore:removed});
        if(historyPanel.open) await listHistory();
    } catch {
        historyStatus.textContent=tr('Could not update history. Refresh and try again.','تعذّر تحديث السجل. حدّث الصفحة وحاول مجدداً.');
    } finally {
        updating=false;
        selectionChanged();
    }
};
let page=0, search='', generation=0;
async function listHistory(more=false) {
    const current=++generation;
    if (!more) {
        clearSelection();
        page=0;
        search=el('history-query').value.trim();
        results.replaceChildren();
    }
    el('history-more').hidden=true;
    historyStatus.textContent=tr('Loading…','جارٍ التحميل…');
    try {
        const data=await request(historyPanel.dataset.list,{page:page+1,search,removed});
        if (current!==generation) return;
        page++;
        historyStatus.textContent=data.items.length ? '' : tr('No saved itineraries found.','لا توجد برامج سفر محفوظة.');
        for (const item of data.items) {
            const line=add(results,'div','','history-line');
            const info=add(line,'label','','history-item');
            const check=add(info,'input');
            check.type='checkbox';
            check.onchange=()=>{
                if(updating || (check.checked && selected.size>=100)){
                    check.checked=selected.has(item.id);
                    if(!updating) historyStatus.textContent=tr('Select up to 100 at once.','حدد حتى ١٠٠ عنصر في المرة الواحدة.');
                    return;
                }
                if(check.checked) selected.set(item.id,check);
                else selected.delete(item.id);
                selectionChanged();
            };
            const summary=add(info,'span');
            add(summary,'strong',item.pnr+' · '+item.names).dir='auto';
            add(summary,'small',item.updated_at+' · '+item.username).dir='ltr';
            if(removed) continue;
            const actions=add(line,'div','','history-actions');
            const issue=add(actions,'a',tr('Create invoice','إنشاء فاتورة'),'btn btn-outline');
            issue.href=historyPanel.dataset.invoice.replace('RECORD',item.id);
            issue.onclick=()=>editor.hidden || confirm(tr('Leave the current itinerary draft?', 'مغادرة مسودة برنامج السفر الحالية؟'));
            const button=add(actions,'button',tr('Open','فتح'),'btn');
            button.type='button';
            button.onclick=async()=>{
                if (!editor.hidden && !confirm(tr('Replace this draft?','استبدال المسودة الحالية؟'))) return;
                const opening=generation;
                button.disabled=true;
                try {
                    const draft=await request(historyPanel.dataset.open.replace('RECORD',item.id));
                    if (opening!==generation || !historyPanel.open || historyPanel.hidden) return;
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
    else { generation++; clearSelection(); removed=false; results.replaceChildren(); }
};
el('trip-search').onsubmit=event=>{event.preventDefault();listHistory();};
el('history-more').onclick=()=>listHistory(true);

el('save-trip').onclick=()=>outputTrip(null);
el('print-trip').onclick=()=>outputTrip(false);
el('download-trip').onclick=()=>outputTrip(true);

async function outputTrip(download) {
    const status=el('save-status');
    el('save-trip').disabled=el('back-trip').disabled=el('download-trip').disabled=el('print-trip').disabled=true;
    status.textContent=tr('Saving…','جارٍ الحفظ…');
    let saved=false;
    try {
        await request(historyPanel.dataset.save,{
            source_id:sourceId, pnr:el('trip-code').textContent,
            passengers:entries('people'), segments:entries('legs',!!sourceId)
        });
        saved=true;
        status.textContent=tr('Saved to itinerary history.','تم الحفظ في سجل برامج السفر.');
    } catch {
        status.textContent=tr('History save failed. Your preview is still here.','تعذّر الحفظ في السجل. المعاينة ما زالت متاحة.');
    }
    try {
        if (download===null) return;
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
        el('save-trip').disabled=el('back-trip').disabled=el('download-trip').disabled=el('print-trip').disabled=false;
    }
}

// Open the saved, permission-checked itinerary in the current tab for PDF export.
const savedLink=globalThis.location?.hash.match(/^#saved-(\d+)$/);
if(savedLink){
    file.disabled=el('manual').disabled=historyPanel.hidden=true;
    el('trip-status').textContent=tr('Loading…','جارٍ التحميل…');
    request(historyPanel.dataset.open.replace('RECORD',savedLink[1])).then(draft=>{
        fill(draft,Number(savedLink[1]));
        editor.onsubmit({preventDefault(){}});
        el('save-status').textContent=tr('Saved itinerary. Check the schedule before sharing.','برنامج محفوظ. تحقق من المواعيد قبل المشاركة.');
    }).catch(()=>{
        el('trip-status').textContent=tr('Could not open this itinerary.','تعذّر فتح برنامج السفر.');
        historyPanel.hidden=false;
    }).finally(()=>{file.disabled=el('manual').disabled=false;});
}
