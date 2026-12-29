<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/external.php';
$u = require_perm('variant.view');
$id = (int) ($_GET['id'] ?? 0);
$v = fetch_one('SELECT v.*, p.code patient_code, p.id pid FROM variants v JOIN patients p ON p.id = v.patient_id WHERE v.id = ?', [$id]);
if (!$v) render_error(404, 'Variant introuvable', "Ce variant n'existe pas ou a été supprimé.");
$hist = history_query(['variant_id' => $id], 1, 100, true)['items'];
$related = fetch_all('SELECT v.id, v.gene, v.position, v.chromosome, v.reference, v.alternative, v.classification, v.hgvs, p.code patient_code FROM variants v JOIN patients p ON p.id = v.patient_id
                      WHERE v.id <> ? AND ((v.gene IS NOT NULL AND v.gene = ?) OR (v.patient_id = ? AND v.gene IS NULL)) ORDER BY (v.patient_id = ?) DESC, v.position LIMIT 20', [$id, $v['gene'], $v['patient_id'], $v['patient_id']]);
$track = $v['gene'] ? gene_track($v['gene']) : null;
$title = ($v['gene'] ?: 'Variant') . ' · ' . ($v['hgvs'] ?: "{$v['chromosome']}:{$v['position']}");
page_start($title, 'variants');
?>
<div class="crumbs"><a href="<?= url('variants.php') ?>">Variants</a> / <span><?= e($v['gene'] ?: 'Variant') ?></span></div>
<div class="page-h">
  <div>
    <h1 class="h-serif"><?= e($v['gene'] ?: 'Gène non renseigné') ?> · <?= e($v['hgvs'] ?: "chr{$v['chromosome']}:{$v['position']}") ?></h1>
    <p class="muted">Variant #VT-<?= str_pad((string) $v['id'], 5, '0', STR_PAD_LEFT) ?> · Patient <a href="<?= url('patient.php?id=' . $v['pid']) ?>"><?= e($v['patient_code']) ?></a> · Chromosome <?= e($v['chromosome']) ?></p>
  </div>
  <div class="actions">
    <?php if (can('variant.classify')): ?><button class="btn" id="btnClassify" type="button">Modifier l'interprétation</button><?php endif; ?>
    <?php if (can('variant.edit')): ?><button class="btn ghost" id="btnEdit" type="button">Éditer</button><?php endif; ?>
    <?php if (is_admin()): ?><button class="btn danger ghost" id="btnDelete" type="button">Supprimer</button><?php endif; ?>
  </div>
</div>

<section class="facts">
  <div><small>Gène</small><b><?= e($v['gene'] ?: '—') ?></b></div>
  <div><small>Position</small><b>chr<?= e($v['chromosome']) ?>:<?= (int) $v['position'] ?></b></div>
  <div><small>Réf. → Alt.</small><b><?= e($v['reference']) ?> → <?= e($v['alternative']) ?></b></div>
  <div><small>Fréquence allélique</small><b id="factFreq"><?= e(fmt_freq($v['frequence_allelique'])) ?></b></div>
  <div><small>Classification</small><b id="factClass"><?= badge($v['classification']) ?></b></div>
  <div><small>Niveau de revue</small><b id="factStars"><?= stars((int) $v['niveau_revue']) ?></b></div>
</section>

<div class="tabs" role="tablist">
  <?php foreach (['apercu' => 'Aperçu', 'domaines' => 'Domaines', 'sequence' => 'Séquence', 'lies' => 'Variants liés', 'historique' => 'Historique'] as $k => $l): ?>
    <button role="tab" data-tab="<?= $k ?>" class="<?= $k === 'apercu' ? 'on' : '' ?>" aria-selected="<?= $k === 'apercu' ? 'true' : 'false' ?>"><?= $l ?><?= $k === 'historique' ? ' <b>' . count($hist) . '</b>' : ($k === 'lies' ? ' <b>' . count($related) . '</b>' : '') ?></button>
  <?php endforeach; ?>
</div>

<section data-panel="apercu" class="panel on">
  <div class="two-col">
    <article class="card">
      <h2 class="h-sm">Interprétation</h2>
      <p><?= badge($v['classification']) ?></p>
      <p><?= $v['interpretation'] ? nl2br(e($v['interpretation'])) : '<span class="muted">Aucune interprétation rédigée. Utilisez « Modifier l\'interprétation » pour documenter une décision.</span>' ?></p>
      <dl class="kv">
        <dt>Conséquence</dt><dd><?= e($v['consequence'] ?: '—') ?></dd>
        <dt>rsID</dt><dd><?= $v['rsid'] ? '<a target="_blank" rel="noopener" href="https://www.ncbi.nlm.nih.gov/snp/' . e($v['rsid']) . '">' . e($v['rsid']) . '</a>' : '—' ?></dd>
        <dt>Position protéique</dt><dd><?= $v['position_proteine'] ? (int) $v['position_proteine'] : '—' ?></dd>
        <dt>Source</dt><dd><?= $v['source'] === 'import' ? 'Import VCF' : 'Saisie manuelle' ?></dd>
        <dt>Dernière mise à jour</dt><dd><?= e(fmt_date($v['updated_at'], true)) ?></dd>
      </dl>
      <?php if (can('variant.edit') && (int) $v['niveau_revue'] < 4): ?><button class="btn ghost small" id="btnValidate" type="button">Marquer comme validé (★★★★)</button><?php endif; ?>
    </article>
    <article class="card" id="annotCard">
      <div class="card-h"><h2 class="h-sm">Annotations externes</h2><button class="btn ghost small" id="btnAnnot" type="button" data-can-apply="<?= can('variant.annotate') ? 1 : 0 ?>">Interroger Ensembl · ClinVar · gnomAD</button></div>
      <div id="annotBody" class="muted small">Cliquez sur le bouton pour récupérer les annotations en direct (connexion Internet requise).</div>
    </article>
  </div>
</section>

<section data-panel="domaines" class="panel">
  <article class="card"><h2 class="h-sm">Domaines et position du variant</h2>
  <?php if ($track && $v['position_proteine']): ?><div id="trackV" class="track-wrap" data-gene="<?= e($v['gene']) ?>" data-current="<?= $id ?>"></div><p class="small muted">Positions protéiques approximatives, à titre illustratif.</p>
  <?php else: ?><p class="muted">Position protéique ou gène non renseigné : annotez le variant (onglet Aperçu) ou éditez-le pour afficher la carte des domaines.</p><?php endif; ?></article>
</section>

<section data-panel="sequence" class="panel">
  <article class="card"><div class="card-h"><h2 class="h-sm">Séquence génomique autour du variant</h2><button class="btn ghost small" id="btnSeq" type="button">Charger depuis Ensembl</button></div>
  <div id="seqBody" class="seq muted small">Séquence de référence (<?= ASSEMBLY ?>), ±12 bases, récupérée en direct.</div></article>
</section>

<section data-panel="lies" class="panel">
  <article class="card flush"><div class="tablewrap"><table class="tbl"><thead><tr><th>Patient</th><th>Gène</th><th>Position</th><th>Changement</th><th>HGVS</th><th>Classification</th></tr></thead><tbody>
  <?php foreach ($related as $r): ?><tr class="rowlink" data-href="<?= url('variant.php?id=' . $r['id']) ?>"><td><?= e($r['patient_code']) ?></td><td><b><?= e($r['gene'] ?: '—') ?></b></td><td>chr<?= e($r['chromosome']) ?>:<?= (int) $r['position'] ?></td><td><?= e($r['reference']) ?> → <?= e($r['alternative']) ?></td><td><?= e($r['hgvs'] ?: '—') ?></td><td><?= badge($r['classification']) ?></td></tr>
  <?php endforeach; if (!$related): ?><tr><td colspan="6" class="muted center">Aucun autre variant sur ce gène.</td></tr><?php endif; ?></tbody></table></div></article>
</section>

<section data-panel="historique" class="panel">
  <article class="card"><h2 class="h-sm">Historique des classifications</h2>
  <ol class="timeline" id="histList">
  <?php foreach ($hist as $h): $same = $h['ancienne'] === $h['nouvelle']; ?>
    <li><div class="tl-h"><time><?= e(fmt_date($h['date_modification'], true)) ?></time> · <strong><?= e($h['utilisateur'] ?: 'Compte supprimé') ?></strong></div>
      <div><?= $h['ancienne'] ? badge($h['ancienne']) . ' <i class="arrow">→</i> ' : '' ?><?= badge($h['nouvelle']) ?></div><p><?= e($h['commentaire']) ?></p></li>
  <?php endforeach; ?></ol></article>
</section>

<?php if (can('variant.classify')) modal_shell('classifyModal', "Modifier l'interprétation", '
<form id="classifyForm" class="stack">
  <fieldset class="seg3" aria-label="Classification">
    <label><input type="radio" name="classification" value="pathogene" ' . ($v['classification'] === 'pathogene' ? 'checked' : '') . '><span class="badge b-red"><i></i>Pathogène</span></label>
    <label><input type="radio" name="classification" value="vus" ' . ($v['classification'] === 'vus' ? 'checked' : '') . '><span class="badge b-amber"><i></i>VUS</span></label>
    <label><input type="radio" name="classification" value="benin" ' . ($v['classification'] === 'benin' ? 'checked' : '') . '><span class="badge b-green"><i></i>Bénin</span></label>
  </fieldset>
  <label class="f">Commentaire justificatif (obligatoire)<textarea name="commentaire" rows="4" minlength="5" required placeholder="Ex. Nouvelle preuve fonctionnelle, concordance ClinVar, critères ACMG…"></textarea></label>
  <p class="small muted">Conservez la classification actuelle pour simplement ajouter un commentaire à l\'historique.</p>
  <p class="form-err" role="alert"></p>
  <div class="modal-actions"><button class="btn ghost" type="button" data-close>Annuler</button><button class="btn" type="submit">Enregistrer</button></div>
</form>'); ?>
<?php if (can('variant.edit')) modal_shell('editModal', 'Éditer le variant', '
<form id="editForm" class="stack">
  <div class="grid2"><label class="f">Gène<input name="gene" value="' . e($v['gene']) . '"></label><label class="f">HGVS<input name="hgvs" value="' . e($v['hgvs']) . '"></label></div>
  <div class="grid3"><label class="f">rsID<input name="rsid" value="' . e($v['rsid']) . '"></label><label class="f">Position protéique<input name="position_proteine" value="' . e($v['position_proteine']) . '"></label><label class="f">Fréquence allélique<input name="frequence_allelique" value="' . e($v['frequence_allelique'] !== null ? rtrim(rtrim((string) $v['frequence_allelique'], '0'), '.') : '') . '"></label></div>
  <label class="f">Conséquence<input name="consequence" value="' . e($v['consequence']) . '"></label>
  <label class="f">Interprétation<textarea name="interpretation" rows="4">' . e($v['interpretation']) . '</textarea></label>
  <p class="small muted">La classification se modifie via « Modifier l\'interprétation » pour rester tracée dans l\'historique.</p>
  <p class="form-err" role="alert"></p>
  <div class="modal-actions"><button class="btn ghost" type="button" data-close>Annuler</button><button class="btn" type="submit">Enregistrer</button></div>
</form>'); ?>
<script>window.VT = {variantId: <?= $id ?>, chrom: <?= json_encode($v['chromosome']) ?>, pos: <?= (int) $v['position'] ?>, patientId: <?= (int) $v['pid'] ?>};</script>
<?php page_end('variants', ['dashboard.js', 'variant.js']);
