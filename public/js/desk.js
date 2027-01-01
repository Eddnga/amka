// The store desk: who, what, sign, save. The server checks everything again.
(() => {
  const $ = id => document.getElementById(id), root = $('desk'), D = JSON.parse($('deskdata').textContent);
  let mode = 'out', who = null, lines = [], signed = false, first = +root.dataset.start;
  const n = v => String(Math.round(v * 100) / 100);
  const el = (tag, props = {}, ...kids) => { const e = Object.assign(document.createElement(tag), props); e.append(...kids); return e; };
  const has = (s, q) => String(s || '').toLowerCase().includes(q);
  const pick = (title, sub, go, off) => {
    const b = el('button', { type: 'button', disabled: !!off, onclick: go }, el('b', { textContent: title }), el('span', { textContent: sub }));
    return b;
  };

  function people() {
    const q = $('find').value.trim().toLowerCase(), box = $('people');
    box.replaceChildren();
    if (mode === 'out') {
      D.people.filter(p => has(p.name, q)).slice(0, 8).forEach(p => box.append(pick(p.name, 'Team', () => choose({ person: p.id, name: p.name }))));
      const typed = $('find').value.trim();
      if (typed) box.append(pick(`“${typed}”`, 'No sign-in, log by name', () => choose({ name: typed })));
    } else {
      const seen = new Map();
      D.out.forEach(o => { const s = seen.get(o.holder) || { ...o, count: 0, lates: 0 }; s.count++; s.lates += o.late ? 1 : 0; seen.set(o.holder, s); });
      const list = [...seen.values()].filter(o => has(o.who, q));
      list.forEach(o => box.append(pick(o.who, `${o.count} out${o.lates ? `, ${o.lates} late` : ''}`, () => choose({ person: o.person, name: o.who, holder: o.holder }))));
      if (!list.length) box.append(el('p', { className: 'soft', textContent: 'Nobody has anything out that must come back.' }));
    }
  }

  function choose(p) {
    who = p;
    lines = mode === 'back' ? D.out.filter(o => o.holder === p.holder).map(o => ({ id: o.item, name: o.name, unit: o.unit, max: o.qty, qty: o.qty, note: `Has ${n(o.qty)} since ${o.since}${o.due ? `, due ${o.due}` : ''}` })) : [];
    if (first && mode === 'out') { const i = D.items.find(x => x.id === first); first = 0; if (i) add(i); }
    draw();
    if (mode === 'out') $('scan').focus();
  }

  function add(i) {
    const l = lines.find(x => x.id === i.id);
    if (l) l.qty = Math.min(l.max, l.qty + 1);
    else if (i.qty > 0) lines.push({ id: i.id, name: i.name, unit: i.unit, max: i.qty, qty: Math.min(1, i.qty), back: i.back, due: '', note: `${n(i.qty)} ${i.unit} in the store${i.back ? ', must come back' : ''}` });
    $('scan').value = '';
    draw();
  }

  const matches = () => { const q = $('scan').value.trim().toLowerCase(); return q ? D.items.filter(i => has(i.name, q) || has(i.code, q)).slice(0, 8) : []; };
  function found() {
    const list = matches(), box = $('found');
    box.replaceChildren(...list.map(i => pick(i.name, i.qty > 0 ? `${n(i.qty)} ${i.unit}${i.where ? `, ${i.where}` : ''}` : 'None left', () => { add(i); $('scan').focus(); }, i.qty <= 0)));
    if (!list.length && $('scan').value.trim()) box.append(el('p', { className: 'soft', textContent: 'No item matches.' }));
  }

  function draw() {
    const out = mode === 'out';
    root.querySelectorAll('[data-mode]').forEach(b => b.setAttribute('aria-pressed', b.dataset.mode === mode));
    $('whoh').textContent = out ? 'Who is taking it?' : 'Who is bringing it back?';
    $('whath').textContent = out ? 'What are they taking?' : 'What are they bringing back?';
    $('picked').hidden = !who; $('picker').hidden = !!who; $('what').hidden = !who;
    $('phonebox').hidden = !(who && !who.person && out); $('scanbox').hidden = !out;
    if (who) $('picked').firstElementChild.textContent = who.name; else people();
    found();
    $('lines').replaceChildren(...lines.map(l => {
      const box = el('input', { type: 'number', step: 'any', min: 0, max: l.max, value: n(l.qty), inputMode: 'decimal', oninput: e => { l.qty = +e.target.value || 0; ready(); } });
      box.setAttribute('aria-label', `How many ${l.name}`);
      const step = (by, t, label) => { const b = el('button', { type: 'button', textContent: t, onclick: () => { l.qty = Math.max(0, Math.min(l.max, l.qty + by)); box.value = n(l.qty); ready(); } }); b.setAttribute('aria-label', `${label} ${l.name}`); return b; };
      const row = el('div', { className: 'dline' }, el('div', {}, el('b', { textContent: l.name }), el('span', { textContent: l.note })), el('div', { className: 'count' }, step(-1, '−', 'One less'), box, step(1, '+', 'One more')));
      if (out) row.lastChild.append(el('button', { type: 'button', textContent: 'Remove', className: 'link', onclick: () => { lines = lines.filter(x => x !== l); draw(); } }));
      if (l.back) {
        const d = el('input', { type: 'date', value: l.due, onchange: e => { l.due = e.target.value; } });
        row.append(el('label', { className: 'due' }, 'Due back', d));
      }
      return row;
    }));
    ready();
  }

  function ready() {
    const show = !!who && lines.some(l => l.qty > 0), was = $('sign').hidden;
    $('sign').hidden = !show;
    $('oops').hidden = true;
    if (!show) return;
    $('signer').textContent = `${who.name} signs here`;
    $('save').textContent = mode === 'out' ? `Save: ${who.name} takes these` : `Save: ${who.name} returned these`;
    if (was) setPad();
  }

  const pad = $('pad'), ctx = pad.getContext('2d');
  let down = false;
  function setPad() {
    // Fixed at 2x at most, so the picture stays small
    const r = Math.min(2, devicePixelRatio || 1);
    pad.width = pad.offsetWidth * r; pad.height = pad.offsetHeight * r;
    ctx.scale(r, r); ctx.lineWidth = 2.4; ctx.lineCap = ctx.lineJoin = 'round'; ctx.strokeStyle = '#2a143a'; signed = false;
  }
  const at = e => { const b = pad.getBoundingClientRect(); return [e.clientX - b.left, e.clientY - b.top]; };
  pad.addEventListener('pointerdown', e => { e.preventDefault(); down = true; pad.setPointerCapture(e.pointerId); ctx.beginPath(); ctx.moveTo(...at(e)); });
  pad.addEventListener('pointermove', e => { if (!down) return; ctx.lineTo(...at(e)); ctx.stroke(); signed = true; });
  ['pointerup', 'pointercancel'].forEach(t => pad.addEventListener(t, () => { down = false; }));
  $('wipe').onclick = setPad;

  root.querySelectorAll('[data-mode]').forEach(b => b.onclick = () => { mode = b.dataset.mode; who = null; lines = []; $('find').value = ''; draw(); });
  $('change').onclick = () => { who = null; lines = []; $('find').value = ''; draw(); $('find').focus(); };
  $('find').oninput = people;
  $('scan').oninput = found;
  // A scanner types the code and presses Enter
  $('scan').onkeydown = e => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const q = e.target.value.trim().toLowerCase(), list = matches();
    const i = D.items.find(x => String(x.code || '').toLowerCase() === q && q) || (list.length === 1 ? list[0] : null);
    if (i) add(i);
  };

  $('save').onclick = async () => {
    const b = $('save'); b.disabled = true; $('oops').hidden = true;
    const fail = m => { $('oops').textContent = m; $('oops').hidden = false; b.disabled = false; };
    try {
      const r = await fetch(root.dataset.url, {
        method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        body: JSON.stringify({ direction: mode, person_id: who.person || null, name: who.name, phone: $('phone').value, note: $('note').value, signature: signed ? pad.toDataURL('image/png') : null,
          lines: lines.filter(l => l.qty > 0).map(l => ({ id: l.id, qty: l.qty, due: l.due || null })) }),
      });
      const j = await r.json().catch(() => ({}));
      if (r.ok && j.go) return location.assign(j.go);
      fail(r.status === 419 ? 'You were signed out. Refresh the page and sign in again.' : Object.values(j.errors || {})[0]?.[0] || j.message || 'It was not saved. Try again.');
    } catch { fail('No connection. Nothing was saved. Try again.'); }
  };
  draw();
})();
