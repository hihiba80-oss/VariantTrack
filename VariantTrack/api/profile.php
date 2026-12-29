<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
$u = require_api();
$d = json_in();
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $nom = s($d['nom'] ?? '', 80); $prenom = s($d['prenom'] ?? '', 80);
    if ($nom === '' || $prenom === '') json_fail('Nom et prénom obligatoires.', 422);
    q('UPDATE utilisateurs SET nom = ?, prenom = ? WHERE id = ?', [$nom, $prenom, $u['id']]);
    json_out(['ok' => true]);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $row = fetch_one('SELECT mot_de_passe FROM utilisateurs WHERE id = ?', [$u['id']]);
    if (!password_verify((string) ($d['actuel'] ?? ''), $row['mot_de_passe'])) json_fail('Mot de passe actuel incorrect.', 422);
    $n = (string) ($d['nouveau'] ?? '');
    if (!strong_password($n)) json_fail('Nouveau mot de passe : 8 caractères minimum avec lettres et chiffres.', 422);
    if ($n !== ($d['confirmation'] ?? null)) json_fail('La confirmation ne correspond pas.', 422);
    q('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?', [password_hash($n, PASSWORD_DEFAULT), $u['id']]);
    log_activity('mot_de_passe_change', 'utilisateur', (int) $u['id']);
    json_out(['ok' => true]);
}
json_fail('Méthode non supportée.', 405);
