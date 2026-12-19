// Draw only the reviewed paper. The browser's print chrome and the surrounding app
// are never part of the PDF. Allocate a new page only for an actual content block.
window.itineraryPdf = async function (paper) {
    const rtl = document.documentElement.dir === 'rtl';
    const accent = getComputedStyle(paper).getPropertyValue('--mt-accent').trim() || '#86164b';
    const ink = '#17273c', muted = '#46556a', edge = '#ded7ce';
    const text = node => node?.textContent.trim() || '';
    const logo = paper.querySelector('header img');
    if (logo) await logo.decode();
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
        ctx.direction=/^[^A-Za-z0-9]*[\u0600-\u06ff]/.test(value)?'rtl':'ltr';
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
    function plane(top) {
        ctx.save();
        ctx.translate(297.5,top);
        if (rtl) ctx.scale(-1,1);
        ctx.strokeStyle=accent;
        ctx.fillStyle=accent;
        ctx.lineWidth=.65;
        for (const sign of [-1,1]) {
            ctx.beginPath();
            ctx.arc(sign*72,0,2.6,0,Math.PI*2);
            ctx.stroke();
            for(let x=14;x<68;x+=4) ctx.fillRect(sign*x,0,2,.5);
        }
        ctx.scale(.8,.8);
        ctx.translate(-12,-12);
        ctx.fill(new Path2D(paper.querySelector('#trip-plane').content.querySelector('path').getAttribute('d')));
        ctx.restore();
    }
    const icons = {
        report:'M21 12a9 9 0 1 1-18 0 9 9 0 1 1 18 0M12 6v6l4 2',
        cabin:'M4 3l3 13h12l2 4M9 16v4M9 4l2 8h7M14 5a2 2 0 1 1-4 0 2 2 0 1 1 4 0',
        bags:'M5 7h14v13H5zM9 7V3h6v4M9 10v7m6-7v7M8 20v2m8-2v2',
        hand:'M4 9h16l1 11H3zM8 12V7a4 4 0 0 1 8 0v5'
    };
    function drawCard(card,last) {
        const details=[...card.querySelectorAll('.trip-details>div')];
        const h=(compact?106:132)+(details.length?(compact?32:44):0);
        reserve(h+(last?76:0));
        box(35,y,525,h,'#fff',8,true);
        box(36,y+1,523,28,'#fbf6ed',7);
        box(36,y+17,523,12,'#fbf6ed');
        label(text(card.querySelector('h3 bdi')),48,y+7,365,11,true,accent);
        label(text(card.querySelector('.trip-flight')),420,y+7,127,11,true,accent,'end');
        const top=y+(compact?34:43);
        plane(top+26);
        card.querySelectorAll('.trip-stop').forEach((stop,index)=>{
            const x=index?377:48, align=index?'end':'start';
            const code=text(stop.querySelector('.trip-time bdi'));
            label(text(stop.querySelector('small')),x,top,170,9,false,muted,align);
            if (code) label(code,x+(index?111:0),top+11,59,22,true,accent,align);
            label(text(stop.querySelector('strong')),x+(!index&&code?61:0),top+15,code?109:170,17,true,ink,align);
            label(text(stop.querySelector('.trip-city')),x,top+39,170,10,true,ink,align);
            label(text(stop.querySelector('.trip-meta')),x,top+54,170,9.5,false,muted,align);
        });
        const base=y+(compact?106:132);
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
            label(text(item.querySelector('bdi')),x+21,base+(compact?16:20),w-25,10,true);
        });
        y+=h+10;
    }
    try {
        start();
        const people=[...paper.querySelectorAll('.traveller:not(.trip-labels)')];
        const headings=paper.querySelectorAll('.trip-labels small');
        people.forEach((row,i)=>{
            if (!i || y+20>810) {
                reserve(36);
                label(text(headings[0]),35,y,320,9,false,muted);
                label(text(headings[1]),373,y,187,9,false,muted,'end');
                y+=14;
            }
            label(text(row.querySelector('strong')),35,y,330,11,true);
            label(text(row.querySelector('bdi')),373,y,187,11,true,ink,'end');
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
