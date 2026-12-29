
(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const CSRF = $('meta[name=csrf]')?.content || '', BASE = $('meta[name=base]')?.content || '';
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
  const CL = {pathogene: ['Pathogène', 'red'], vus: ['VUS', 'amber'], benin: ['Bénin', 'green']};
  const badge = c => CL[c] ? `<span class="badge b-${CL[c][1]}"><i></i>${CL[c][0]}</span>` : '<span class="muted">—</span>';
  const stars = n => `<span class="stars">${'★'.repeat(n)}<span>${'★'.repeat(4 - n)}</span></span>`;
  const url = p => BASE + '/' + p.replace(/^\//, '');
  const debounce = (fn, ms = 250) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

  async function api(path, {method = 'GET', body, form} = {}) {
    const opt = {method, headers: {'X-CSRF-Token': CSRF, 'Accept': 'application/json'}, credentials: 'same-origin'};
    if (form) opt.body = form;
    else if (body !== undefined) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    let res, data;
    try { res = await fetch(url(path), opt); } catch (e) { throw new Error('Serveur injoignable. Vérifiez qu\'Apache est démarré dans XAMPP.'); }
    try { data = await res.json(); } catch (e) { throw new Error('Réponse inattendue du serveur (HTTP ' + res.status + '). Consultez le journal d\'erreurs PHP.'); }
    if (res.status === 401) { location.href = url('login.php'); throw new Error(data.error); }
    if (!res.ok || data.ok === false) { const err = new Error(data.error || 'Erreur ' + res.status); err.data = data; throw err; }
    return data;
  }
  function toast(msg, type = 'ok') {
    const t = document.createElement('div'); t.className = 'toast ' + (type === 'err' ? 'err' : ''); t.textContent = msg;
    $('#toasts').appendChild(t); setTimeout(() => t.remove(), 4200);
  }
  const openModal = id => { const d = typeof id === 'string' ? document.getElementById(id) : id; d?.showModal(); return d; };
  const closeModal = d => (typeof d === 'string' ? document.getElementById(d) : d)?.close();
  const formErr = (f, m) => { const e = $('.form-err', f); if (e) e.textContent = m || ''; };
  const formData = f => Object.fromEntries(new FormData(f).entries());

  function onSubmit(form, handler) {
    form?.addEventListener('submit', async ev => {
      ev.preventDefault(); formErr(form, '');
      const btn = $('button[type=submit]', form); btn && (btn.disabled = true);
      try { await handler(formData(form)); } catch (e) { formErr(form, e.message); } finally { btn && (btn.disabled = false); }
    });
  }
  window.VTapp = {$, $$, api, toast, esc, badge, stars, url, debounce, openModal, closeModal, formErr, onSubmit, BASE};

  document.addEventListener('click', e => {
    const c = e.target.closest('[data-close]'); if (c) { closeModal(c.closest('dialog')); return; }
    if (e.target.matches('dialog.modal')) closeModal(e.target);
    const row = e.target.closest('tr.rowlink'); if (row && !e.target.closest('a,button,input,select')) location.href = row.dataset.href;
    const tab = e.target.closest('.tabs [data-tab]');
    if (tab) activateTab(tab.dataset.tab);
  });
  function activateTab(name) {
    $$('.tabs [data-tab]').forEach(b => { const on = b.dataset.tab === name; b.classList.toggle('on', on); b.setAttribute('aria-selected', on); });
    $$('[data-panel]').forEach(p => p.classList.toggle('on', p.dataset.panel === name));
    if (history.replaceState) history.replaceState(null, '', '#' + name);
    document.dispatchEvent(new CustomEvent('vt:tab', {detail: name}));
  }
  if ($('.tabs') && location.hash) { const n = location.hash.slice(1); if ($(`.tabs [data-tab="${n}"]`)) activateTab(n); }
  $$('.flash,.alert').forEach(a => setTimeout(() => a.style.display = 'none', 9000));
})();
