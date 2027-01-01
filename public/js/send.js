// Send a form from the store desk or the POS and read the answer.
// A PHP warning printed around the answer must never make a saved thing look unsaved,
// and when something does go wrong the person sees the real reason.
window.send = async (url, body) => {
  let r, text;
  url = new URL(url, location).pathname; // always the address this page was opened on
  try {
    r = await fetch(url, { method: 'POST', credentials: 'same-origin', headers: { ...(body instanceof FormData ? {} : { 'Content-Type': 'application/json' }), Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: body instanceof FormData ? body : JSON.stringify(body) });
    text = await r.text();
  } catch { throw new Error('The system could not be reached. Check that it is running, then press the button again. It will not be counted twice.'); }
  let d = null;
  for (let i = text.indexOf('{"'); i >= 0 && !d; i = text.indexOf('{"', i + 1)) {
    try { d = JSON.parse(text.slice(i, text.lastIndexOf('}') + 1)); } catch {}
  }
  if (r.ok && d) return d;
  if (r.status === 419 || r.status === 401) throw new Error('You were signed out. Refresh the page and sign in again.');
  if (r.status === 413) throw new Error('That is too big for this server. Send fewer or smaller files.');
  const why = Object.values(d?.errors || {})[0]?.[0] || d?.message;
  if (why) throw new Error(r.status >= 500 ? `The system had a problem (code ${r.status}): ${String(why).slice(0, 300)}` : why);
  const words = new DOMParser().parseFromString(text, 'text/html').body.textContent.replace(/\s+/g, ' ').trim().slice(0, 200);
  throw new Error(`The system gave an answer that could not be read (code ${r.status})${words ? ': ' + words : '.'}`);
};
window.onceToken = () => Array.from(crypto.getRandomValues(new Uint8Array(20)), b => b.toString(16).padStart(2, '0')).join('');

// Phone photos are made smaller before sending, so they never hit the server's limit. Returns the file to send, or says why not.
window.mb = b => Math.round(b / 104857.6) / 10 + ' MB';
window.fit = async file => {
  const LIMIT = +document.body.dataset.file || 2097152;
  let out = file;
  if (/^image\/(jpeg|png|webp)$/.test(file.type) && file.size > Math.min(900e3, LIMIT)) {
    try {
      const img = await createImageBitmap(file, { imageOrientation: 'from-image' });
      for (const [side, q] of [[2200, .82], [1700, .75], [1300, .7]]) {
        const k = Math.min(1, side / Math.max(img.width, img.height)), c = document.createElement('canvas');
        c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
        const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height);
        const b = await new Promise(r => c.toBlob(r, 'image/jpeg', q));
        if (b && b.size < LIMIT * .95) { out = new File([b], 'photo.jpg', { type: 'image/jpeg' }); break; }
      }
    } catch {}
  }
  if (out.size > LIMIT) throw new Error(`${file.name} is ${mb(out.size)}. This server takes files up to ${mb(LIMIT)}.`);
  return out;
};
// The whole form, photos made smaller, checked against what the server takes at once
window.pack = async form => {
  const d = new FormData(), ALL = +document.body.dataset.all || 8388608;
  let size = 0;
  for (const [k, v] of new FormData(form)) {
    if (v instanceof File) { if (!v.size) continue; const f = await fit(v); d.append(k, f); size += f.size; } else { d.append(k, v); size += v.length; }
  }
  if (size > ALL * .97) throw new Error(`The files together are ${mb(size)}. This server takes ${mb(ALL)} at once. Save with fewer, then add the rest after.`);
  return d;
};
