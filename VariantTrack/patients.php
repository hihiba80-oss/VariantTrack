<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_perm('patient.view');
$qs = s($_GET['q'] ?? '', 60);
$like = '%' . $qs . '%';
$total = (int) fetch_val('SELECT COUNT(*) FROM patients WHERE code LIKE ? OR nom LIKE ? OR prenom LIKE ?', [$like, $like, $like]);
$pg = paginate($total, (int) ($_GET['page'] ?? 1), 12);
$rows = fetch_all("SELECT p.*, (SELECT COUNT(*) FROM variants v WHERE v.patient_id = p.id) nb,
   (SELECT COUNT(*) FROM variants v WHERE v.patient_id = p.id AND v.classification='pathogene') path,
   (SELECT COUNT(*) FROM variants v WHERE v.patient_id = p.id AND v.classification='vus') vus
   FROM patients p WHERE p.code LIKE ? OR p.nom LIKE ? OR p.prenom LIKE ? ORDER BY p.code LIMIT {$pg['per']} OFFSET {$pg['offset']}", [$like, $like, $like]);
$form = fn(string $pre = '') => '
<form id="patientForm" class="stack">
  <input type="hidden" name="id">
  <div class="grid2"><label class="f">Prénom<input name="prenom" required></label><label class="f">Nom<input name="nom" required></label></div>
  <div class="grid3"><label class="f">Code patient<input name="code" placeholder="Auto (PT-0001)"></label><label class="f">Date de naissance<input type="date" name="date_naissance" max="' . date('Y-m-d') . '" required></label>
    <label class="f">Sexe<select name="sexe"><option value="NS">Non précisé</option><option value="F">Féminin</option><option value="M">Masculin</option></select></label></div>
  <label class="f">Indication clinique<input name="indication" maxlength="255"></label>
  <label class="f">Notes<textarea name="notes" rows="3"></textarea></label>
  <p class="form-err" role="alert"></p>
  <div class="modal-actions"><button class="btn ghost" type="button" data-close>Annuler</button><button class="btn" type="submit">Enregistrer</button></div>
</form>';
page_start('Patients', 'patients');
?>
<div class="page-h">
  <div><h1 class="h-serif">Dossiers patients</h1><p class="muted"><?= $total ?> dossier(s)</p></div>
  <div class="actions"><?php if (can('patient.edit')): ?><button class="btn" id="btnNewPatient" type="button">+ Nouveau patient</button><?php endif; ?></div>
</div>
<form class="filters" method="get"><input type="search" name="q" value="<?= e($qs) ?>" placeholder="Rechercher un code, un nom…" aria-label="Recherche"><button class="btn ghost" type="submit">Rechercher</button></form>
<section class="card flush"><div class="tablewrap"><table class="tbl">
  <thead><tr><th>Code</th><th>Patient</th><th>Naissance</th><th>Indication</th><th>Variants</th><th>Pathogènes</th><th>VUS</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr class="rowlink" data-href="<?= url('patient.php?id=' . $r['id']) ?>">
      <td><b><?= e($r['code']) ?></b></td><td><?= e($r['prenom'] . ' ' . $r['nom']) ?></td><td><?= e(fmt_date($r['date_naissance'])) ?></td><td class="clip"><?= e($r['indication'] ?: '—') ?></td>
      <td><?= (int) $r['nb'] ?></td><td><?= (int) $r['path'] ?></td><td><?= (int) $r['vus'] ?></td><td class="right"><a class="link" href="<?= url('patient.php?id=' . $r['id']) ?>">Ouvrir</a></td></tr>
  <?php endforeach; if (!$rows): ?><tr><td colspan="8" class="muted center">Aucun patient trouvé.</td></tr><?php endif; ?></tbody></table></div>
  <div class="tfoot"><span class="small muted"><?= $total ?> résultat(s)</span><?= pager_html($pg, ['q' => $qs]) ?></div></section>
<?php if (can('patient.edit')) modal_shell('patientModal', 'Nouveau patient', $form()); ?>
<?php page_end('patients', ['patients.js']);
