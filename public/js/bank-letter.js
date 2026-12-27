// Use the same A4 images for the preview, print and download.
(() => {
  'use strict';
  const byId = id => document.getElementById(id);
  const tools = byId('tools'), data = tools.dataset, mode = byId('mode');
  const sign = byId('sign'), download = byId('download'), pages = byId('pages');
  const article = document.querySelector('article'), warning = byId('warning');
  const rtl = document.documentElement.dir === 'rtl';
  const color = getComputedStyle(document.body).getPropertyValue('--ink').trim();
  const text = el => el.textContent.trim().replace(/\s+/g,' ');
  const image = async src => {
    const img = new Image();
    img.src = src;
    await img.decode();
    return img;
  };
  // Trim only the blank outer margins. Never redraw or stretch the strokes.
  function trimSignature(img) {
    const surface = document.createElement('canvas');
    const w = surface.width = img.naturalWidth, h = surface.height = img.naturalHeight;
    const ctx = surface.getContext('2d');
    ctx.drawImage(img,0,0);
    const pixels = ctx.getImageData(0,0,w,h).data;
    let x0 = w, y0 = h, x1 = -1, y1 = -1;
    for (let y=0; y<h; y++) for (let x=0; x<w; x++) {
      const i = (y*w+x)*4;
      if (pixels[i+3]<24 || Math.min(pixels[i],pixels[i+1],pixels[i+2])>225) continue;
      x0 = Math.min(x0,x); x1 = Math.max(x1,x);
      y0 = Math.min(y0,y); y1 = Math.max(y1,y);
    }
    if (x1<x0 || y1<y0) throw Error('Empty signature');
    x0 = Math.max(0,x0-3); y0 = Math.max(0,y0-3);
    const crop = document.createElement('canvas');
    crop.width = Math.min(w,x1+4)-x0;
    crop.height = Math.min(h,y1+4)-y0;
    crop.getContext('2d').drawImage(surface,-x0,-y0);
    return crop;
  }
  let logo, signature, rendered = [];

  function compose(branded, autograph) {
    const canvas = document.createElement('canvas');
    canvas.width = 595 * 3;
    canvas.height = 842 * 3;
    const ctx = canvas.getContext('2d');
    ctx.scale(3,3);
    ctx.textBaseline = 'middle';
    const ink = '#1c2637', muted = '#48576b', accent = branded ? color : ink;
    const margin = 48, width = 499, bottom = 768;
    const output = [];
    let y;
    const left = (x,w) => rtl ? 595-x-w : x;
    function rect(x,top,w,h,fill) {
      ctx.fillStyle = fill;
      ctx.fillRect(left(x,w),top,w,h);
    }
    function font(size,bold) {
      ctx.font = (bold ? 'bold ' : '') + size + 'px Arial, sans-serif';
    }
    function label(value,x,top,w,size=11,bold=false,fill=ink,align='start',direction=null) {
      font(size,bold);
      ctx.fillStyle = fill;
      ctx.direction = direction || (rtl ? 'rtl' : 'ltr');
      const right = (align === 'end') !== rtl;
      ctx.textAlign = align === 'center' ? 'center' : right ? 'right' : 'left';
      ctx.fillText(value,left(x,w)+(align === 'center' ? w/2 : right ? w : 0),top,w);
    }
    function lines(value,w,size,bold=false) {
      font(size,bold);
      const result = [];
      let line = '';
      for (const word of value.split(/\s+/)) {
        if (line && ctx.measureText(line+' '+word).width > w) {
          result.push(line);
          line = '';
        }
        // Keep account numbers and amounts intact, fitting them to the cell.
        line += (line ? ' ' : '') + word;
      }
      return [...result,line];
    }
    function fit(img,x,top,w,h) {
      const ratio = Math.min(w/img.width,h/img.height);
      const iw = ratio*img.width, ih = ratio*img.height;
      ctx.drawImage(img,left(x,iw),top+(h-ih)/2,iw,ih);
    }
    function save() {
      output.push(canvas.toDataURL('image/jpeg',.95));
    }
    function start() {
      if (y !== undefined) save();
      rect(0,0,595,842,'white');
      y = 104;
      if (!branded) return;
      if (logo) fit(logo,margin,26,153,46);
      const x = logo ? 213 : margin, w = 547-x;
      label(data.company,x,43,w,14,true,accent,'end');
      label(data.tagline,x,62,w,9,false,muted,'end');
      rect(margin,84,width,1,accent);
      rect(margin,83,65,3,accent);
      rect(margin,780,width,1,accent);
      label(data.address,margin,796,width,9,false,ink,'center');
      label(data.contact,margin,812,width,9,false,muted,'center','ltr');
    }
    start();
    for (const el of article.querySelectorAll(':scope > p, :scope > h1')) {
      const title = el.tagName === 'H1', opening = el.classList.contains('opening');
      const size = title ? 14 : rtl ? 12 : 11;
      for (const line of lines(text(el),width,size,title)) {
        if (y+18 > bottom) start();
        label(line,margin,y+9,width,size,title,title ? accent : ink,
          title || opening ? 'center' : 'start',opening ? 'rtl' : null);
        y += 18;
      }
      y += title || opening ? 14 : 7;
    }
    y += 8;
    const widths = [113,88,104,194];
    function row(tr,heading) {
      const size = heading ? 9.5 : rtl ? 11 : 10;
      const columns = Array.from(tr.cells,(cell,i) => lines(text(cell),widths[i]-12,size,heading));
      return {
        height: Math.max(...columns.map(c=>c.length))*15+13,
        draw() {
          rect(margin,y,width,this.height,heading ? accent : '#cdd3dc');
          let x = margin;
          columns.forEach((values,i) => {
            const w = widths[i];
            if (!heading) rect(x+.4,y+.4,w-.8,this.height-.8,'white');
            values.forEach((line,k) => label(line,x+6,y+(this.height-(values.length-1)*15)/2+k*15,
              w-12,size,heading,heading ? 'white' : ink,i===1 || i===2 ? 'center' : 'start',
              !heading && (i===1 || i===2) ? 'ltr' : null));
            x += w;
          });
          y += this.height;
        }
      };
    }
    const head = row(article.querySelector('thead tr'),true);
    const rows = Array.from(article.querySelectorAll('tbody tr'),tr=>row(tr,false));
    rows.forEach((item,i) => {
      const last = i === rows.length-1;
      const need = item.height + (last ? 124 : 0);
      if (y+need+(i ? 0 : head.height)>bottom) {
        start();
        head.draw();
      } else if (!i) head.draw();
      item.draw();
    });
    if (y+124>bottom) start();
    label(text(article.querySelector('footer p')),margin,y+24,width);
    if (autograph) fit(autograph,margin,y+34,145,50);
    label(text(article.querySelector('footer strong')),margin,y+94,width,12,true);
    label(text(article.querySelector('footer span')),margin,y+112,width,11,false,muted);
    save();
    canvas.width = canvas.height = 0;
    return output;
  }

  async function refresh(action) {
    for (const el of tools.querySelectorAll('button,select')) el.disabled = true;
    warning.hidden = true;
    pages.replaceChildren();
    rendered = [];
    byId('state').textContent = '';
    try {
      if (action === 'sign') {
        const res = await fetch(data.url, {
          method:'POST', cache:'no-store', credentials:'same-origin',
          headers:{'X-CSRF-TOKEN':data.token, 'Accept':'application/json','Content-Type':'application/json'},
          body:JSON.stringify({revision:data.revision})
        });
        if (!res.ok) throw res.status;
        signature = trimSignature(await image((await res.json()).image));
      } else signature = null;
      if (mode.value === 'branded' && data.logo && !logo) logo = await image(data.logo);
      rendered = compose(mode.value === 'branded',signature);
      const previews = await Promise.all(rendered.map(image));
      pages.replaceChildren(...previews);
      article.hidden = true;
    } catch (err) {
      signature = null;
      rendered = [];
      warning.querySelector('span').textContent = err === 404 ? data.missing : err === 409 ? data.conflict : data.error;
      warning.hidden = false;
      article.hidden = false;
    } finally {
      byId('state').textContent = signature ? data.signed : data.unsigned;
      sign.textContent = signature ? data.remove : data.add;
      for (const el of tools.querySelectorAll('button,select')) el.disabled = false;
      sign.disabled = download.disabled = !rendered.length;
    }
  }
  download.onclick = () => {
    const bytes = rendered.map(src => Uint8Array.from(atob(src.split(',')[1]),c=>c.charCodeAt(0)));
    const link = document.createElement('a');
    link.download = document.title+' · '+data.ref+' · '+byId('state').textContent+'.pdf';
    link.href = URL.createObjectURL(window.midnightA4Pdf(bytes));
    document.body.append(link);
    link.click();
    link.remove();
    setTimeout(()=>URL.revokeObjectURL(link.href),60000);
  };
  sign.onclick = () => {
    if (signature) refresh();
    else if (confirm(data.confirm)) refresh('sign');
  };
  mode.onchange = () => refresh();
  window.addEventListener('pageshow', event => {
    if (event.persisted) location.reload();
  });
  mode.hidden = sign.hidden = download.hidden = false;
  refresh();
})();
