<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_perm('variant.view');
$patients = fetch_all('SELECT id, code FROM patients ORDER BY code');
page_start('Gestion des variants', 'variants');
?>
<div class="page-h">
  <div><h1 class="h-serif">Gestion des variants</h1><p class="muted">Consultez, filtrez et documentez.</p></div>
  <div class="actions">
    <?php if (can('variant.edit')): ?><button class="btn ghost" id="btnNew" type="button">+ Nouveau variant</button><?php endif; ?>
    <?php if (can('variant.import')): ?><a class="btn" href="<?= url('import.php') ?>">⬆ Importer un VCF</a><?php endif; ?>
  </div>
</div>
<section class="filters" id="filters">
  <input type="search" id="fq" placeholder="Rechercher un gène, une position, un rsID…" aria-label="Recherche" value="<?= e($_GET['q'] ?? '') ?>">
  <div class="chips" id="chips" role="group" aria-label="Classification">
    <button type="button" data-c="" class="chip on">Tous · <b>0</b></button>
    <button type="button" data-c="pathogene" class="chip">Pathogènes · <b>0</b></button>
    <button type="button" data-c="vus" class="chip">VUS · <b>0</b></button>
    <button type="button" data-c="benin" class="chip">Bénins · <b>0</b></button>
  </div>
  <select id="fp" aria-label="Patient"><option value="">Tous les patients</option><?php foreach ($patients as $p): ?><option value="<?= $p['id'] ?>" <?= (int) ($_GET['patient_id'] ?? 0) === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['code']) ?></option><?php endforeach; ?></select>
</section>
<section class="card flush">
  <div class="tablewrap">
    <table class="tbl" id="vtable">
      <thead><tr>
        <th><button class="sort" data-s="gene">Gène</button></th><th><button class="sort" data-s="position">Position</button></th><th>Réf.</th><th>Alt.</th>
        <th><button class="sort" data-s="classification">Classification</button></th><th><button class="sort" data-s="niveau">Revue</button></th><th><button class="sort" data-s="patient">Patient</button></th><th></th>
      </tr></thead>
      <tbody id="vbody"><tr><td colspan="8" class="muted center">Chargement…</td></tr></tbody>
    </table>
  </div>
  <div id="vcards" class="cards-m"></div>
  <div class="tfoot"><span id="vinfo" class="small muted"></span><nav id="vpager" class="pager"></nav></div>
</section>
<?php if (can('variant.edit')) modal_shell('newModal', 'Nouveau variant', '
<form id="newForm" class="stack">
  <label class="f">Patient<select name="patient_id" required><option value="">— Choisir —</option>' . implode('', array_map(fn($p) => '<option value="' . (int) $p['id'] . '">' . e($p['code']) . '</option>', $patients)) . '</select></label>
  <div class="grid2"><label class="f">Gène<input name="gene" placeholder="BRCA1"></label><label class="f">Chromosome<input name="chromosome" placeholder="17" required></label></div>
  <div class="grid3"><label class="f">Position (GRCh38)<input name="position" inputmode="numeric" required></label><label class="f">Réf.<input name="reference" placeholder="A" required></label><label class="f">Alt.<input name="alternative" placeholder="T" required></label></div>
  <div class="grid2"><label class="f">Classification initiale<select name="classification"><option value="vus">VUS</option><option value="pathogene">Pathogène</option><option value="benin">Bénin</option></select></label><label class="f">HGVS<input name="hgvs" placeholder="c.5266dupC"></label></div>
  <div class="grid3"><label class="f">rsID<input name="rsid" placeholder="rs1042522"></label><label class="f">Position protéique<input name="position_proteine" inputmode="numeric"></label><label class="f">Fréquence allélique<input name="frequence_allelique" placeholder="0,0004"></label></div>
  <label class="f">Interprétation<textarea name="interpretation" rows="3"></textarea></label>
  <p class="form-err" role="alert"></p>
  <div class="modal-actions"><button class="btn ghost" type="button" data-close>Annuler</button><button class="btn" type="submit">Enregistrer</button></div>
</form>'); ?>
<?php page_end('variants', ['variants.js']);
