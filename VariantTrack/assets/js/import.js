
(() => {
  const {$, api, esc, toast} = VTapp, form = $('#importForm'), drop = $('#drop'), file = $('#file');
  const show = () => { $('#fname').textContent = file.files[0] ? file.files[0].name + ' (' + Math.round(file.files[0].size / 1024) + ' Ko)' : ''; };
  drop.addEventListener('click', () => file.click());
  drop.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); file.click(); } });
  file.addEventListener('change', show);
  ['dragenter', 'dragover'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.add('over'); }));
  ['dragleave', 'drop'].forEach(ev => drop.addEventListener(ev, e => { e.preventDefault(); drop.classList.remove('over'); }));
  drop.addEventListener('drop', e => { if (e.dataTransfer.files.length) { file.files = e.dataTransfer.files; show(); } });
  form.addEventListener('submit', async ev => {
    ev.preventDefault(); const err = $('.form-err', form), res = $('#result'), btn = $('#btnImport'); err.textContent = ''; res.hidden = true;
    if (!file.files.length) { err.textContent = 'Sélectionnez un fichier VCF.'; return; }
    btn.disabled = true; btn.textContent = form.annoter.checked ? 'Import et annotation…' : 'Import…';
    try {
      const r = await api('api/import.php', {method: 'POST', form: new FormData(form)});
      res.hidden = false; res.className = 'alert ' + (r.importes ? 'a-ok' : 'a-warn');
      res.innerHTML = `<b>${r.importes} variant(s) importé(s)</b> dans ${esc(r.patient)} sur ${r.lignes} ligne(s) · ${r.doublons} doublon(s) ignoré(s) · ${r.erreurs} erreur(s)` + (r.annotes ? ` · ${r.annotes} annoté(s) via Ensembl` : '')
        + (r.erreur_annotation ? `<br>Annotation indisponible : ${esc(r.erreur_annotation)}` : '') + (r.messages_erreur.length ? '<ul>' + r.messages_erreur.map(m => '<li>' + esc(m) + '</li>').join('') + '</ul>' : '')
        + `<br><a href="${VTapp.url('variants.php?patient_id=' + form.patient_id.value)}">Voir les variants du dossier</a>`;
      toast('Import terminé.');
    } catch (e) {
      err.textContent = e.message; if (e.data?.errors?.length) err.innerHTML = esc(e.message) + '<br>' + e.data.errors.map(esc).join('<br>');
    }
    btn.disabled = false; btn.textContent = 'Importer';
  });
})();
