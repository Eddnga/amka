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
  if (e.target.closest('[data-close]') || e.target.tagName === 'DIALOG') e.target.closest('dialog')?.close();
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
  if (f.dataset.confirm && !confirm(f.dataset.confirm)) return e.preventDefault();
  if (f.method === 'post') {
    if (f.dataset.sent) return e.preventDefault();
    f.dataset.sent = 1;
  }
});
addEventListener('pageshow', () => document.querySelectorAll('form[data-sent]').forEach(f => delete f.dataset.sent));
document.querySelectorAll('dialog[data-open-now]').forEach(d => d.showModal());
