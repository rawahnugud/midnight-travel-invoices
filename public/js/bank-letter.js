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
  function trimMark(img) {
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
    if (x1<x0 || y1<y0) throw Error('Empty image');
    x0 = Math.max(0,x0-3); y0 = Math.max(0,y0-3);
    const crop = document.createElement('canvas');
    crop.width = Math.min(w,x1+4)-x0;
    crop.height = Math.min(h,y1+4)-y0;
    crop.getContext('2d').drawImage(surface,-x0,-y0);
    return crop;
  }
  // Smooth small originals once before preview and PDF export. Some PDF
  // viewers use nearest-neighbour scaling even with /Interpolate enabled.
  function prepareStamp(source) {
    const side = Math.max(source.width,source.height);
    stampPpi = Math.round(side*72/stampSize);
    const ratio = stampSize*4/side;
    if (ratio <= 1) return source;
    const target = document.createElement('canvas');
    target.width = Math.round(source.width*ratio);
    target.height = Math.round(source.height*ratio);
    const ctx = target.getContext('2d');
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    ctx.drawImage(source,0,0,target.width,target.height);
    return target;
  }
  let stampPpi;
  const stampButton = byId('stamp');
  const stampInfo = document.createElement('small');
  stampInfo.setAttribute('role','status');
  stampInfo.hidden = true;
  tools.append(stampInfo);
  const stampSize = 120; // PDF points, approximately 42 mm on A4.
  let logo, signature, stamp, placement, rendered = [];

  // Limit memory for large beneficiary lists on phones.
  const scale = article.querySelectorAll('tbody tr').length > 12 ||
    (article.querySelector('.letter-body')?.textContent.length || 0) > 2500 ? 3 : 4;
  const lossless = typeof CompressionStream === 'function';

  function compose(branded, autograph) {
    const canvas = document.createElement('canvas');
    canvas.width = 595 * scale;
    canvas.height = 842 * scale;
    const ctx = canvas.getContext('2d');
    ctx.scale(scale,scale);
    ctx.imageSmoothingQuality = 'high';
    ctx.textBaseline = 'middle';
    const ink = '#1c2637', muted = '#48576b', accent = branded ? color : ink;
    const margin = 48, width = 499, bottom = 768;
    const closingHeight = stamp ? 40 + stampSize : 124;
    const signerWidth = stamp ? width - stampSize - 15 : width;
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
      output.push(lossless ? canvas.toDataURL('image/png') : canvas.toDataURL('image/jpeg',.99));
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
      const body = el.classList.contains('letter-body');
      const content = body ? el.textContent.trim().replace(/\r\n?/g,'\n').replace(/\n{3,}/g,'\n\n') : text(el);
      const wrapped = content.split('\n').flatMap(paragraph => {
        // Wrap long references in correspondence without changing bank account cells.
        let value = '', token = '';
        font(size,title);
        for (const char of paragraph.trim()) {
          if (/\s/.test(char)) token = '';
          if (ctx.measureText(token+char).width > width) {
            value += ' ';
            token = '';
          }
          value += char;
          token += char;
        }
        return lines(value,width,size,title);
      });
      wrapped.forEach((line,index) => {
        // Keep the closing and at least two final body lines on the same page.
        if (y+18 > bottom || (body && index === Math.max(0,wrapped.length-2)
          && y+(wrapped.length-index)*18+15+closingHeight > bottom)) start();
        label(line,margin,y+9,width,size,title,title ? accent : ink,
          title || opening ? 'center' : 'start',opening ? 'rtl' : null);
        y += 18;
      });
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
    const header = article.querySelector('thead tr');
    const head = header && row(header,true);
    const rows = Array.from(article.querySelectorAll('tbody tr'),tr=>row(tr,false));
    rows.forEach((item,i) => {
      const last = i === rows.length-1;
      const need = item.height + (last ? closingHeight : 0);
      if (y+need+(i ? 0 : head.height)>bottom) {
        start();
        head.draw();
      } else if (!i) head.draw();
      item.draw();
    });
    if (y+closingHeight>bottom) start();
    label(text(article.querySelector('footer p')),margin,y+24,width);
    if (stamp) {
      font(12,true);
      const nameWidth = ctx.measureText(text(article.querySelector('footer strong'))).width;
      font(11,false);
      const roleWidth = ctx.measureText(text(article.querySelector('footer span'))).width;
      const offset = Math.min(width-stampSize,Math.max(145,nameWidth,roleWidth)+15);
      // Keep the native pixels out of the page raster.
      const ratio = stampSize / Math.max(stamp.width,stamp.height);
      const w = stamp.width*ratio, h = stamp.height*ratio;
      placement = {x:left(margin+offset,w), y:y+34+(stampSize-h)/2, w, h};
    }
    const signerY = y + (closingHeight-124)/2;
    if (autograph) fit(autograph,margin,signerY+34,145,50);
    label(text(article.querySelector('footer strong')),margin,signerY+94,signerWidth,12,true);
    label(text(article.querySelector('footer span')),margin,signerY+112,signerWidth,11,false,muted);
    save();
    canvas.width = canvas.height = 0;
    return output;
  }

  // Only keep locally rendered pages. Never send originals with the signature request.
  const panel = byId('documents'), picker = byId('files'), list = panel.querySelector('ol');
  const info = panel.dataset, count = byId('file-count'), fileError = byId('file-error');
  const groups = [], downloadLabel = download.textContent;
  const scans = () => groups.flatMap(group => group.pages);
  function discard(group) {
    for (const page of group.pages) URL.revokeObjectURL(page.url);
  }
  function showFiles() {
    list.replaceChildren();
    const sheets = [];
    groups.forEach((group,index) => {
      const li = document.createElement('li'), row = document.createElement('div');
      const name = document.createElement('bdi');
      name.textContent = group.name + ' (' + group.pages.length + ')';
      row.append(name);
      function button(title,label,disabled,action) {
        const el = document.createElement('button');
        el.type = 'button';
        el.textContent = label;
        el.title = title;
        el.setAttribute('aria-label',title+' '+group.name);
        el.disabled = disabled;
        el.onclick = () => { action(); showFiles(); };
        row.append(el);
      }
      function move(to) {
        groups.splice(index,1);
        groups.splice(to,0,group);
      }
      button(info.up,'↑',index===0,()=>move(index-1));
      button(info.down,'↓',index===groups.length-1,()=>move(index+1));
      button(info.remove,info.remove,false,()=>discard(groups.splice(index,1)[0]));
      li.append(row);
      list.append(li);
      sheets.push(...group.pages.map(page=>page.sheet));
    });
    byId('attachments').replaceChildren(...sheets);
    count.textContent = sheets.length ? info.pages+' · '+sheets.length : '';
    download.textContent = sheets.length ? info.combined : downloadLabel;
  }

  async function readFile(file,group,remaining) {
    const canvas = document.createElement('canvas');
    canvas.width = 595*3;
    canvas.height = 842*3;
    const ctx = canvas.getContext('2d',{alpha:false});
    async function addPage(w,h,draw) {
      if (!(w>0 && h>0)) throw Error('Invalid page');
      const ratio = Math.min((canvas.width-90)/w,(canvas.height-90)/h);
      const x = (canvas.width-w*ratio)/2, y = (canvas.height-h*ratio)/2;
      ctx.fillStyle = 'white';
      ctx.fillRect(0,0,canvas.width,canvas.height);
      await draw(ratio,x,y);
      const blob = await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',.94));
      if (blob?.type !== 'image/jpeg') throw Error('Encoding failed');
      const url = URL.createObjectURL(blob), sheet = document.createElement('div');
      const img = new Image();
      img.alt = file.name+' · '+(group.pages.length+1);
      img.src = url;
      sheet.append(img);
      group.pages.push({blob,url,sheet});
      await img.decode();
    }
    try {
      if (!remaining || !file.size) throw Error('Invalid selection');
      if (/\.pdf$/i.test(file.name)) {
        const pdf = await import(new URL(info.reader,location.href).href);
        pdf.GlobalWorkerOptions.workerSrc = new URL('pdf.worker.js',new URL(info.reader,location.href)).href;
        const task = pdf.getDocument({data:new Uint8Array(await file.arrayBuffer()),isEvalSupported:false,stopAtErrors:true});
        try {
          const doc = await task.promise;
          if (!doc.numPages || doc.numPages>remaining) throw Error('Page limit');
          for (let i=1; i<=doc.numPages; i++) {
            const page = await doc.getPage(i);
            const view = page.getViewport({scale:1});
            await addPage(view.width,view.height,(scale,x,y)=>page.render({
              canvasContext:ctx,viewport:page.getViewport({scale}),transform:[1,0,0,1,x,y],
              background:'white',intent:'print'
            }).promise);
            page.cleanup();
          }
        } finally { await task.destroy(); }
      } else {
        if (!/\.(jpe?g|png|webp)$/i.test(file.name) || !/^image\/(jpeg|png|webp)$/.test(file.type)) throw Error('Unsupported image');
        const img = await createImageBitmap(file);
        try {
          ctx.imageSmoothingQuality = 'high';
          await addPage(img.width,img.height,(ratio,x,y)=>ctx.drawImage(img,x,y,img.width*ratio,img.height*ratio));
        } finally { img.close(); }
      }
    } finally { canvas.width = canvas.height = 0; }
  }

  byId('add-files').onclick = () => picker.click();
  picker.onchange = async () => {
    const files = Array.from(picker.files);
    picker.value = '';
    if (!files.length) return;
    panel.disabled = tools.inert = true;
    download.disabled = true;
    count.textContent = info.busy;
    fileError.hidden = true;
    const batch = [];
    try {
      let remaining = 15-scans().length;
      if (files.length>remaining || groups.concat(files).reduce((sum,f)=>sum+f.size,0)>20*1024*1024) throw Error('Limit');
      for (const file of files) {
        const group = {name:file.name,size:file.size,pages:[]};
        batch.push(group);
        await readFile(file,group,remaining);
        remaining -= group.pages.length;
      }
      groups.push(...batch);
    } catch {
      batch.forEach(discard);
      fileError.hidden = false;
    } finally {
      showFiles();
      panel.disabled = tools.inert = false;
      download.disabled = !rendered.length;
    }
  };
  panel.hidden = false;

  async function refresh(action) {
    panel.disabled = true;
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
        signature = trimMark(await image((await res.json()).image));
      } else if (action === 'stamp') {
        if (stamp) stamp = null;
        else {
          try { stamp = prepareStamp(trimMark(await image(data.stamp))); }
          catch {
            warning.querySelector('span').textContent = data.stampError;
            warning.hidden = false;
          }
        }
      } else {
        signature = null;
        if (action !== 'unsign') stamp = null;
      }
      if (mode.value === 'branded' && data.logo && !logo) logo = await image(data.logo);
      rendered = compose(mode.value === 'branded',signature);
      const previews = await Promise.all(rendered.map(image));
      const sheets = previews.map(img => {
        const sheet = document.createElement('div');
        sheet.append(img);
        return sheet;
      });
      if (stamp) {
        const {x,y,w,h} = placement;
        Object.assign(stamp.style, {
          position:'absolute', left:x/595*100+'%', top:y/842*100+'%',
          width:w/595*100+'%', height:h/842*100+'%'
        });
        sheets[sheets.length-1].append(stamp);
      }
      pages.replaceChildren(...sheets);
      article.hidden = true;
    } catch (err) {
      signature = stamp = null;
      rendered = [];
      warning.querySelector('span').textContent = err === 404 ? data.missing : err === 409 ? data.conflict : data.error;
      warning.hidden = false;
      article.hidden = false;
    } finally {
      byId('state').textContent = signature ? data.signed : data.unsigned;
      if (sign) sign.textContent = signature ? data.remove : data.add;
      for (const el of tools.querySelectorAll('button,select')) el.disabled = false;
      if (stampButton) {
        stampButton.textContent = stamp ? data.removeStamp : data.applyStamp;
        stampButton.setAttribute('aria-pressed', String(!!stamp));
        stampButton.disabled = !rendered.length;
        stampInfo.hidden = !stamp;
        if (stamp) {
          const ppi = stampPpi;
          stampInfo.textContent = rtl ? 'دقة الختم الأصلي عند الطباعة ' + ppi + ' بكسل لكل بوصة' : 'Original stamp at print size · ' + ppi + ' ppi';
          if (ppi < 300) stampInfo.textContent += rtl
            ? ' — للحصول على ختم أوضح، ارفع صورة أصلية بدقة أعلى في إعدادات الشركة.'
            : ' — For sharper print, upload a higher-resolution original in business settings.';
        }
      }
      if (sign) sign.disabled = !rendered.length;
      panel.disabled = download.disabled = !rendered.length;
    }
  }
  function filename() {
    const clean = (data.title || document.title).normalize('NFC')
      .replace(/[\\/:*?"<>|\x00-\x1f\u202a-\u202e\u2066-\u2069]+/g,' ')
      .replace(/\s+/g,' ').replace(/^[. ]+|[. ]+$/g,'');
    const encoder = new TextEncoder();
    let title = '';
    for (const char of clean) {
      if (encoder.encode(title+char).length > 210) break;
      title += char;
    }
    return (title.trim() || 'Letter')+(data.date ? ' - '+data.date : '')+'.pdf';
  }

  // PDF FlateDecode expects RGB only. Feed short strips to avoid a second
  // full-page pixel buffer, especially on mobile.
  async function compressPage(img, canvas) {
    const ctx = canvas.getContext('2d', {willReadFrequently:true});
    ctx.fillStyle = '#fff';
    ctx.fillRect(0,0,canvas.width,canvas.height);
    ctx.drawImage(img,0,0);
    const stream = lossless ? new CompressionStream('deflate') : null;
    const result = stream ? new Response(stream.readable).arrayBuffer() : new ArrayBuffer(canvas.width*canvas.height*3);
    const writer = stream?.writable.getWriter();
    for (let y=0; y<canvas.height; y+=128) {
      const rgba = ctx.getImageData(0,y,canvas.width,Math.min(128,canvas.height-y)).data;
      let j = 0;
      for (let i=0; i<rgba.length; i+=4) {
        rgba[j++] = rgba[i];
        rgba[j++] = rgba[i+1];
        rgba[j++] = rgba[i+2];
      }
      if (writer) await writer.write(rgba.subarray(0,j));
      else new Uint8Array(result,y*canvas.width*3,j).set(rgba.subarray(0,j));
    }
    await writer?.close();
    return new Uint8Array(await result);
  }

  document.title = filename().slice(0,-4);
  download.onclick = async () => {
    const original = download.textContent;
    panel.disabled = true;
    download.textContent = data.busy;
    const controls = tools.querySelectorAll('button,select');
    controls.forEach(el=>el.disabled=true);
    const canvas = document.createElement('canvas');
    try {
      const bytes = [];
      if (lossless) {
        canvas.width = 595*scale;
        canvas.height = 842*scale;
        for (const img of pages.querySelectorAll('img')) bytes.push(await compressPage(img,canvas));
      } else {
        for (const src of rendered) bytes.push(Uint8Array.from(atob(src.split(',')[1]),c=>c.charCodeAt(0)));
      }
      let seal = null;
      if (stamp) {
        canvas.width = stamp.width;
        canvas.height = stamp.height;
        seal = {...placement, width:stamp.width, height:stamp.height, bytes:await compressPage(stamp,canvas)};
      }
      canvas.width = canvas.height = 0;
      const attachments = [];
      for (const page of scans()) attachments.push(new Uint8Array(await page.blob.arrayBuffer()));
      const link = document.createElement('a');
      link.download = filename();
      link.href = URL.createObjectURL(window.midnightA4Pdf(bytes,null,{scale,lossless,seal,attachments}));
      document.body.append(link);
      link.click();
      link.remove();
      setTimeout(()=>URL.revokeObjectURL(link.href),60000);
    } catch {
      warning.querySelector('span').textContent = data.error;
      warning.hidden = false;
    } finally {
      canvas.width = canvas.height = 0;
      panel.disabled = false;
      download.textContent = original;
      controls.forEach(el=>el.disabled=false);
    }
  };
  if (sign) sign.onclick = () => {
    if (signature) refresh('unsign');
    else if (confirm(data.confirm)) refresh('sign');
  };
  if (stampButton) {
    stampButton.hidden = false;
    stampButton.onclick = () => refresh('stamp');
  }
  mode.onchange = () => refresh();
  window.addEventListener('pageshow', event => {
    if (event.persisted) location.reload();
  });
  if (sign) sign.hidden = false;
  mode.hidden = download.hidden = false;
  refresh();
})();
