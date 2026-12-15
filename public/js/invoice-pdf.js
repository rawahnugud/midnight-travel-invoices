// Render the authorised print view locally. No invoice data leaves the browser.
(() => {
  'use strict';
  const button = document.getElementById('download-pdf');
  const sheet = document.querySelector('.invoice-sheet');
  const find = selector => sheet.querySelector(selector);
  const all = selector => Array.from(sheet.querySelectorAll(selector));
  const text = element => element.textContent.trim();
  const number = text(find('.invoice-print-meta dd'));
  const verify = find('#verify-invoice');
  const width = 595, height = 842, scale = 3;
  const margin = 35, bottom = height - margin, usable = width - 2 * margin;

  // A4 pages with one JPEG stream each and a clickable verification area on the QR page.
  function pdf(pages, link) {
    const chunks = [], offsets = [0];
    let offset = 0;
    function write(data) {
      const bytes = typeof data === 'string' ? new TextEncoder().encode(data) : data;
      chunks.push(bytes);
      offset += bytes.length;
    }
    function object(id, value) {
      offsets[id] = offset;
      write(id + ' 0 obj\n' + value + '\nendobj\n');
    }
    write('%PDF-1.4\n');
    object(1, '<< /Type /Catalog /Pages 2 0 R >>');
    const kids = pages.map((_, i) => (3 + i * 3) + ' 0 R').join(' ');
    object(2, '<< /Type /Pages /Kids [' + kids + '] /Count ' + pages.length + ' >>');
    const url = new URL(verify.href);
    if (!['https:', 'http:'].includes(url.protocol)) throw Error('Invalid verification URL');
    const uri = url.href.replace(/[\\()]/g, '\\$&');
    pages.forEach((image, i) => {
      const id = 3 + i * 3;
      const annotation = i === link.page
        ? '/Annots [<< /Type /Annot /Subtype /Link /Border [0 0 0] /Rect [' + link.rect.join(' ') +
          '] /A << /S /URI /URI (' + uri + ') >> >>]' : '';
      object(id, '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' + width + ' ' + height +
        '] /Resources << /XObject << /Im ' + (id + 2) + ' 0 R >> >> /Contents ' + (id + 1) + ' 0 R ' + annotation + ' >>');
      const draw = 'q ' + width + ' 0 0 ' + height + ' 0 0 cm /Im Do Q\n';
      object(id + 1, '<< /Length ' + draw.length + ' >>\nstream\n' + draw + 'endstream');
      offsets[id + 2] = offset;
      write((id + 2) + ' 0 obj\n<< /Type /XObject /Subtype /Image /Width ' + width * scale +
        ' /Height ' + height * scale + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' +
        image.length + ' >>\nstream\n');
      write(image);
      write('\nendstream\nendobj\n');
    });
    const start = offset;
    write('xref\n0 ' + offsets.length + '\n0000000000 65535 f \n');
    offsets.slice(1).forEach(n => write(String(n).padStart(10, '0') + ' 00000 n \n'));
    write('trailer\n<< /Size ' + offsets.length + ' /Root 1 0 R >>\nstartxref\n' + start + '\n%%EOF');
    return new Blob(chunks, {type: 'application/pdf'});
  }

  function render() {
    const rtl = document.documentElement.dir === 'rtl';
    const accent = getComputedStyle(find('.invoice-print-title')).color;
    const ink = '#242532', muted = '#536177';
    const canvas = document.createElement('canvas');
    canvas.width = width * scale;
    canvas.height = height * scale;
    const ctx = canvas.getContext('2d');
    ctx.scale(scale, scale);
    const pages = [];
    let y;
    const left = (x, w) => rtl ? width - x - w : x;
    function rect(x, top, w, h, color) {
      ctx.fillStyle = color;
      ctx.fillRect(left(x, w), top, w, h);
    }
    function rule() { rect(margin, y, usable, .6, '#dce1e8'); }
    function font(size, weight) { ctx.font = weight + ' ' + size + 'px Arial, "DejaVu Sans", sans-serif'; }
    function label(value, x, top, w, size = 10, color = ink, weight = 'normal', end = false, numeric = false) {
      font(size, weight);
      ctx.fillStyle = color;
      ctx.direction = rtl && !numeric ? 'rtl' : 'ltr';
      ctx.textAlign = rtl !== end ? 'right' : 'left';
      ctx.fillText(value, left(x, w) + (rtl !== end ? w : 0), top + size, w);
    }
    function wrap(value, w, size, weight = 'normal') {
      font(size, weight);
      const lines = [];
      let line = '';
      for (const word of value.split(/\s+/)) {
        const next = line ? line + ' ' + word : word;
        if (ctx.measureText(next).width <= w) { line = next; continue; }
        if (line) lines.push(line);
        line = '';
        for (const char of word) {
          if (ctx.measureText(line + char).width > w) { lines.push(line); line = ''; }
          line += char;
        }
      }
      if (line) lines.push(line);
      return lines;
    }
    function artwork(image, x, top, w, h) {
      if (!image) return;
      const ratio = Math.min(w / image.naturalWidth, h / image.naturalHeight);
      const iw = image.naturalWidth * ratio, ih = image.naturalHeight * ratio;
      ctx.drawImage(image, left(x, iw), top + (h - ih) / 2, iw, ih);
    }
    function save() {
      const data = canvas.toDataURL('image/jpeg', .95);
      if (!data.startsWith('data:image/jpeg;base64,')) throw Error('JPEG unavailable');
      pages.push(Uint8Array.from(atob(data.split(',')[1]), ch => ch.charCodeAt(0)));
    }
    const meta = all('.invoice-print-meta dd');
    function page() {
      if (y !== undefined) save();
      rect(0, 0, width, height, 'white');
      y = margin;
      if (pages.length) {
        label(number, margin, y, 300, 11, accent, 'bold', false, true);
        if (meta[2]) label(text(meta[2]), 345, y, 215, 11, accent, 'bold', true);
        y += 22;
      }
    }
    function space(h) { if (y + h > bottom) page(); }
    page();
    label(text(find('.invoice-print-title')), 340, y, 220, 22, accent, 'bold', true);
    all('.invoice-print-meta dt').forEach((dt, i) => {
      label(text(dt), 313, y + 32 + i * 16, 108, 8, muted, 'bold', true);
      label(text(meta[i]), 429, y + 30 + i * 16, 131, 10, ink, 'bold', true, i < 2);
    });
    const logo = find('.invoice-print-logo-img');
    if (logo) { artwork(logo, margin, y, 140, 38); y += 41; }
    for (const el of all('.invoice-print-brand > :not(img)')) {
      const tagline = el.classList.contains('invoice-print-tagline');
      for (const line of wrap(text(el), 270, 11, 'bold')) {
        label(line, margin, y, 270, tagline ? 9 : 11, tagline ? muted : accent, tagline ? 'normal' : 'bold');
        y += 15;
      }
    }
    y = Math.max(y, margin + 32 + meta.length * 16) + 9;
    rule();
    y += 11;
    const columns = all('.invoice-print-parties > div').map(col =>
      Array.from(col.children).flatMap((el, i) => wrap(text(el), 249, 10, i < 2 ? 'bold' : 'normal')
        .map(value => ({value, i}))));
    for (let i = 0; i < Math.max(...columns.map(col => col.length)); i++) {
      space(14);
      columns.forEach((col, j) => {
        if (!col[i]) return;
        const row = col[i];
        label(row.i ? row.value : row.value.toUpperCase(), margin + j * 273, y, 249,
          row.i ? 10 : 8, row.i ? ink : muted, row.i < 2 ? 'bold' : 'normal', false, /^\+?[0-9][0-9 ()-]+$/.test(row.value));
      });
      y += 14;
    }
    y += 10;
    const [size, step, pad] = {standard:[10.5,14,6], compact:[10,13,4], dense:[9.25,12,2]}[sheet.dataset.density];
    const cells = [[42,227],[274,48],[328,108],[442,111]];
    function headings() {
      rect(margin, y, usable, 22, accent);
      all('.invoice-print-table th').forEach((el, i) =>
        label(text(el).toUpperCase(), cells[i][0], y + 6, cells[i][1], 8, 'white', 'bold', i > 0));
      y += 22;
    }
    const rows = all('.invoice-print-table tbody tr');
    rows.forEach((row, index) => {
      const lines = Array.from(row.cells[0].children).flatMap((el, i) =>
        wrap(text(el), 227, i ? size - .5 : size, i ? 'normal' : 'bold').map(value => ({value, i})));
      const rowHeight = Math.max(1, lines.length) * step + 2 * pad;
      if (y + Math.min(rowHeight, bottom - margin - 44) + (index ? 0 : 22) > bottom) {
        page();
        headings();
      } else if (!index) headings();
      y += pad;
      for (let j = 1; j < 4; j++) label(text(row.cells[j]), cells[j][0], y, cells[j][1], size, ink, 'normal', true, true);
      for (const line of lines) {
        if (y + step > bottom) { page(); headings(); y += pad; }
        label(line.value, 42, y, 227, line.i ? size - .5 : size, line.i ? muted : ink, line.i ? 'normal' : 'bold');
        y += step;
      }
      y += pad;
      rule();
    });
    const totals = all('.invoice-print-totals tr');
    const extra = all('.invoice-print-extra > div');
    const footer = all('.invoice-print-footer p').flatMap((el, i) =>
      wrap(text(el), 424, i ? 9 : 11, i === 2 ? 'bold' : 'normal').map(value => ({value, i})));
    const footerHeight = Math.max(106, footer.length * 14 + 24);
    const block = Math.max(104, totals.length * 23 + 22);
    space(block + (extra.length ? 0 : Math.min(footerHeight, 170)));
    const stamp = find('.invoice-print-stamp-img');
    if (stamp && stamp.parentElement.classList.contains('stamp-fitted')) {
      const x = left(245, 84), top = y + (block - 84) / 2;
      const w = parseFloat(stamp.style.width) * .84;
      ctx.save();
      ctx.beginPath();
      ctx.rect(x, top, 84, 84);
      ctx.clip();
      ctx.drawImage(stamp, x + parseFloat(stamp.style.left) * .84, top + parseFloat(stamp.style.top) * .84,
        w, w * stamp.naturalHeight / stamp.naturalWidth);
      ctx.restore();
    } else artwork(stamp, 245, y + (block - 84) / 2, 84, 84);
    totals.forEach((tr, i) => {
      const grand = i === totals.length - 1;
      const top = y + (block - totals.length * 23) / 2 + 23 * i;
      if (grand) rect(345, top - 3, 215, .6, '#dce1e8');
      const style = grand ? [14, accent, 'bold'] : [10, ink, 'normal'];
      label(text(tr.cells[0]), 345, top, 77, ...style);
      label(text(tr.cells[1]), 425, top, 135, ...style, true, true);
    });
    y += block;
    for (const section of extra) {
      space(31);
      label(text(section.querySelector('strong')), margin, y, usable, 9, muted, 'bold');
      y += 15;
      const body = section.cloneNode(true);
      body.querySelector('strong').remove();
      for (const line of wrap(text(body), usable, 10)) {
        space(14);
        label(line, margin, y, usable);
        y += 14;
      }
      y += 8;
    }
    space(footerHeight);
    rule();
    const x = left(480, 80), top = y + 10;
    const qr = qrcode(0, 'M');
    qr.addData(verify.href);
    qr.make();
    const count = qr.getModuleCount();
    const dot = Math.floor(80 * scale / (count + 8));
    if (!dot) throw Error('QR too large');
    const start = Math.round((80 * scale - count * dot) / 2);
    ctx.fillStyle = 'black';
    for (let r = 0; r < count; r++) for (let c = 0; c < count; c++) {
      if (qr.isDark(r, c)) ctx.fillRect(Math.round(x * scale + start + c * dot) / scale,
        Math.round(top * scale + start + r * dot) / scale, dot / scale, dot / scale);
    }
    label(text(verify), 480, top + 79, 80, 8, muted, 'normal', true);
    const link = {page: pages.length, rect: [x, height - top - 90, x + 80, height - top]};
    y += 15;
    footer.forEach(({value, i}) => {
      space(14);
      label(value, margin, y, 424, i ? 9 : 11, !i ? accent : i === 3 ? muted : ink,
        !i && !rtl ? 'italic' : i === 2 ? 'bold' : 'normal');
      y += 14;
    });
    save();
    canvas.width = canvas.height = 0;
    return pdf(pages, link);
  }

  button.hidden = false;
  button.addEventListener('click', async () => {
    const error = document.getElementById('pdf-error');
    const title = button.textContent;
    button.disabled = true;
    button.textContent = button.dataset.busy;
    error.hidden = true;
    try {
      await Promise.all(all('img').map(image => image.decode()));
      const link = document.createElement('a');
      link.download = (document.title.trim() || number).replace(/[\\/:*?"<>|\x00-\x1f]/g, '_') + '.pdf';
      link.href = URL.createObjectURL(render());
      document.body.appendChild(link);
      link.click();
      link.remove();
      setTimeout(() => URL.revokeObjectURL(link.href), 60000);
    } catch (e) {
      error.textContent = button.dataset.error;
      error.hidden = false;
    } finally {
      button.disabled = false;
      button.textContent = title;
    }
  });
})();
