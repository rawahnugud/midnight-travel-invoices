// A4 pages with one JPEG or deflated RGB stream each and an optional invoice verification link.
window.midnightA4Pdf = function (pages, link, {scale = 3, lossless = false, seal = null, attachments = []} = {}) {
  const letterCount = pages.length;
  pages = pages.concat(attachments);
  const width = 595, height = 842;
  const filter = lossless ? '/FlateDecode' : '/DCTDecode';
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
  let uri;
  if (link) {
    const url = new URL(link.href);
    if (!['https:', 'http:'].includes(url.protocol)) throw Error('Invalid verification URL');
    uri = url.href.replace(/[\\()]/g, '\\$&');
  }
  const sealId = 3 + pages.length * 3;
  pages.forEach((image, i) => {
    const id = 3 + i * 3;
    const annotation = link && i === link.page
      ? '/Annots [<< /Type /Annot /Subtype /Link /Border [0 0 0] /Rect [' + link.rect.join(' ') +
        '] /A << /S /URI /URI (' + uri + ') >> >>]' : '';
    const stamped = seal && i === letterCount - 1;
    // The appended A4 scans are always 3x JPEG, independent of letter quality.
    const imageScale = i < letterCount ? scale : 3;
    const imageFilter = i < letterCount ? filter : '/DCTDecode';
    const resource = stamped ? ' /Seal ' + sealId + ' 0 R' : '';
    object(id, '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' + width + ' ' + height +
      '] /Resources << /XObject << /Im ' + (id + 2) + ' 0 R' + resource + ' >> >> /Contents ' + (id + 1) + ' 0 R ' + annotation + ' >>');
    let draw = 'q ' + width + ' 0 0 ' + height + ' 0 0 cm /Im Do Q\n';
    if (stamped) {
      draw += 'q ' + [seal.w,0,0,seal.h,seal.x,height-seal.y-seal.h].map(v=>v.toFixed(4)).join(' ') + ' cm /Seal Do Q\n';
    }
    object(id + 1, '<< /Length ' + draw.length + ' >>\nstream\n' + draw + 'endstream');
    offsets[id + 2] = offset;
    write((id + 2) + ' 0 obj\n<< /Type /XObject /Subtype /Image /Width ' + width * imageScale +
      ' /Height ' + height * imageScale + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter ' + imageFilter + ' /Length ' +
      image.length + ' >>\nstream\n');
    write(image);
    write('\nendstream\nendobj\n');
  });
  // Preserve the seal's own pixel grid even on JPEG fallback pages.
  if (seal) {
    offsets[sealId] = offset;
    write(sealId + ' 0 obj\n<< /Type /XObject /Subtype /Image /Width ' + seal.width +
      ' /Height ' + seal.height + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Interpolate true' +
      (lossless ? ' /Filter /FlateDecode' : '') + ' /Length ' + seal.bytes.length + ' >>\nstream\n');
    write(seal.bytes);
    write('\nendstream\nendobj\n');
  }
  const start = offset;
  write('xref\n0 ' + offsets.length + '\n0000000000 65535 f \n');
  offsets.slice(1).forEach(n => write(String(n).padStart(10, '0') + ' 00000 n \n'));
  write('trailer\n<< /Size ' + offsets.length + ' /Root 1 0 R >>\nstartxref\n' + start + '\n%%EOF');
  return new Blob(chunks, {type: 'application/pdf'});
};
