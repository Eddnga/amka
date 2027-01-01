// Receiving goods, with their papers
window.pops = window.pops || {};
window.pops.deliver = root => {
  const $ = id => root.querySelector('#' + id), f = $('deliver');
  const token = onceToken(), ALL = +document.body.dataset.all;

  async function paper(box) {
    const g = n => box.querySelector(`[data-n=${n}]`), file = g('file').files[0];
    if (!file) return { kind: g('kind').value, number: g('number').value.trim(), file: null };
    if (!/^image\/(jpeg|png|webp)$|^application\/pdf$/.test(file.type)) throw new Error(`${file.name} cannot be used. Papers must be photos (JPG, PNG) or PDF files.`);
    return { kind: g('kind').value, number: g('number').value.trim(), file: await fit(file) };
  }

  async function go(build) {
    const b = $('save'), was = b.textContent;
    b.disabled = true; b.textContent = 'Saving'; $('oops').hidden = true;
    try {
      const d = new FormData(); d.append('token', token);
      await build(d);
      let size = 0; for (const v of d.values()) size += v.size || 200;
      if (size > ALL * .97) throw new Error(`The papers together are ${mb(size)}. This server takes ${mb(ALL)} at once. Save with fewer, then add the rest after.`);
      const to = await send(f.action, d);
      popSaved(); location.assign(to.go);
    } catch (e) { $('oops').textContent = e.message; $('oops').hidden = false; b.disabled = false; b.textContent = was; }
  }

  const T = JSON.parse($('things').textContent), lines = [], has = (s, q) => String(s || '').toLowerCase().includes(q), n = v => String(Math.round(v * 100) / 100);
  const el = (tag, props = {}, ...kids) => { const e = Object.assign(document.createElement(tag), props); e.append(...kids); return e; };
  const matches = () => { const q = $('scan').value.trim().toLowerCase(); return q ? T.filter(t => has(t.name, q) || has(t.code, q)).slice(0, 8) : []; };
  function found() {
    const list = matches();
    $('found').replaceChildren(...list.map(t => el('button', { type: 'button', onclick: () => add(t) }, el('b', { textContent: t.name }), el('span', { textContent: `${t.what}, ${n(t.qty)} ${t.unit} now` }))));
    if (!list.length && $('scan').value.trim()) $('found').append(el('p', { className: 'soft', textContent: 'Nothing matches.' }));
  }
  function add(t) {
    $('scan').value = ''; found();
    let l = lines.find(x => x.key === t.key);
    if (!l) {
      l = { key: t.key, name: t.name };
      const need = t.what === 'Material';
      l.qty = el('input', { type: 'number', step: 'any', min: 0, inputMode: 'decimal' }); l.cost = el('input', { type: 'number', step: 'any', min: 0, inputMode: 'decimal' });
      const row = el('div', { className: 'dline' }, el('div', {}, el('b', { textContent: t.name }), el('span', { textContent: `${t.what}, ${n(t.qty)} ${t.unit} now` })),
        el('div', { className: 'got' }, el('label', {}, `How many (${t.unit})`, l.qty), el('label', {}, need ? 'Total paid (KSh)' : 'Total paid, optional', l.cost),
          el('button', { type: 'button', className: 'link', textContent: 'Remove', onclick: () => { lines.splice(lines.indexOf(l), 1); row.remove(); } })));
      lines.push(l); $('lines').append(row);
    }
    l.qty.focus();
  }
  $('scan').oninput = found;
  $('scan').onkeydown = e => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const q = e.target.value.trim().toLowerCase(), list = matches(), t = T.find(x => q && String(x.code || '').toLowerCase() === q) || (list.length === 1 ? list[0] : null);
    if (t) add(t);
  };
  const more = () => { const p = $('papert').content.firstElementChild.cloneNode(true); p.querySelector('.link').onclick = () => p.remove(); $('papers').append(p); return p; };
  $('more').onclick = () => { const p = more(); p.querySelector('select').value = $('papers').children.length > 1 ? 'invoice' : 'note'; p.querySelector('select').focus(); };
  more();
  // Enter in a number box must not send the delivery half filled in
  f.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });
  f.addEventListener('submit', e => { e.preventDefault(); go(async d => {
    if (!lines.length) throw new Error('Add what came in.');
    lines.forEach((l, i) => {
      if (!(+l.qty.value > 0)) { l.qty.focus(); throw new Error(`Say how many ${l.name} came in.`); }
      d.append(`lines[${i}][key]`, l.key); d.append(`lines[${i}][qty]`, l.qty.value); d.append(`lines[${i}][cost]`, l.cost.value);
    });
    ['supplier', 'received_on', 'note'].forEach(k => d.append(k, f.elements[k].value));
    let i = 0;
    for (const box of $('papers').children) {
      const p = await paper(box);
      if (!p.file && p.number) throw new Error(`Add the photo or PDF for ${p.number}, or clear its number.`);
      if (!p.file) continue;
      d.append(`papers[${i}][kind]`, p.kind); d.append(`papers[${i}][number]`, p.number); d.append(`papers[${i}][file]`, p.file); i++;
    }
  }); });
  const first = T.find(t => t.key === f.dataset.start);
  if (first) add(first);
};
