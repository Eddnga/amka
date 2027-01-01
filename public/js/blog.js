// Writing a blog post with Summernote. It is loaded only when the pop-up opens, from this site (no internet needed).
window.pops = window.pops || {};
window.pops.blog = async box => {
  const f = box.querySelector('form'), kit = f.dataset.kit, oops = f.querySelector('.oops');
  const say = m => { oops.textContent = m; oops.hidden = !m; if (m) oops.scrollIntoView({ block: 'nearest' }); };
  const load = (tag, x) => new Promise((ok, no) => { const e = Object.assign(document.createElement(tag), x, { onload: ok, onerror: no }); document.head.append(e); });
  try {
    if (!window.jQuery?.fn.summernote) {
      if (!window.jQuery) await load('script', { src: kit + '/jquery.min.js' });
      await Promise.all([load('link', { rel: 'stylesheet', href: kit + '/summernote-lite.min.css' }), load('script', { src: kit + '/summernote-lite.min.js' })]);
    }
  } catch { say('The writing tools did not load. Refresh the page.'); return; }
  if (!box.isConnected) return;      // closed while it was loading
  const $ = window.jQuery, ed = $(box.querySelector('#body'));

  async function pictures(files) {
    say('');
    for (const file of files) {
      try {
        if (!/^image\/(jpeg|png|webp|gif)$/.test(file.type)) throw new Error(`${file.name} cannot be used. Use a JPG or PNG photo.`);
        const d = new FormData(); d.append('photo', await fit(file));
        const { url } = await send(f.dataset.photo, d);
        ed.summernote('insertImage', url, img => img.attr('alt', ''));
      } catch (e) { say(e.message); }
    }
  }

  ed.summernote({
    minHeight: 260, maxHeight: Math.max(300, innerHeight * .55), container: document.getElementById('pop'), dialogsInBody: false, disableDragAndDrop: false, codeviewFilter: true, codeviewIframeFilter: true,
    placeholder: 'Write here',
    styleTags: ['p', 'h2', 'h3', 'blockquote'],
    toolbar: [['style', ['style']], ['font', ['bold', 'italic', 'underline', 'clear']], ['para', ['ul', 'ol', 'paragraph']], ['insert', ['link', 'picture', 'video', 'table', 'hr']], ['history', ['undo', 'redo']]],
    popover: { image: [['size', ['resizeFull', 'resizeHalf', 'resizeQuarter']], ['remove', ['removeMedia']]], link: [['link', ['linkDialogShow', 'unlink']]], table: [['add', ['addRowDown', 'addRowUp', 'addColLeft', 'addColRight']], ['delete', ['deleteRow', 'deleteCol', 'deleteTable']]] },
    callbacks: { onImageUpload: pictures, onChange: html => { ed.val(html); box.dispatchEvent(new Event('input', { bubbles: true })); } },
  });
  box.querySelector('.note-editable').setAttribute('aria-labelledby', 'body-l');
};
