// The shop works without this file. With it: adding stays on the page, and hearts are remembered on this phone.
(() => {
  const toast = document.getElementById('toast'); let t;
  const say = (m, go) => { toast.querySelector('span').textContent = m; toast.querySelector('a').hidden = !go; toast.classList.add('on'); clearTimeout(t); t = setTimeout(() => toast.classList.remove('on'), 4500); };
  const count = (k, n) => document.querySelectorAll(`[data-count="${k}"]`).forEach(b => { b.textContent = n; b.hidden = !n; });
  document.addEventListener('submit', async e => {
    const f = e.target; if (!f.matches('[data-add]')) return;
    e.preventDefault(); const b = f.querySelector('button'); if (b.disabled) return; b.disabled = true;
    try {
      const r = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json' } });
      if (!r.ok) throw 0;
      const d = await r.json(); count('basket', d.count); say(d.message, d.added);
    } catch { b.disabled = false; f.submit(); return; }
    b.disabled = false;
  });
  const KEY = 'amka-saved'; let saved = [];
  try { saved = JSON.parse(localStorage.getItem(KEY)) || []; } catch {}
  const show = () => { count('saved', saved.length); document.querySelectorAll('.heart').forEach(h => h.setAttribute('aria-pressed', saved.includes(+h.dataset.id))); document.querySelectorAll('[data-saved]').forEach(a => a.href = a.dataset.saved + '?ids=' + saved.join(',')); };
  document.addEventListener('click', e => {
    const h = e.target.closest('.heart'); if (!h) return;
    const id = +h.dataset.id; saved = saved.includes(id) ? saved.filter(x => x !== id) : [...saved, id];
    try { localStorage.setItem(KEY, JSON.stringify(saved)); } catch {} show();
    say(saved.includes(id) ? 'Saved for later' : 'Removed from saved', false);
  });
  show();
  if (document.body.dataset.needsSaved) location.replace(document.querySelector('[data-saved]').href);
})();
