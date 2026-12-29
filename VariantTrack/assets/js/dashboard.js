
(() => {
  const {$, api, esc, url} = VTapp;
  const COL = {pathogene: '#E5484D', vus: '#F0B232', benin: '#17A673'};
  const DOM = ['#4FB6E8', '#0E7C86', '#9BD3E6', '#0B2A3C'];

  window.drawTrack = function (el, t, currentId) {
    const W = 900, H = 170, L = 20, R = 20, y = 105, h = 24, len = t.length, X = p => L + (W - L - R) * (p / len);
    let s = `<svg viewBox="0 0 ${W} ${H}" role="img" aria-label="Domaines de ${esc(t.gene)} et variants"><line x1="${L}" x2="${W - R}" y1="${y + h / 2}" y2="${y + h / 2}" stroke="#d3ecf5" stroke-width="3"/>`;
    t.domains.forEach((d, i) => {
      const x1 = X(d.debut), x2 = X(d.fin);
      s += `<g><rect x="${x1}" y="${y}" width="${Math.max(6, x2 - x1)}" height="${h}" rx="12" fill="${DOM[i % DOM.length]}"><title>${esc(d.nom)} (${d.debut}-${d.fin})</title></rect></g>`;
    });
    const placed = [];
    t.variants.forEach(v => {
      const x = X(v.pos); let lvl = 0; while (placed.some(p => Math.abs(p.x - x) < 14 && p.l === lvl)) lvl++; placed.push({x, l: lvl});
      const top = 60 - lvl * 26, cur = String(v.id) === String(currentId);
      s += `<a href="${url('variant.php?id=' + v.id)}"><line x1="${x}" x2="${x}" y1="${top + 8}" y2="${y}" stroke="#9ab" stroke-width="1.5"/><circle cx="${x}" cy="${top}" r="${cur ? 10 : 7}" fill="${COL[v.classification]}" stroke="${cur ? '#0B2A3C' : '#fff'}" stroke-width="${cur ? 3 : 2}"><title>${esc((v.hgvs || 'Variant') + ' · position ' + v.pos + ' · ' + v.patient)}</title></circle></a>`;
    });
    const ticks = 5; for (let i = 0; i <= ticks; i++) { const p = Math.round(len * i / ticks); s += `<text x="${X(p)}" y="${y + h + 22}" text-anchor="middle" font-size="12" fill="#5A7A8A">${p}</text>`; }
    s += '</svg>';
    const legend = '<p class="small muted" style="margin:6px 0 0"><span style="color:#E5484D">●</span> Pathogène &nbsp;<span style="color:#F0B232">●</span> VUS &nbsp;<span style="color:#17A673">●</span> Bénin &nbsp;· ' + esc(t.domains.map(d => d.nom).join(' · ') || 'Aucun domaine renseigné pour ce gène') + (t.unplaced ? ` · ${t.unplaced} variant(s) sans position protéique` : '') + '</p>';
    el.innerHTML = s + legend;
  };
  const sel = $('#geneSelect'), box = $('#track');
  if (!sel || !box) return;
  async function load() {
    $('#trackTitle').textContent = sel.value;
    try { const r = await api('api/stats.php?gene=' + encodeURIComponent(sel.value)); drawTrack(box, r.track); }
    catch (e) { box.innerHTML = '<p class="muted">' + esc(e.message) + '</p>'; }
  }
  sel.addEventListener('change', load);
  if (sel.options.length) { const pref = [...sel.options].find(o => o.value === 'EGFR'); if (pref) sel.value = 'EGFR'; load(); } else box.innerHTML = '<p class="muted">Aucun variant avec un gène renseigné.</p>';
})();
