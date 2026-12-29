
(() => {
  const {$, api, toast, openModal, onSubmit, url} = VTapp, form = $('#patientForm'); if (!form) return;
  const setForm = p => { for (const k of ['id', 'prenom', 'nom', 'code', 'date_naissance', 'sexe', 'indication', 'notes']) if (form[k]) form[k].value = p?.[k] ?? (k === 'sexe' ? 'NS' : ''); };
  $('#btnNewPatient')?.addEventListener('click', () => { setForm(null); $('#patientModal h2').textContent = 'Nouveau patient'; openModal('patientModal'); });
  $('#btnEditPatient')?.addEventListener('click', e => { setForm(JSON.parse(e.currentTarget.dataset.patient)); openModal('patientModal'); });
  onSubmit(form, async d => {
    if (d.id) { await api('api/patients.php', {method: 'PUT', body: d}); toast('Dossier mis à jour.'); location.reload(); }
    else { const r = await api('api/patients.php', {method: 'POST', body: d}); toast('Patient ' + r.code + ' créé.'); location.href = url('patient.php?id=' + r.id); }
  });
  $('#btnDelPatient')?.addEventListener('click', async e => {
    if (!confirm('Supprimer ce dossier ainsi que tous ses variants et leur historique ? Cette action est définitive.')) return;
    try { await api('api/patients.php', {method: 'DELETE', body: {id: +e.currentTarget.dataset.id}}); toast('Dossier supprimé.'); location.href = url('patients.php'); } catch (err) { toast(err.message, 'err'); }
  });
})();
