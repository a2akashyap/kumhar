/* Bardiya Samaj — admin panel behaviour (no dependencies) */
(function () {
  // Ask before destructive or significant actions: <form data-confirm="Delete this event?">
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  // Mobile sidebar
  var sidebar = document.querySelector('.sidebar');
  var menuBtn = document.querySelector('.menu-btn');
  if (sidebar && menuBtn) {
    menuBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = sidebar.classList.toggle('open');
      menuBtn.setAttribute('aria-expanded', open);
    });
    document.addEventListener('click', function (e) {
      if (sidebar.classList.contains('open') && !sidebar.contains(e.target)) {
        sidebar.classList.remove('open');
        menuBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  // Filters submit as soon as they change
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
  });

  // ---- Media library ----
  function el(tag, cls, text) {
    var n = document.createElement(tag);
    if (cls) n.className = cls;
    if (text !== undefined) n.textContent = text;
    return n;
  }

  // Show / hide the upload panel
  var uploadToggle = document.querySelector('[data-toggle-upload]');
  var uploadPanel = document.getElementById('upload-panel');
  if (uploadToggle && uploadPanel) {
    uploadToggle.addEventListener('click', function () {
      uploadPanel.hidden = !uploadPanel.hidden;
      uploadToggle.setAttribute('aria-expanded', String(!uploadPanel.hidden));
    });
  }

  // Drag and drop / multiple upload with a progress bar per file
  var dz = document.querySelector('[data-dropzone]');
  if (dz) {
    var target = dz.querySelector('[data-drop-target]');
    var input = dz.querySelector('input[type=file]');
    var list = dz.querySelector('[data-upload-list]');
    var queue = [];
    var running = false;
    var failed = 0;

    ['dragenter', 'dragover'].forEach(function (t) {
      target.addEventListener(t, function (e) { e.preventDefault(); target.classList.add('over'); });
    });
    ['dragleave', 'drop'].forEach(function (t) {
      target.addEventListener(t, function (e) { e.preventDefault(); target.classList.remove('over'); });
    });
    target.addEventListener('drop', function (e) { addFiles(e.dataTransfer.files); });
    input.addEventListener('change', function () { addFiles(input.files); input.value = ''; });

    function addFiles(files) {
      Array.prototype.forEach.call(files, function (file) {
        var li = el('li');
        var name = el('span', 'name', file.name);
        var bar = el('progress'); bar.max = 100; bar.value = 0;
        var msg = el('span', 'msg muted', 'Waiting…');
        li.appendChild(name); li.appendChild(bar); li.appendChild(msg);
        list.appendChild(li);
        queue.push({ file: file, bar: bar, msg: msg });
      });
      if (!running) next();
    }

    function finish() {
      running = false;
      if (failed === 0) { window.location.reload(); return; }
      var done = el('li'); done.appendChild(el('span', 'msg', 'Some files could not be uploaded. The others were saved.'));
      var btn = el('button', 'btn btn-outline btn-sm', 'Refresh library'); btn.type = 'button';
      btn.addEventListener('click', function () { window.location.reload(); });
      done.appendChild(btn); list.appendChild(done);
    }

    function next() {
      var job = queue.shift();
      if (!job) { finish(); return; }
      running = true;
      job.msg.textContent = 'Uploading…';
      var data = new FormData();
      data.append('files[]', job.file);
      var xhr = new XMLHttpRequest();
      xhr.open('POST', dz.getAttribute('data-url'));
      xhr.setRequestHeader('Accept', 'application/json');
      xhr.setRequestHeader('X-CSRF-TOKEN', dz.getAttribute('data-token'));
      xhr.upload.addEventListener('progress', function (e) { if (e.lengthComputable) job.bar.value = (e.loaded / e.total) * 100; });
      xhr.addEventListener('load', function () {
        if (xhr.status >= 200 && xhr.status < 300) {
          job.bar.value = 100; job.msg.textContent = 'Uploaded'; job.msg.className = 'msg ok';
        } else {
          failed++;
          var text = 'Upload failed.';
          try {
            var body = JSON.parse(xhr.responseText);
            text = (body.errors && Object.values(body.errors)[0][0]) || body.message || text;
          } catch (err) { if (xhr.status === 413) text = 'The file is larger than the server allows.'; }
          job.msg.textContent = text; job.msg.className = 'msg fail';
        }
        next();
      });
      xhr.addEventListener('error', function () {
        failed++; job.msg.textContent = 'Upload failed. Check your connection.'; job.msg.className = 'msg fail'; next();
      });
      xhr.send(data);
    }
  }

  // Bulk select
  var selectAll = document.querySelector('[data-select-all]');
  var items = document.querySelectorAll('[data-select-item]');
  var bulkBtn = document.querySelector('[data-bulk-delete]');
  var countEl = document.querySelector('[data-selected-count]');
  function syncSelection() {
    var n = document.querySelectorAll('[data-select-item]:checked').length;
    if (bulkBtn) bulkBtn.disabled = n === 0;
    if (countEl) countEl.textContent = n ? n + ' selected' : '';
    if (selectAll) selectAll.checked = n > 0 && n === items.length;
  }
  if (selectAll) selectAll.addEventListener('change', function () {
    items.forEach(function (i) { i.checked = selectAll.checked; });
    syncSelection();
  });
  items.forEach(function (i) { i.addEventListener('change', syncSelection); });

  // Copy a file URL
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-copy]');
    if (!btn) return;
    var url = btn.getAttribute('data-copy');
    var label = btn.textContent;
    function done(ok) { btn.textContent = ok ? 'Copied!' : 'Copy failed'; setTimeout(function () { btn.textContent = label; }, 1500); }
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(url).then(function () { done(true); }, function () { done(false); });
    else {
      var t = el('textarea'); t.value = url; document.body.appendChild(t); t.select();
      var ok = false; try { ok = document.execCommand('copy'); } catch (err) { /* ignore */ }
      t.remove(); done(ok);
    }
  });

  // Photo fields: the photo is chosen from (or uploaded to) the media library, WordPress style.
  function previewUrl(v) {
    v = (v || '').trim();
    if (!v) return '';
    return /^(https?:)?\/\//.test(v) || v.charAt(0) === '/' ? v : 'https://images.unsplash.com/photo-' + v + '?auto=format&fit=crop&w=320&q=60';
  }

  function setPhoto(field, value) {
    var input = field.querySelector('input[type=hidden]');
    var preview = field.querySelector('.preview');
    var status = field.querySelector('[data-image-status]');
    var remove = field.querySelector('[data-image-remove]');
    input.value = value || '';
    if (value) preview.src = previewUrl(value); else preview.removeAttribute('src');
    if (status) status.textContent = value ? 'Photo selected. Save the form to keep the change.' : 'No photo selected.';
    if (remove) remove.disabled = !value;
  }

  document.querySelectorAll('[data-image-field]').forEach(function (field) {
    var pick = field.querySelector('[data-media-picker]');
    var remove = field.querySelector('[data-image-remove]');
    if (pick) pick.addEventListener('click', function () { openPicker(field, pick); });
    if (remove) remove.addEventListener('click', function () { setPhoto(field, ''); });
  });

  function openPicker(field, trigger) {
    if (typeof HTMLDialogElement === 'undefined') return;
    var url = trigger.getAttribute('data-media-picker');
    var uploadUrl = trigger.getAttribute('data-upload-url');
    var token = trigger.getAttribute('data-token');

    var dlg = el('dialog', 'picker');
    dlg.setAttribute('aria-labelledby', 'picker-title');
    var head = el('div', 'picker-head');
    var title = el('h2', '', 'Choose an image'); title.id = 'picker-title';
    var search = el('input'); search.type = 'search'; search.placeholder = 'Search images…'; search.setAttribute('aria-label', 'Search images');
    var fileInput = el('input'); fileInput.type = 'file'; fileInput.accept = 'image/jpeg,image/png,image/gif,image/webp'; fileInput.className = 'sr-only';
    fileInput.setAttribute('aria-label', 'Upload an image');
    var uploadBtn = el('button', 'btn btn-primary', 'Upload new image'); uploadBtn.type = 'button';
    head.appendChild(title); head.appendChild(search); head.appendChild(uploadBtn); head.appendChild(fileInput);

    var body = el('div', 'picker-body');
    var note = el('p', 'picker-note', 'Drag an image here to upload it, or pick one below.');
    var grid = el('ul', 'media-grid');
    body.appendChild(note); body.appendChild(grid);
    var foot = el('div', 'picker-foot');
    var info = el('span', 'muted'); info.setAttribute('aria-live', 'polite');
    var more = el('button', 'btn btn-outline btn-sm', 'Load more'); more.type = 'button'; more.hidden = true;
    var close = el('button', 'btn btn-ghost', 'Cancel'); close.type = 'button';
    foot.appendChild(info); foot.appendChild(more); foot.appendChild(close);
    dlg.appendChild(head); dlg.appendChild(body); dlg.appendChild(foot);
    document.body.appendChild(dlg);

    var nextUrl = null;
    var timer = null;
    function load(u, reset) {
      if (reset) grid.textContent = '';
      fetch(u, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error(); return r.json(); })
        .then(function (res) {
          res.data.forEach(function (m) {
            var li = el('li');
            var b = el('button', 'picker-item'); b.type = 'button';
            var img = el('img', 'media-thumb'); img.src = m.url; img.alt = m.alt || ''; img.loading = 'lazy';
            b.appendChild(img); b.appendChild(el('span', '', m.title));
            b.addEventListener('click', function () { choose(m); });
            li.appendChild(b); grid.appendChild(li);
          });
          nextUrl = res.next; more.hidden = !nextUrl;
          info.textContent = res.total ? res.total + ' image' + (res.total === 1 ? '' : 's') : 'No images yet. Upload one to get started.';
        })
        .catch(function () { info.textContent = 'Could not load the media library.'; });
    }
    function query() { return url + '?picker=1&q=' + encodeURIComponent(search.value.trim()); }
    function choose(m) { setPhoto(field, m.url); dlg.close(); }

    function upload(file) {
      if (!file) return;
      if (!/^image\/(jpeg|png|gif|webp)$/.test(file.type)) { info.textContent = 'Only JPG, PNG, GIF and WebP images can be used as a photo.'; return; }
      info.textContent = 'Uploading ' + file.name + '…';
      uploadBtn.disabled = true;
      var data = new FormData();
      data.append('files[]', file);
      var xhr = new XMLHttpRequest();
      xhr.open('POST', uploadUrl);
      xhr.setRequestHeader('Accept', 'application/json');
      xhr.setRequestHeader('X-CSRF-TOKEN', token);
      xhr.upload.addEventListener('progress', function (e) {
        if (e.lengthComputable) info.textContent = 'Uploading ' + file.name + '… ' + Math.round(e.loaded / e.total * 100) + '%';
      });
      xhr.addEventListener('load', function () {
        uploadBtn.disabled = false;
        if (xhr.status >= 200 && xhr.status < 300) {
          try { choose(JSON.parse(xhr.responseText).data[0]); return; } catch (err) { /* fall through */ }
        }
        var text = 'Upload failed.';
        try { var r = JSON.parse(xhr.responseText); text = (r.errors && Object.values(r.errors)[0][0]) || r.message || text; }
        catch (err) { if (xhr.status === 413) text = 'The file is larger than the server allows.'; }
        info.textContent = text;
      });
      xhr.addEventListener('error', function () { uploadBtn.disabled = false; info.textContent = 'Upload failed. Check your connection.'; });
      xhr.send(data);
    }

    uploadBtn.addEventListener('click', function () { fileInput.click(); });
    fileInput.addEventListener('change', function () { upload(fileInput.files[0]); fileInput.value = ''; });
    ['dragenter', 'dragover'].forEach(function (t) { body.addEventListener(t, function (e) { e.preventDefault(); body.classList.add('over'); }); });
    ['dragleave', 'drop'].forEach(function (t) { body.addEventListener(t, function (e) { e.preventDefault(); body.classList.remove('over'); }); });
    body.addEventListener('drop', function (e) { upload(e.dataTransfer.files[0]); });

    search.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { load(query(), true); }, 250); });
    more.addEventListener('click', function () { if (nextUrl) load(nextUrl, false); });
    close.addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('close', function () { dlg.remove(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    dlg.showModal();
    load(query(), true);
  }

  // Auto-hide success messages
  var ok = document.querySelector('.alert-success[data-autohide]');
  if (ok) setTimeout(function () { ok.style.transition = 'opacity .4s'; ok.style.opacity = '0'; setTimeout(function () { ok.remove(); }, 450); }, 5000);
})();
