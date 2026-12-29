
(() => {
  const {$, $$, api, toast, openModal, onSubmit, esc} = VTapp, form = $('#userForm'), meId = window.VT.meId; if (!form) return;
  const tmp = $('#tempPw');
  function fill(u) {
    form.reset(); tmp.hidden = true; form.id.value = u?.id || '';
    for (const k of ['prenom', 'nom', 'email', 'role', 'statut']) if (u && form[k]) form[k].value = u[k];
    form.email.disabled = !!u; $('#statutWrap').hidden = !u; $('#resetWrap').hidden = !u; $('#unlockWrap').hidden = !u; $('#btnDelUser').hidden = !u || +u.id === meId;
    $('#userModal h2').textContent = u ? 'Modifier ' + u.prenom + ' ' + u.nom : 'Inviter un utilisateur';
  }
  $('#btnInvite').addEventListener('click', () => { fill(null); openModal('userModal'); });
  $('#utable').addEventListener('click', e => { const b = e.target.closest('.edit'); if (!b) return; fill(JSON.parse(b.closest('tr').dataset.user)); openModal('userModal'); });
  onSubmit(form, async d => {
    const body = {...d, reset_password: form.reset_password.checked ? 1 : 0, unlock: form.unlock.checked ? 1 : 0};
    const r = await api('api/users.php', {method: d.id ? 'PUT' : 'POST', body});
    if (r.mot_de_passe_temporaire) { tmp.hidden = false; tmp.innerHTML = 'Mot de passe temporaire (affiché une seule fois) : <code>' + esc(r.mot_de_passe_temporaire) + '</code><br>Transmettez-le à l\'utilisateur, qui devra le changer dans « Mon profil ».'; toast('Opération réussie.'); $('button[type=submit]', form).hidden = true; }
    else { toast('Utilisateur enregistré.'); location.reload(); }
  });
  $('#userModal').addEventListener('close', () => { if (!tmp.hidden) location.reload(); });
  $('#btnDelUser').addEventListener('click', async () => {
    if (!confirm('Supprimer ce compte ? Les entrées d\'historique sont conservées.')) return;
    try { await api('api/users.php', {method: 'DELETE', body: {id: +form.id.value}}); toast('Compte supprimé.'); location.reload(); } catch (e) { VTapp.formErr(form, e.message); }
  });
})();
