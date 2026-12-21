// Draw only the reviewed paper. The browser's print chrome and the surrounding app
// are never part of the PDF. Allocate a new page only for an actual content block.
window.itineraryPdf = async function (paper) {
    const rtl = document.documentElement.dir === 'rtl';
    const accent = getComputedStyle(paper).getPropertyValue('--mt-accent').trim() || '#86164b';
    const ink = '#17273c', muted = '#46556a', edge = '#ded7ce';
    const text = node => node?.textContent.trim() || '';
    const logo = paper.querySelector('header img');
    await Promise.all([...paper.querySelectorAll('img')].map(img=>new Promise(resolve=>{
        if(img.complete) return resolve();
        img.addEventListener('load',resolve,{once:true});
        img.addEventListener('error',resolve,{once:true});
        setTimeout(resolve,4000);
    })));
    if(logo && !logo.naturalWidth) throw new Error('Agency logo unavailable');
    const canvas = document.createElement('canvas');
    canvas.width = 595 * 3;
    canvas.height = 842 * 3;
    const ctx = canvas.getContext('2d');
    ctx.scale(3,3);
    const pages = [];
    const left = (x,w) => rtl ? 595-x-w : x;
    const cards = [...paper.querySelectorAll('section')];
    const compact = cards.length >= 3;
    let y;
    function box(x,top,w,h,color,r=0,stroke=false) {
        x=left(x,w);
        ctx.beginPath();
        ctx.moveTo(x+r,top);
        ctx.arcTo(x+w,top,x+w,top+h,r);
        ctx.arcTo(x+w,top+h,x,top+h,r);
        ctx.arcTo(x,top+h,x,top,r);
        ctx.arcTo(x,top,x+w,top,r);
        ctx.closePath();
        ctx.fillStyle=color;
        ctx.fill();
        if (stroke) {ctx.lineWidth=.7;ctx.strokeStyle=edge;ctx.stroke();}
    }
    function label(value,x,top,w,size=10,bold=false,color=ink,align='start') {
        ctx.font=(bold?'bold ':'')+size+'px Arial, sans-serif';
        ctx.fillStyle=color;
        ctx.direction=/^[^A-Za-z]*[\u0600-\u06ff]/.test(value)?'rtl':'ltr';
        const right=rtl !== (align==='end');
        ctx.textAlign=align==='center'?'center':right?'right':'left';
        ctx.fillText(value,left(x,w)+(align==='center'?w/2:right?w:0),top+size,w);
    }
    function save() {
        const data=canvas.toDataURL('image/jpeg',.94).split(',')[1];
        pages.push(Uint8Array.from(atob(data),ch=>ch.charCodeAt(0)));
    }
    function start() {
        ctx.fillStyle='#fff';
        ctx.fillRect(0,0,595,842);
        if (logo) {
            const ratio=Math.min(160/logo.naturalWidth,44/logo.naturalHeight);
            const w=logo.naturalWidth*ratio, h=logo.naturalHeight*ratio;
            ctx.drawImage(logo,left(35,w),52-h/2,w,h);
        } else label(text(paper.querySelector('header strong')),35,40,240,14,true,accent);
        label(text(paper.querySelector('header h2')),290,29,270,17,true,accent,'end');
        label(text(paper.querySelector('header span')),290,56,182,10,false,muted,'end');
        box(478,52,82,19,'#f7ecd9',4);
        label(text(paper.querySelector('#trip-code')),481,54,76,11,true,accent,'center');
        box(35,84,525,1.4,accent);
        y=97;
    }
    function reserve(h) {
        if (y+h>810) {save();start();}
    }
    function plane(card,top) {
        const map=card.querySelector('.trip-map');
        const w=compact?142:232;
        if(map?.naturalWidth) ctx.drawImage(map,297.5-w/2,top-w*.22,w,w*.44);
        ctx.save();
        ctx.translate(297.5,top-21);
        const scale=compact ? .61 : .81;
        ctx.scale(rtl?-scale:scale,scale);
        ctx.translate(-100,0);
        ctx.lineWidth=2;
        ctx.strokeStyle='#be985a';
        ctx.setLineDash([4,5]);
        ctx.beginPath();
        ctx.moveTo(7,47);ctx.quadraticCurveTo(100,-12,193,47);ctx.stroke();
        ctx.setLineDash([]);
        ctx.strokeStyle=accent;ctx.fillStyle='white';
        for(const x of [7,193]){
            ctx.beginPath();ctx.arc(x,47,4,0,Math.PI*2);ctx.fill();ctx.stroke();
        }
        ctx.fillStyle=accent;
        ctx.fill(new Path2D(card.querySelector('svg path').getAttribute('d')));
        ctx.restore();
        label(text(card.querySelector('.trip-duration')),228,top+(compact?4:12),139,10,true,'#69451d','center');
    }
    const icons = {
        report:'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 6v6l4 2',
        cabin:'M4 3l3 13h12l2 4M9 16v4M9 4l2 8h7M14 5a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
        bags:'M5 7h14v13H5zM9 7V3h6v4M9 10v7m6-7v7M8 20v2m8-2v2',
        hand:'M4 9h16l1 11H3zM8 12V7a4 4 0 0 1 8 0v5'
    };
    function drawCard(card,last) {
        const details=[...card.querySelectorAll('.trip-details>div')];
        const bodyHeight=compact?103:154;
        const h=bodyHeight+(details.length?(compact?31:44):0);
        const before=card.previousElementSibling;
        const wait=before?.classList.contains('trip-wait')?text(before):'';
        const gap=compact?18:24;
        reserve(h+(wait?gap:0)+(last?76:0));
        if(wait){
            for(const x of [35,415]) box(x,y+5,145,.8,'#e4d2b2');
            label(wait,183,y-2,229,10,true,'#794c17','center');
            y+=gap;
        }
        box(35,y,525,h,'#fff',8,true);
        box(36,y+1,523,28,'#fcf9f3',7);
        box(36,y+17,523,12,'#fcf9f3');
        const carrier=card.querySelector('.trip-airline');
        const branded=carrier?.naturalWidth>0;
        const aircraft=text(card.querySelector('.trip-aircraft'));
        if(branded){
            const w=22*carrier.naturalWidth/carrier.naturalHeight;
            ctx.drawImage(carrier,left(48,w),y+4,w,22);
        } else label(carrier?.alt || text(card.querySelector('.trip-name')),48,y+7,aircraft?105:175,11,true,accent);
        label(text(card.querySelector('.trip-flight')),branded?132:aircraft?160:232,y+7,aircraft?51:100,11,true,accent);
        if(aircraft) label(aircraft,branded?190:218,y+8,branded?145:117,9,false,muted);
        const ticket=card.querySelector('.trip-ticket');
        if(ticket){
            label(text(ticket.querySelector('span')),340,y+8,75,9,false,muted,'end');
            label(text(ticket.querySelector('bdi')),419,y+8,128,10,false,muted,'end');
        }
        const top=y+(compact?34:38);
        plane(card,top+(compact?32:53));
        card.querySelectorAll('.trip-stop').forEach((stop,index)=>{
            const x=index?377:48, align=index?'end':'start';
            const code=text(stop.querySelector('.trip-time bdi'));
            label(text(stop.querySelector('small')),x,top,170,9,false,muted,align);
            if(!compact){
                label(code,x,top+11,170,25,true,accent,align);
                label(text(stop.querySelector('.trip-city')),x,top+40,170,11,false,ink,align);
                label(text(stop.querySelector('strong')),x,top+57,170,19,true,ink,align);
                label(text(stop.querySelector('.trip-meta')),x,top+86,170,10,false,muted,align);
                return;
            }
            if (code) label(code,x+(index?111:0),top+11,59,22,true,accent,align);
            label(text(stop.querySelector('strong')),x+(!index&&code?61:0),top+15,code?109:170,17,true,ink,align);
            label(text(stop.querySelector('.trip-city')),x,top+39,170,10,true,ink,align);
            label(text(stop.querySelector('.trip-meta')),x,top+54,170,9.5,false,muted,align);
        });
        const base=y+bodyHeight;
        if (details.length) box(48,base,499,.6,edge);
        details.forEach((item,i)=>{
            const w=499/details.length,x=48+i*w;
            const icon=icons[item.className.slice(5)];
            ctx.save();
            ctx.translate(left(x,16),base+(compact?9:13));
            ctx.scale(.68,.68);ctx.strokeStyle=accent;ctx.lineWidth=1.6;
            if(icon) ctx.stroke(new Path2D(icon));
            ctx.restore();
            label(text(item.querySelector('small')),x+21,base+(compact?4:8),w-25,9,false,muted);
            label(text(item.querySelector('bdi')),x+21,base+(compact?16:20),w-25,10,true,item.className==='trip-report'?accent:ink);
        });
        y+=h+(compact?5:10);
    }
    try {
        start();
        const people=[...paper.querySelectorAll('.traveller:not(.trip-labels)')];
        const hasPassport=paper.querySelector('.passport-heading');
        const hasTicket=paper.querySelector('.ticket-heading');
        const columns=[['.trip-labels small','strong',35,hasPassport && hasTicket?240:336,'start']];
        if(hasPassport) columns.push(['.passport-heading','.traveller-passport',hasTicket?280:380,hasTicket?125:180,'end']);
        if(hasTicket) columns.push(['.ticket-heading','.traveller-ticket',410,150,'end']);
        people.forEach((row,i)=>{
            if (!i || y+20>810) {
                reserve(36);
                for(const [heading,,x,w,align] of columns)
                    label(text(paper.querySelector(heading)),x,y,w,9,false,muted,align);
                y+=14;
            }
            for(const [,selector,x,w,align] of columns)
                label(text(row.querySelector(selector)),x,y,w,11,true,ink,align);
            y+=20;
        });
        y+=5;
        cards.forEach((card,i)=>drawCard(card,i===cards.length-1));
        reserve(64);
        label(text(paper.querySelector('footer p')),35,y+2,525,9,false,muted,'center');
        box(35,y+22,525,.6,edge);
        label(text(paper.querySelector('footer strong')),35,y+29,525,11,true,accent,'center');
        label(text(paper.querySelector('footer div')),35,y+46,525,9,false,muted,'center');
        save();
        return window.midnightA4Pdf(pages);
    } finally {canvas.width=canvas.height=0;}
};
