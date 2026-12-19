(() => {
    const get = id => document.getElementById(id);
    const root = get('departures');
    const rows = JSON.parse(get('dep-data').textContent);
    const ar = document.documentElement.lang === 'ar';
    const tr = (en, arabic) => ar ? arabic : en;
    const agent = get('dep-agent'), search = get('dep-search'), status = get('dep-status');
    const body = root.querySelector('tbody');
    const buttons = [...get('dep-range').children];
    let range = 0;
    if (agent) {
        for (const name of [...new Set(rows.map(row=>row.agent))].sort()) agent.add(new Option(name,name));
    }
    const add = (parent,tag,value='') => {
        const element=document.createElement(tag);
        element.textContent=value;
        parent.append(element);
        return element;
    };
    async function change(row) {
        if (row.pending) return;
        const question = row.checked ? tr('Return to check list?', 'إعادة للمراجعة؟') :
            tr('Mark as reconfirmed by staff?', 'تسجيل تأكيد الموظف للرحلة؟');
        if (!confirm(question+'\n'+row.name+' · '+row.flight+' · '+row.date+' '+row.time)) return;
        row.pending=true;
        render();
        get('dep-message').textContent='';
        try {
            const [,segment,passenger]=row.id.split('-').map(Number);
            const response = await fetch(root.dataset.check.replace('RECORD',row.record),{
                method:'POST',mode:'same-origin',
                headers:{'Accept':'application/json','Content-Type':'application/json',
                    'X-CSRF-TOKEN':root.querySelector('[name=_token]').value},
                body:JSON.stringify({segment,passenger,checked:!row.checked})
            });
            if (response.status!==204) throw Error();
            row.checked=!row.checked;
        } catch {
            get('dep-message').textContent=tr('Could not save. Refresh and check your session.','تعذّر الحفظ. حدّث الصفحة وتحقق من تسجيل الدخول.');
        } finally {
            row.pending=false;
            render();
        }
    }
    function render() {
        const q=search.value.trim().toLowerCase();
        const ticket=q.replace(/[-\s]/g,'');
        const list=rows.filter(r=>(range===2?r.rolling:r.day===range)
            && (!agent?.value || r.agent===agent.value)
            && (!status.value || r.checked===(status.value==='done'))
            && (!q || r.name.toLowerCase().includes(q) || r.pnr.toLowerCase().includes(q)
                || (ticket && r.ticket.includes(ticket))));
        const flights=new Set(list.map(r=>JSON.stringify([r.flight,r.from,r.to,r.sort])));
        const done=list.filter(r=>r.checked).length;
        const passengers=new Set(list.map(r=>JSON.stringify([r.pnr,r.name])));
        const stats=[passengers.size,flights.size,list.length-done,done];
        root.querySelectorAll('.dep-stats strong').forEach((node,i)=>node.textContent=stats[i]);
        buttons.forEach((button,i)=>button.setAttribute('aria-pressed',String(i===range)));
        body.replaceChildren();
        get('dep-empty').hidden=!!list.length;
        get('dep-zone').hidden=!rows.some(r=>!r.known);
        for(const r of list){
            const line=add(body,'tr');
            const cell=()=>{const td=add(line,'td');td.dataset.title=root.querySelectorAll('th')[line.cells.length-1].textContent;return td;};
            const time=cell();
            add(time,'strong',r.time+(r.known?'':'*')).dir='ltr';
            add(time,'small',r.date).dir='ltr';
            const person=cell();
            add(person,'bdi',r.name);
            add(person,'small',r.pnr).dir='ltr';
            if(r.conflict) add(person,'em',tr('Different schedules on file','مواعيد مختلفة في السجل'));
            add(cell(),'bdi',r.from+' → '+r.to).dir='ltr';
            const carrier=cell();
            const prefix=r.flight.slice(0,2);
            if((prefix==='J4' && /badr|بدر/i.test(r.airline)) || (prefix==='3T' && /tarco|تاركو/i.test(r.airline))){
                const img=add(carrier,'img');
                img.src=root.dataset.art+'/'+prefix+'.png';
                img.alt=r.airline;
            } else add(carrier,'small',r.airline);
            add(carrier,'bdi',r.flight);
            add(cell(),'bdi',r.report||'—');
            add(cell(),'bdi',r.agent);
            const button=add(cell(),'button',r.checked?tr('✓ Reconfirmed','✓ تم التأكيد'):tr('To check','للمراجعة'));
            button.disabled=!!r.pending;
            button.className=r.checked?'done':'open';
            button.onclick=()=>change(r);
            const view=add(cell(),'a',tr('View PDF','عرض PDF'));
            view.href=root.dataset.view+'#saved-'+r.record;
        }
    }
    buttons.forEach((button,i)=>button.onclick=()=>{range=i;render();});
    search.oninput=status.onchange=render;
    if(agent) agent.onchange=render;
    render();
})();
