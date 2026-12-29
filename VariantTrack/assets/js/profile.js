(() => {
  const {$, api, toast, onSubmit} = VTapp;
  onSubmit($('#profileForm'), async d => { await api('api/profile.php', {method: 'PUT', body: d}); toast('Profil mis à jour.'); setTimeout(() => location.reload(), 600); });
  onSubmit($('#pwForm'), async d => { await api('api/profile.php', {method: 'POST', body: d}); toast('Mot de passe modifié.'); $('#pwForm').reset(); });
})();
