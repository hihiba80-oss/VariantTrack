<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_perm('report.view');
$patients = fetch_all('SELECT p.id, p.code, (SELECT COUNT(*) FROM variants v WHERE v.patient_id = p.id) n FROM patients p ORDER BY p.code');
$pid = (int) ($_GET['patient'] ?? ($patients[0]['id'] ?? 0));
$r = $pid ? report_data($pid) : null;
page_start('Rapports', 'reports');
?>
<div class="page-h noprint"><div><h1 class="h-serif">Rapports</h1><p class="muted">Générez un rapport scientifique par patient.</p></div>
  <div class="actions"><?php if ($r): ?><button class="btn ghost" onclick="window.print()" type="button">Imprimer</button>
  <button class="btn ghost" onclick="window.print()" type="button" title="Dans la fenêtre d'impression, choisissez « Enregistrer au format PDF »">Exporter PDF</button>
  <a class="btn" href="<?= url('api/reports.php?format=csv&patient_id=' . $pid) ?>">CSV</a><?php endif; ?></div></div>
<div class="report-layout">
  <aside class="card noprint"><h2 class="h-sm">Patient</h2><ul class="plist">
    <?php foreach ($patients as $p): ?><li><a href="?patient=<?= $p['id'] ?>" class="<?= $p['id'] === $pid ? 'on' : '' ?>"><b><?= e($p['code']) ?></b><small><?= (int) $p['n'] ?> variants</small></a></li><?php endforeach; ?></ul></aside>
  <?php if ($r): $p = $r['patient']; $c = $r['counts']; ?>
  <article class="card report" id="report">
    <header class="rep-h"><div><p class="kicker">Aperçu du rapport · <?= e($p['code']) ?></p><h2 class="h-serif">Rapport de variants génétiques</h2><p class="muted">Rapport du <?= date('d/m/Y') ?> · Établi par <?= e(full_name($u)) ?></p></div><div class="logo dark"><span>◈</span> <?= APP_NAME ?></div></header>
    <dl class="kv wide"><dt>Patient</dt><dd><?= e($p['prenom'] . ' ' . $p['nom']) ?> (<?= e($p['code']) ?>)</dd><dt>Naissance</dt><dd><?= e(fmt_date($p['date_naissance'])) ?></dd><dt>Indication</dt><dd><?= e($p['indication'] ?: '—') ?></dd><dt>Référence</dt><dd><?= ASSEMBLY ?></dd></dl>
    <div class="sumrow"><div class="stat"><small>Variants</small><b><?= $r['total'] ?></b></div><div class="stat red"><small>Pathogènes</small><b><?= $c['pathogene'] ?></b></div><div class="stat amber"><small>VUS</small><b><?= $c['vus'] ?></b></div><div class="stat green"><small>Bénins</small><b><?= $c['benin'] ?></b></div></div>
    <p><b>Synthèse :</b> <?= $c['pathogene'] ?> variant(s) pathogène(s), <?= $c['vus'] ?> VUS à réévaluer, <?= $c['benin'] ?> bénin(s).</p>
    <div class="tablewrap"><table class="tbl"><thead><tr><th>Gène</th><th>Position</th><th>Changement</th><th>HGVS</th><th>Fréq.</th><th>Classification</th><th>Dernier commentaire</th></tr></thead><tbody>
    <?php foreach ($r['variants'] as $v): ?><tr><td><b><?= e($v['gene'] ?: '—') ?></b></td><td>chr<?= e($v['chromosome']) ?>:<?= (int) $v['position'] ?></td><td><?= e($v['reference']) ?> → <?= e($v['alternative']) ?></td><td><?= e($v['hgvs'] ?: '—') ?></td><td><?= e(fmt_freq($v['frequence_allelique'])) ?></td><td><?= badge($v['classification']) ?></td><td class="small"><?= e($v['dernier_commentaire'] ?: '—') ?></td></tr>
    <?php endforeach; if (!$r['variants']): ?><tr><td colspan="7" class="muted center">Aucun variant pour ce patient.</td></tr><?php endif; ?></tbody></table></div>
    <p class="small muted disclaimer">Ces données servent d'aide à l'interprétation et ne remplacent pas une évaluation clinique selon les recommandations scientifiques en vigueur.</p>
  </article>
  <?php else: ?><article class="card"><p class="muted">Aucun patient. Créez un dossier pour générer un rapport.</p></article><?php endif; ?>
</div>
<?php page_end('reports');
