<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$cache = fetch_all('SELECT source, COUNT(*) n FROM cache_api WHERE expire_le > NOW() GROUP BY source');
page_start('Sources de données', 'sources');
?>
<div class="page-h"><div><h1 class="h-serif">Sources de données</h1><p class="muted">Les trois APIs publiques qui enrichissent chaque variant, appelées côté serveur (PHP/cURL) et mises en cache 24 h.</p></div><button class="btn" id="btnPing" type="button">Tester la connexion</button></div>
<section class="src-grid">
  <article class="card"><h2 class="h-sm">Ensembl REST</h2><p class="small">Annotation VEP (gène, conséquence, HGVS, position protéique, rsID), infos de gène, séquence génomique.</p><p class="small muted"><?= e(ENSEMBL_BASE) ?> · <?= ASSEMBLY ?></p><p class="status" data-svc="Ensembl REST">—</p></article>
  <article class="card"><h2 class="h-sm">ClinVar (NCBI)</h2><p class="small">Interprétations cliniques publiées : classification, statut de revue, maladies associées. Suggestion de classification.</p><p class="small muted"><?= e(NCBI_BASE) ?></p><p class="status" data-svc="NCBI ClinVar">—</p></article>
  <article class="card"><h2 class="h-sm">gnomAD</h2><p class="small">Fréquence allélique dans les populations (AC / AN, homozygotes) via l'API GraphQL.</p><p class="small muted"><?= e(GNOMAD_URL) ?> · <?= e(GNOMAD_DATASET) ?></p><p class="status" data-svc="gnomAD">—</p></article>
</section>
<p class="small muted">Entrées en cache : <?= $cache ? implode(', ', array_map(fn($c) => e($c['source']) . ' ' . (int) $c['n'], $cache)) : 'aucune' ?>. Ces données sont une aide à l'interprétation et ne remplacent pas une évaluation clinique.</p>
<?php page_end('sources', ['sources.js']);
