
(() => {
  const {$, $$, api, esc, badge, stars, url, debounce, toast, openModal, closeModal, onSubmit} = VTapp;
  const st = {q: $('#fq').value, classification: new URLSearchParams(location.search).get('classification') || '', patient_id: $('#fp').value, page: 1, sort: 'date', dir: 'desc'};
  async function load() {
    const p = new URLSearchParams({...st, per: 15});
    try {
      const r = await api('api/variants.php?' + p);
      const rows = r.items.map(v => `<tr class="rowlink" data-href="${url('variant.php?id=' + v.id)}"><td><b>${esc(v.gene || '—')}</b></td><td>chr${esc(v.chromosome)}:${v.position}</td><td>${esc(v.reference)}</td><td>${esc(v.alternative)}</td><td>${badge(v.classification)}</td><td>${stars(+v.niveau_revue)}</td><td>${esc(v.patient_code)}</td><td class="right"><a class="link" href="${url('variant.php?id=' + v.id)}">Consulter</a></td></tr>`).join('');
      $('#vbody').innerHTML = rows || '<tr><td colspan="8" class="muted center">Aucun variant pour ces critères.</td></tr>';
      $('#vcards').innerHTML = r.items.map(v => `<a class="vcard" href="${url('variant.php?id=' + v.id)}"><span><b>${esc(v.gene || '—')}</b><small>pos. ${v.position} · ${esc(v.patient_code)}</small></span>${badge(v.classification)}</a>`).join('');
      const c = r.counts; $$('#chips .chip').forEach(b => { const k = b.dataset.c || 'all'; $('b', b).textContent = c[k]; b.classList.toggle('on', b.dataset.c === st.classification); });
      $('#vinfo').textContent = `${r.total} variant(s) · page ${r.page}/${r.pages}`;
      let pg = ''; if (r.pages > 1) { for (let i = Math.max(1, r.page - 2); i <= Math.min(r.pages, r.page + 2); i++) pg += `<button class="pg ${i === r.page ? 'on' : ''}" data-p="${i}">${i}</button>`; if (r.page > 1) pg = `<button class="pg" data-p="${r.page - 1}">‹</button>` + pg; if (r.page < r.pages) pg += `<button class="pg" data-p="${r.page + 1}">›</button>`; }
      $('#vpager').innerHTML = pg;
      $$('.sort').forEach(b => { b.classList.toggle('on', b.dataset.s === st.sort); b.classList.remove('asc', 'desc'); if (b.dataset.s === st.sort) b.classList.add(st.dir); });
    } catch (e) { $('#vbody').innerHTML = `<tr><td colspan="8" class="center" style="color:var(--red)">${esc(e.message)}</td></tr>`; }
  }
  $('#fq').addEventListener('input', debounce(e => { st.q = e.target.value; st.page = 1; load(); }));
  $('#fp').addEventListener('change', e => { st.patient_id = e.target.value; st.page = 1; load(); });
  $('#chips').addEventListener('click', e => { const b = e.target.closest('.chip'); if (!b) return; st.classification = b.dataset.c; st.page = 1; load(); });
  $('#vpager').addEventListener('click', e => { const b = e.target.closest('[data-p]'); if (!b) return; st.page = +b.dataset.p; load(); scrollTo({top: 0, behavior: 'smooth'}); });
  $('#vtable thead').addEventListener('click', e => { const b = e.target.closest('.sort'); if (!b) return; st.dir = st.sort === b.dataset.s && st.dir === 'asc' ? 'desc' : 'asc'; st.sort = b.dataset.s; load(); });
  $('#btnNew')?.addEventListener('click', () => openModal('newModal'));
  onSubmit($('#newForm'), async d => {
    const r = await api('api/variants.php', {method: 'POST', body: d});
    toast('Variant créé.'); location.href = url('variant.php?id=' + r.id);
  });
  load();
})();
