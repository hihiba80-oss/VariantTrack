<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_perm('user.manage');
$total = (int) fetch_val('SELECT COUNT(*) FROM journal_activite'); $pg = paginate($total, (int) ($_GET['page'] ?? 1), 25);
$rows = fetch_all("SELECT j.*, CONCAT_WS(' ', u.prenom, u.nom) auteur FROM journal_activite j LEFT JOIN utilisateurs u ON u.id = j.utilisateur_id ORDER BY j.id DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
page_start("Journal d'activité", 'users');
?>
<div class="page-h"><div><h1 class="h-serif">Journal d'activité</h1><p class="muted"><?= $total ?> événement(s) · connexions, imports, modifications, demandes d'accès.</p></div></div>
<section class="card flush"><div class="tablewrap"><table class="tbl small"><thead><tr><th>Date</th><th>Utilisateur</th><th>Action</th><th>Objet</th><th>Détails</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $j): ?><tr><td><?= e(fmt_date($j['created_at'], true)) ?></td><td><?= e($j['auteur'] ?: '—') ?></td><td><code><?= e($j['action']) ?></code></td><td><?= e($j['entite'] ? $j['entite'] . ' #' . $j['entite_id'] : '—') ?></td><td><?= e($j['details'] ?: '—') ?></td><td><?= e($j['ip'] ?: '—') ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="tfoot"><span></span><?= pager_html($pg) ?></div></section>
<?php page_end('users');
