// Pop-ups: any button with data-open="id". Values can be filled in with data-fill='{"field":"value"}'.
document.addEventListener('click', e => {
  const o = e.target.closest('[data-open]');
  if (o) {
    const d = document.getElementById(o.dataset.open);
    if (o.dataset.action) d.querySelector('form').action = o.dataset.action;
    Object.entries(JSON.parse(o.dataset.fill || '{}')).forEach(([k, v]) => {
      const el = d.querySelector(`[name="${k}"]:not([type=hidden])`) || d.querySelector(`[name="${k}"]`);
      if (!el) { const t = d.querySelector(`[data-text="${k}"]`); if (t) t.textContent = v; return; }
      if (el.type === 'checkbox') el.checked = !!v; else el.value = v ?? '';
    });
    d.showModal();
  }
  const shut = e.target.closest('[data-close]') || (e.target.tagName === 'DIALOG' && e.target.id !== 'pop');
  if (shut) { const d = e.target.closest('dialog'); if (d && (d.id !== 'pop' || leave())) d.close(); }
  const pop = e.target.closest('[data-pop]');
  if (pop && !e.ctrlKey && !e.metaKey && !e.shiftKey) { e.preventDefault(); document.querySelector('.side')?.classList.remove('open'); openPop(pop.href); }
  if (e.target.closest('[data-menu]')) document.querySelector('.side').classList.toggle('open');
  else if (!e.target.closest('.side')) document.querySelector('.side')?.classList.remove('open');
  // Lines that can be added and removed (sizes, recipe)
  const add = e.target.closest('[data-add]');
  if (add) {
    const t = document.getElementById(add.dataset.add);
    const html = t.innerHTML.replaceAll('__i__', 'n' + Date.now());
    t.insertAdjacentHTML('beforebegin', html);
    t.previousElementSibling.querySelector('input,select').focus();
  }
  const rm = e.target.closest('[data-remove]');
  if (rm) rm.closest('.rowline').remove();
});
// Ask before anything that can't be undone, and never send the same form twice
document.addEventListener('submit', e => {
  const f = e.target;
  if ('send' in f.dataset) { e.preventDefault(); sendForm(f); return; }
  if (f.dataset.confirm && !confirm(f.dataset.confirm)) return e.preventDefault();
  if (f.method === 'post') {
    if (f.dataset.sent) return e.preventDefault();
    f.dataset.sent = 1;
  }
});
addEventListener('pageshow', () => document.querySelectorAll('form[data-sent]').forEach(f => delete f.dataset.sent));
document.querySelectorAll('dialog[data-open-now]').forEach(d => d.showModal());

// The pop-up for everything that is added: a link with data-pop opens its form here, over the page you are on
const popBox = document.getElementById('pop');
let typed = false;
window.pops = window.pops || {};
const leave = () => !typed || confirm('Close without saving? What you typed will be lost.');
async function openPop(url, keep) {
  if (!keep && popBox.open && !leave()) return;
  const u = new URL(url, location);
  try {
    const r = await fetch(u.pathname + u.search, { headers: { 'X-Pop': '1' }, credentials: 'same-origin' });
    if (!r.ok || r.redirected) throw 0;
    popBox.innerHTML = await r.text();
  } catch { popBox.innerHTML = '<div class="popin"><div class="head"><h2 id="pop-t">This could not be opened</h2></div><div class="body"><p>Check that the system is running and that you are signed in, then refresh the page.</p><div><button type="button" class="btn" data-close>Close</button></div></div></div>'; }
  typed = false;
  const box = popBox.firstElementChild;
  popBox.classList.toggle('big', box.classList.contains('big'));
  if (!popBox.open) popBox.showModal();
  popBox.scrollTop = 0;
  window.pops[box.dataset.startWith]?.(box);
}
window.openPop = openPop;
window.popSaved = () => { typed = false; };
popBox.addEventListener('input', () => { typed = true; });
popBox.addEventListener('cancel', e => { if (e.target === popBox && !leave()) e.preventDefault(); });
// Something was saved while it was open: show the page behind it fresh
popBox.addEventListener('close', () => { if (popBox.dataset.fresh) location.reload(); popBox.innerHTML = ''; typed = false; });
if (document.body.dataset.popNow) openPop(document.body.dataset.popNow);

// Forms with data-send stay open when something is wrong, so nothing typed is lost
async function sendForm(f) {
  const b = f.querySelector('[data-save]'), oops = f.querySelector('.oops'), was = b.textContent;
  f.dataset.token ||= onceToken();
  b.disabled = true; b.textContent = 'Saving'; oops.hidden = true;
  try {
    const d = await pack(f); d.append('token', f.dataset.token);
    const to = await send(f.action, d);
    popSaved(); location.assign(to.go);
  } catch (e) { oops.textContent = e.message; oops.hidden = false; oops.scrollIntoView({ block: 'nearest' }); b.disabled = false; b.textContent = was; }
}

// On a phone the tabs slide sideways: show the one that is open
document.querySelectorAll('.tabs [aria-current]').forEach(a => { const t = a.parentElement; t.scrollLeft = a.offsetLeft - t.offsetLeft - 16; });

// Sending a newsletter: a few people at a time for as long as this page is open
const sender = document.querySelector('[data-sending]');
if (sender) {
  const say = sender.querySelector('[data-say]'), bar = sender.querySelector('i'), again = sender.querySelector('button');
  const run = async () => {
    again.hidden = true;
    try {
      const d = await send(sender.dataset.sending, {});
      bar.style.width = (d.total ? (d.sent + d.failed) / d.total * 100 : 100) + '%';
      say.textContent = `${d.sent} of ${d.total} sent` + (d.failed ? `, ${d.failed} could not be reached` : '');
      if (d.done) return location.reload();
      if (d.pause) throw new Error(d.pause);
      setTimeout(run, 1500);
    } catch (e) { say.textContent = e.message; again.hidden = false; }
  };
  again.onclick = run;
  run();
}

// Giving out material: suggest the price and show what goes on the bill
document.querySelectorAll('[data-sums]').forEach(f => f.addEventListener('input', e => {
  const el = f.elements;
  if (!el.qty) return;
  if (e.target === el.material_id) el.price.value = el.material_id.selectedOptions[0].dataset.price || '';
  f.querySelector('[data-total]').textContent = 'KSh ' + Math.round((+el.qty.value || 0) * (+el.price.value || 0)).toLocaleString('en-KE');
}));
