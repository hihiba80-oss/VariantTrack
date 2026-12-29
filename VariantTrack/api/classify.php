<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_fail('Méthode non supportée.', 405);
$u = require_api('variant.classify');
$d = json_in();
$id = (int) ($d['variant_id'] ?? 0);
$new = $d['classification'] ?? '';
$comment = s($d['commentaire'] ?? '', 1000);
if (!isset(CLASSES[$new])) json_fail('Classification invalide.', 422);
if (mb_strlen($comment) < 5) json_fail('Un commentaire justificatif (5 caractères minimum) est obligatoire.', 422);
db()->beginTransaction();
$v = fetch_one('SELECT id, classification, niveau_revue FROM variants WHERE id = ? FOR UPDATE', [$id]);
if (!$v) { db()->rollBack(); json_fail('Variant introuvable.', 404); }
$changed = $v['classification'] !== $new;
add_history($id, (int) $u['id'], $v['classification'], $new, $comment);
if ($changed) {
    $niveau = in_array($u['role'], ['geneticien', 'administrateur'], true) ? max((int) $v['niveau_revue'], 3) : (int) $v['niveau_revue'];
    q('UPDATE variants SET classification = ?, niveau_revue = ? WHERE id = ?', [$new, $niveau, $id]);
} else {
    q('UPDATE variants SET updated_at = NOW() WHERE id = ?', [$id]);
}
db()->commit();
log_activity($changed ? 'classification' : 'commentaire', 'variant', $id, ($changed ? class_label($v['classification']) . ' → ' . class_label($new) : 'commentaire'));
json_out(['ok' => true, 'changed' => $changed, 'classification' => $new]);
