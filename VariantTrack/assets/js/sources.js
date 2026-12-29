(() => {
  const {$, $$, api, esc} = VTapp;
  $('#btnPing')?.addEventListener('click', async e => {
    const b = e.currentTarget; b.disabled = true; b.textContent = 'Test en cours…'; $$('.status').forEach(s => { s.className = 'status'; s.textContent = '…'; });
    try {
      const r = await api('api/ping.php');
      r.services.forEach(s => { const el = document.querySelector(`.status[data-svc="${s.name}"]`); if (!el) return; el.className = 'status ' + (s.ok ? 'ok' : 'ko'); el.textContent = s.ok ? `● Disponible (${s.ms} ms)` : `● Indisponible : ${s.error}`; });
    } catch (err) { $$('.status').forEach(s => { s.className = 'status ko'; s.textContent = err.message; }); }
    b.disabled = false; b.textContent = 'Tester la connexion';
  });
})();
