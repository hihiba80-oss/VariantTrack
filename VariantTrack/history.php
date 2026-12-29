<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_perm('history.view');
$f = ['q' => s($_GET['q'] ?? '', 60), 'user_id' => $_GET['user_id'] ?? '', 'patient_id' => $_GET['patient_id'] ?? '', 'type' => $_GET['type'] ?? '', 'from' => $_GET['from'] ?? '', 'to' => $_GET['to'] ?? ''];
$r = history_query($f, (int) ($_GET['page'] ?? 1));
$users = fetch_all("SELECT id, CONCAT_WS(' ', prenom, nom) n FROM utilisateurs ORDER BY nom");
$qs = array_filter($f, fn($x) => $x !== '' && $x !== null);
page_start('Historique', 'history');
?>
<div class="page-h">
  <div><h1 class="h-serif">Historique et classification</h1><p class="muted">Chaque changement est daté, signé et justifié. <?= $r['total'] ?> entrée(s).</p></div>
  <a class="btn ghost" href="<?= url('api/history.php?' . http_build_query($qs + ['format' => 'csv'])) ?>">Exporter en CSV</a>
</div>
<form class="filters" method="get">
  <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Gène ou commentaire…" aria-label="Recherche">
  <select name="type" aria-label="Type"><option value="">Tout</option><option value="changes" <?= $f['type'] === 'changes' ? 'selected' : '' ?>>Changements de classification</option><option value="comments" <?= $f['type'] === 'comments' ? 'selected' : '' ?>>Commentaires seuls</option></select>
  <select name="user_id" aria-label="Utilisateur"><option value="">Tous les utilisateurs</option><?php foreach ($users as $x): ?><option value="<?= $x['id'] ?>" <?= (string) $f['user_id'] === (string) $x['id'] ? 'selected' : '' ?>><?= e($x['n']) ?></option><?php endforeach; ?></select>
  <input type="date" name="from" value="<?= e($f['from']) ?>" aria-label="Du"><input type="date" name="to" value="<?= e($f['to']) ?>" aria-label="Au">
  <button class="btn" type="submit">Filtrer</button>
</form>
<section class="card flush"><div class="tablewrap"><table class="tbl">
<thead><tr><th>Gène</th><th>Ancienne → Nouvelle</th><th>Date</th><th>Utilisateur</th><th>Commentaire</th></tr></thead><tbody>
<?php foreach ($r['items'] as $h): $chg = $h['ancienne'] !== $h['nouvelle']; ?>
  <tr class="rowlink <?= $chg ? 'hl' : '' ?>" data-href="<?= url('variant.php?id=' . $h['variant_id']) ?>">
    <td><b><?= e($h['gene'] ?: 'N/D') ?></b><br><small class="muted"><?= e($h['patient_code']) ?></small></td>
    <td><?= $h['ancienne'] ? badge($h['ancienne']) . ' <i class="arrow">→</i> ' : '' ?><?= badge($h['nouvelle']) ?></td>
    <td><?= e(fmt_date($h['date_modification'], true)) ?></td><td><?= e($h['utilisateur'] ?: 'Compte supprimé') ?></td><td><?= e($h['commentaire']) ?><?= $chg ? ' <span class="star-m" title="Changement de classification">★</span>' : '' ?></td></tr>
<?php endforeach; if (!$r['items']): ?><tr><td colspan="5" class="muted center">Aucune entrée pour ces filtres.</td></tr><?php endif; ?></tbody></table></div>
<div class="tfoot"><span class="small muted">Les changements de classification sont surlignés (★)</span><?= pager_html(['page' => $r['page'], 'pages' => $r['pages']], $qs) ?></div></section>
<?php page_end('history');
