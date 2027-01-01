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
