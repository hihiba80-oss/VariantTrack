<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_perm('variant.import');
$patients = fetch_all('SELECT id, code, prenom, nom FROM patients ORDER BY code');
$sel = (int) ($_GET['patient_id'] ?? 0);
$last = fetch_all("SELECT i.*, p.code, CONCAT_WS(' ', u.prenom, u.nom) auteur FROM imports i JOIN patients p ON p.id = i.patient_id LEFT JOIN utilisateurs u ON u.id = i.utilisateur_id ORDER BY i.created_at DESC LIMIT 8");
page_start('Importer un VCF', 'variants');
?>
<div class="crumbs"><a href="<?= url('variants.php') ?>">Variants</a> / <span>Import VCF</span></div>
<div class="page-h"><div><h1 class="h-serif">Importer un fichier VCF</h1><p class="muted">Du fichier au dossier patient : vérification, insertion, historique initial.</p></div>
  <a class="btn ghost" href="<?= url('samples/exemple.vcf') ?>" download>Télécharger un exemple</a></div>
<div class="two-col">
<form id="importForm" class="card stack" enctype="multipart/form-data">
  <label class="f">Patient<select name="patient_id" required><option value="">— Choisir un dossier —</option>
    <?php foreach ($patients as $p): ?><option value="<?= $p['id'] ?>" <?= $sel === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['code'] . ' · ' . $p['prenom'] . ' ' . $p['nom']) ?></option><?php endforeach; ?></select></label>
  <div class="drop" id="drop" tabindex="0"><input type="file" name="fichier" id="file" accept=".vcf,.txt" hidden>
    <p><b>Glissez un fichier .vcf ici</b><br><span class="muted small">ou cliquez pour parcourir · 5 Mo maximum · 2000 variants maximum</span></p><p id="fname" class="small"></p></div>
  <label class="check"><input type="checkbox" name="annoter" value="1"> Annoter automatiquement via Ensembl VEP (gène, HGVS, conséquence)</label>
  <p class="form-err" role="alert"></p>
  <button class="btn" type="submit" id="btnImport">Importer</button>
  <div id="result" hidden></div>
</form>
<article class="card"><h2 class="h-sm">Format attendu</h2>
<pre class="code">#CHROM POS ID REF ALT QUAL FILTER INFO
17  43071077  .  A  T  .  PASS  GENE=BRCA1;AF=0.0004;CLNSIG=Pathogenic
7   55191822  rs121434568  T  G  .  PASS  GENE=EGFR</pre>
<ul class="plain small"><li>Colonnes séparées par des tabulations ou des espaces.</li><li>INFO reconnu : <code>GENE</code>, <code>CLNSIG</code>, <code>AF</code>, <code>HGVS</code>, <code>PROT</code>, <code>RS</code>.</li><li>Un variant déjà présent dans le dossier est ignoré (doublon).</li><li>Sans annotation, la classification initiale est « VUS » (ou déduite de <code>CLNSIG</code>).</li></ul></article></div>
<?php if ($last): ?><section class="card flush"><div class="card-h pad"><h2 class="h-sm">Derniers imports</h2></div><div class="tablewrap"><table class="tbl"><thead><tr><th>Date</th><th>Fichier</th><th>Patient</th><th>Importés</th><th>Doublons</th><th>Erreurs</th><th>Annotés</th><th>Par</th></tr></thead><tbody>
<?php foreach ($last as $i): ?><tr><td><?= e(fmt_date($i['created_at'], true)) ?></td><td><?= e($i['nom_fichier']) ?></td><td><?= e($i['code']) ?></td><td><?= (int) $i['importes'] ?></td><td><?= (int) $i['doublons'] ?></td><td><?= (int) $i['erreurs'] ?></td><td><?= (int) $i['annotes'] ?></td><td><?= e($i['auteur'] ?: '—') ?></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>
<?php page_end('variants', ['import.js']);
