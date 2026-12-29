<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_perm('variant.view');
$s = stats_overview(); $c = $s['counts'];
page_start('Tableau de bord', 'dashboard');
?>
<section class="dash-top">
  <div class="hero-tile" style="background-image:linear-gradient(180deg,rgba(11,42,60,0) 35%,rgba(11,42,60,.8)),url('<?= url('assets/img/adn-aquarelle.jpg') ?>')">
    <h1>Bonjour, <?= e(full_name($u)) ?></h1>
    <p><?= (int) $s['to_review'] ?> VUS restent à revoir · <?= (int) $s['imports_30j'] ?> import(s) ces 30 derniers jours</p>
  </div>
  <a class="stat" href="<?= url('variants.php') ?>"><small>Total</small><b><?= $c['total'] ?></b><i class="hex"></i></a>
  <a class="stat red" href="<?= url('variants.php?classification=pathogene') ?>"><small>Pathogènes</small><b><?= $c['pathogene'] ?></b><i class="hex"></i></a>
  <a class="stat amber" href="<?= url('variants.php?classification=vus') ?>"><small>VUS</small><b><?= $c['vus'] ?></b><i class="hex"></i></a>
  <a class="stat green" href="<?= url('variants.php?classification=benin') ?>"><small>Bénins</small><b><?= $c['benin'] ?></b><i class="hex"></i></a>
</section>

<section class="dash-mid">
  <article class="card">
    <h2 class="h-sm">Répartition</h2>
    <?php $max = max(1, $c['pathogene'], $c['vus'], $c['benin']); ?>
    <div class="arches" role="img" aria-label="Répartition : <?= $c['pathogene'] ?> pathogènes, <?= $c['vus'] ?> VUS, <?= $c['benin'] ?> bénins">
      <?php foreach (['pathogene' => 'red', 'vus' => 'amber', 'benin' => 'green'] as $k => $col): $h = max(14, round(100 * $c[$k] / $max)); ?>
        <div class="arch-col"><div class="arch <?= $col ?>" style="height:<?= $h ?>%"><span><?= $c[$k] ?></span></div><small><?= e(class_label($k)) ?></small></div>
      <?php endforeach; ?>
    </div>
  </article>
  <article class="card">
    <div class="card-h"><h2 class="h-sm">Dernières modifications</h2><a class="small" href="<?= url('history.php') ?>">Tout voir</a></div>
    <?php if (!$s['recent']): ?><p class="muted">Aucune modification pour l'instant.</p><?php endif; ?>
    <ul class="recent">
    <?php foreach ($s['recent'] as $h): $same = $h['ancienne'] === $h['nouvelle']; ?>
      <li><a href="<?= url('variant.php?id=' . $h['variant_id']) ?>"><strong><?= e($h['gene'] ?: 'N/D') ?></strong>
        <span class="chg"><?= $same ? '<em>Commentaire ajouté</em>' : badge($h['ancienne']) . ' <i class="arrow">→</i> ' . badge($h['nouvelle']) ?></span>
        <time class="muted"><?= e(fmt_date($h['date_modification'])) ?></time></a></li>
    <?php endforeach; ?>
    </ul>
  </article>
</section>

<section class="card">
  <div class="card-h">
    <h2 class="h-sm">Carte des variants · <span id="trackTitle"></span></h2>
    <label class="inline small">Gène <select id="geneSelect"><?php foreach ($s['genes'] as $g): ?><option><?= e($g) ?></option><?php endforeach; ?></select></label>
  </div>
  <div id="track" class="track-wrap" aria-live="polite"></div>
  <p class="small muted">Domaines et positions protéiques approximatifs, à titre illustratif. Chaque point est un variant enregistré (cliquez pour ouvrir la fiche).</p>
</section>
<?php page_end('dashboard', ['dashboard.js']);
