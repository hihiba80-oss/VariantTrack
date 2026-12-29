
(() => {
  const {$, $$, api, esc, toast, openModal, closeModal, onSubmit, url} = VTapp, V = window.VT;
  const fmtN = n => n === null || n === undefined ? '—' : Number(n).toLocaleString('fr-FR', {maximumSignificantDigits: 4});
  onSubmit($('#classifyForm'), async d => { const r = await api('api/classify.php', {method: 'POST', body: {variant_id: V.variantId, classification: d.classification, commentaire: d.commentaire}}); toast(r.changed ? 'Classification mise à jour.' : 'Commentaire ajouté.'); location.hash = 'historique'; location.reload(); });
  onSubmit($('#editForm'), async d => { await api('api/variants.php', {method: 'PUT', body: {id: V.variantId, ...d}}); toast('Variant mis à jour.'); location.reload(); });
  $('#btnClassify')?.addEventListener('click', () => openModal('classifyModal'));
  $('#btnEdit')?.addEventListener('click', () => openModal('editModal'));
  $('#btnValidate')?.addEventListener('click', async () => { try { await api('api/variants.php', {method: 'PUT', body: {id: V.variantId, niveau_revue: 4}}); toast('Variant validé.'); location.reload(); } catch (e) { toast(e.message, 'err'); } });
  $('#btnDelete')?.addEventListener('click', async () => {
    if (!confirm('Supprimer définitivement ce variant et son historique ?')) return;
    try { await api('api/variants.php', {method: 'DELETE', body: {id: V.variantId}}); toast('Variant supprimé.'); location.href = url('variants.php'); } catch (e) { toast(e.message, 'err'); }
  });

  let lastAnn = null;
  function renderAnn(r) {
    const s = r.sources, out = [];
    const err = (n, m) => `<div class="ann"><h3>${n}</h3><p style="color:var(--red)">Indisponible : ${esc(m)}</p></div>`;
    const e = s.ensembl;
    if (e.ok && e.data) { const a = e.data; out.push(`<div class="ann"><h3>Ensembl VEP</h3><p><b>${esc(a.gene || 'Gène non trouvé')}</b> · ${esc(a.consequence || '—')} ${a.impact ? '(' + esc(a.impact) + ')' : ''}</p><p class="small">HGVS : ${esc(a.hgvsc || '—')} ${a.hgvsp ? '· ' + esc(a.hgvsp) : ''}${a.protein_start ? ' · résidu ' + a.protein_start : ''}${a.rsid ? ' · ' + esc(a.rsid) : ''}</p>${s.gene.ok ? `<p class="small muted">${esc(s.gene.data.description || '')} — ${esc(s.gene.data.biotype || '')}</p>` : ''}</div>`); }
    else out.push(e.ok ? `<div class="ann"><h3>Ensembl VEP</h3><p class="muted">Aucune annotation pour ce variant.</p></div>` : err('Ensembl VEP', e.error));
    const c = s.clinvar;
    if (c.ok) { const en = c.data.entries || []; out.push(`<div class="ann"><h3>ClinVar</h3>${en.length ? en.map(x => `<p><b>${esc(x.signification || '—')}</b> <span class="small muted">${esc(x.revue || '')}</span><br><span class="small">${esc(x.titre || '')}</span>${x.maladies.length ? '<br><span class="small muted">' + esc(x.maladies.join(', ')) + '</span>' : ''} <a class="small" target="_blank" rel="noopener" href="${esc(x.url)}">Ouvrir</a></p>`).join('') : '<p class="muted">Aucune entrée ClinVar à cette position.</p>'}${c.suggestion && document.querySelector('#btnClassify') ? `<p><button type="button" class="btn ghost small" id="btnApplyCv" data-c="${c.suggestion}">Utiliser « ${esc({pathogene: 'Pathogène', vus: 'VUS', benin: 'Bénin'}[c.suggestion])} » (ClinVar)</button></p>` : ''}</div>`); }
    else out.push(err('ClinVar', c.error));
    const g = s.gnomad;
    if (g.ok) out.push(`<div class="ann"><h3>gnomAD ${esc(g.data.dataset || '')}</h3>${g.data.found ? `<p><b>Fréquence : ${g.data.af !== null ? (g.data.af * 100).toPrecision(3) + ' %' : '—'}</b></p><p class="small muted">AC ${fmtN(g.data.ac)} / AN ${fmtN(g.data.an)} · ${fmtN(g.data.hom)} homozygote(s)</p>` : '<p class="muted">Variant absent de gnomAD (très rare ou non observé).</p>'}</div>`);
    else out.push(err('gnomAD', g.error));
    $('#annotBody').className = 'ann-grid'; $('#annotBody').innerHTML = out.join('') + (V && $('#btnAnnot').dataset.canApply === '1' ? '<p><button type="button" class="btn small" id="btnApply">Enregistrer ces annotations dans le variant</button></p>' : '');
  }
  $('#btnAnnot')?.addEventListener('click', async ev => {
    const b = ev.currentTarget; b.disabled = true; b.textContent = 'Interrogation…'; $('#annotBody').innerHTML = '<p class="muted">Appel d\'Ensembl, ClinVar et gnomAD…</p>';
    try { lastAnn = await api('api/annotate.php?variant_id=' + V.variantId); renderAnn(lastAnn); } catch (e) { $('#annotBody').innerHTML = `<p style="color:var(--red)">${esc(e.message)}</p>`; }
    b.disabled = false; b.textContent = 'Actualiser les annotations';
  });
  $('#annotBody')?.addEventListener('click', async ev => {
    if (ev.target.id === 'btnApply') {
      ev.target.disabled = true;
      try { await api('api/annotate.php', {method: 'POST', body: {variant_id: V.variantId}}); toast('Annotations enregistrées.'); location.reload(); } catch (e) { toast(e.message, 'err'); ev.target.disabled = false; }
    }
    if (ev.target.id === 'btnApplyCv') {
      openModal('classifyModal'); const f = $('#classifyForm'); f.querySelector(`input[value="${ev.target.dataset.c}"]`).checked = true;
      f.commentaire.value = 'Alignée sur l\'interprétation ClinVar : ' + (lastAnn.sources.clinvar.data.entries[0]?.signification || '') + '.';
    }
  });

  $('#btnSeq')?.addEventListener('click', async ev => {
    const b = ev.currentTarget; b.disabled = true; const box = $('#seqBody'); box.textContent = 'Chargement…';
    try {
      const r = await api(`api/sequence.php?chrom=${encodeURIComponent(V.chrom)}&pos=${V.pos}`); const d = r.sequence, i = d.index, q = d.seq;
      box.className = 'seq'; box.innerHTML = `…${esc(q.slice(0, i))}<span class="hit" title="Position ${V.pos}">${esc(q[i] || '?')}</span>${esc(q.slice(i + 1))}…<p class="small muted" style="letter-spacing:0;font-family:inherit;font-weight:500">chr${esc(V.chrom)}:${d.start}-${d.start + q.length - 1} · base de référence en surbrillance (${esc(q[i] || '?')}).</p>`;
    } catch (e) { box.className = 'seq small'; box.innerHTML = `<span style="color:var(--red)">${esc(e.message)}</span>`; }
    b.disabled = false;
  });

  document.addEventListener('vt:tab', async ev => {
    const el = $('#trackV'); if (ev.detail !== 'domaines' || !el || el.dataset.done) return; el.dataset.done = 1;
    try { const r = await api('api/stats.php?gene=' + encodeURIComponent(el.dataset.gene)); window.drawTrack(el, r.track, el.dataset.current); } catch (e) { el.textContent = e.message; }
  });
  if (location.hash === '#domaines') document.dispatchEvent(new CustomEvent('vt:tab', {detail: 'domaines'}));
})();
