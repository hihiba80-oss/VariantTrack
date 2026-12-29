<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_perm('patient.view');
$id = (int) ($_GET['id'] ?? 0);
$p = fetch_one('SELECT * FROM patients WHERE id = ?', [$id]);
if (!$p) render_error(404, 'Patient introuvable', "Ce dossier n'existe pas.");
$r = report_data($id); $c = $r['counts'];
$imports = fetch_all("SELECT i.*, CONCAT_WS(' ', u.prenom, u.nom) auteur FROM imports i LEFT JOIN utilisateurs u ON u.id = i.utilisateur_id WHERE i.patient_id = ? ORDER BY i.created_at DESC LIMIT 5", [$id]);
page_start($p['code'], 'patients');
?>
<div class="crumbs"><a href="<?= url('patients.php') ?>">Patients</a> / <span><?= e($p['code']) ?></span></div>
<div class="page-h">
  <div><h1 class="h-serif"><?= e($p['prenom'] . ' ' . $p['nom']) ?> <small class="muted">· <?= e($p['code']) ?></small></h1>
    <p class="muted">Né(e) le <?= e(fmt_date($p['date_naissance'])) ?> · Sexe : <?= ['F' => 'féminin', 'M' => 'masculin', 'NS' => 'non précisé'][$p['sexe']] ?> · <?= e($p['indication'] ?: 'Indication non renseignée') ?></p></div>
  <div class="actions">
    <a class="btn" href="<?= url('reports.php?patient=' . $id) ?>">Rapport</a>
    <?php if (can('variant.import')): ?><a class="btn ghost" href="<?= url('import.php?patient_id=' . $id) ?>">⬆ Importer un VCF</a><?php endif; ?>
    <?php if (can('patient.edit')): ?><button class="btn ghost" id="btnEditPatient" type="button" data-patient='<?= e(json_encode($p)) ?>'>Éditer</button><?php endif; ?>
    <?php if (is_admin()): ?><button class="btn danger ghost" id="btnDelPatient" type="button" data-id="<?= $id ?>">Supprimer</button><?php endif; ?>
  </div>
</div>
<section class="dash-top mini">
  <div class="stat"><small>Total</small><b><?= $r['total'] ?></b><i class="hex"></i></div>
  <div class="stat red"><small>Pathogènes</small><b><?= $c['pathogene'] ?></b><i class="hex"></i></div>
  <div class="stat amber"><small>VUS</small><b><?= $c['vus'] ?></b><i class="hex"></i></div>
  <div class="stat green"><small>Bénins</small><b><?= $c['benin'] ?></b><i class="hex"></i></div>
</section>
<?php if ($p['notes']): ?><section class="card"><h2 class="h-sm">Notes</h2><p><?= nl2br(e($p['notes'])) ?></p></section><?php endif; ?>
<section class="card flush"><div class="card-h pad"><h2 class="h-sm">Variants du dossier</h2><a class="small" href="<?= url('variants.php?patient_id=' . $id) ?>">Filtrer dans la liste</a></div>
<div class="tablewrap"><table class="tbl"><thead><tr><th>Gène</th><th>Position</th><th>Changement</th><th>HGVS</th><th>Classification</th><th>Revue</th></tr></thead><tbody>
<?php foreach ($r['variants'] as $v): ?><tr class="rowlink" data-href="<?= url('variant.php?id=' . $v['id']) ?>"><td><b><?= e($v['gene'] ?: '—') ?></b></td><td>chr<?= e($v['chromosome']) ?>:<?= (int) $v['position'] ?></td><td><?= e($v['reference']) ?> → <?= e($v['alternative']) ?></td><td><?= e($v['hgvs'] ?: '—') ?></td><td><?= badge($v['classification']) ?></td><td><?= stars((int) $v['niveau_revue']) ?></td></tr>
<?php endforeach; if (!$r['variants']): ?><tr><td colspan="6" class="muted center">Aucun variant. Importez un fichier VCF ou ajoutez un variant manuellement.</td></tr><?php endif; ?></tbody></table></div></section>
<?php if ($imports): ?><section class="card"><h2 class="h-sm">Derniers imports</h2><ul class="plain">
<?php foreach ($imports as $i): ?><li><b><?= e($i['nom_fichier']) ?></b> · <?= (int) $i['importes'] ?> importés, <?= (int) $i['doublons'] ?> doublons, <?= (int) $i['erreurs'] ?> erreurs <span class="muted">· <?= e(fmt_date($i['created_at'], true)) ?> · <?= e($i['auteur'] ?: '—') ?></span></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php if (can('patient.edit')) modal_shell('patientModal', 'Éditer le patient', '
<form id="patientForm" class="stack">
  <input type="hidden" name="id">
  <div class="grid2"><label class="f">Prénom<input name="prenom" required></label><label class="f">Nom<input name="nom" required></label></div>
  <div class="grid3"><label class="f">Code patient<input name="code"></label><label class="f">Date de naissance<input type="date" name="date_naissance" max="' . date('Y-m-d') . '" required></label>
    <label class="f">Sexe<select name="sexe"><option value="NS">Non précisé</option><option value="F">Féminin</option><option value="M">Masculin</option></select></label></div>
  <label class="f">Indication clinique<input name="indication" maxlength="255"></label>
  <label class="f">Notes<textarea name="notes" rows="3"></textarea></label>
  <p class="form-err" role="alert"></p>
  <div class="modal-actions"><button class="btn ghost" type="button" data-close>Annuler</button><button class="btn" type="submit">Enregistrer</button></div>
</form>'); ?>
<?php page_end('patients', ['patients.js']);
