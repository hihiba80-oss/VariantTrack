<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
$m = $_SERVER['REQUEST_METHOD'];
if (!is_admin()) json_fail(current_user() ? 'Réservé aux administrateurs.' : 'Non authentifié.', current_user() ? 403 : 401);
$me = require_api('user.manage');

function temp_password(): string { $c = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789'; $p = ''; for ($i = 0; $i < 10; $i++) $p .= $c[random_int(0, strlen($c) - 1)]; return $p . random_int(10, 99); }
function admins_left(int $excludeId): int { return (int) fetch_val("SELECT COUNT(*) FROM utilisateurs WHERE role='administrateur' AND statut='actif' AND id <> ?", [$excludeId]); }

if ($m === 'GET') {
    json_out(['ok' => true, 'items' => fetch_all('SELECT id, nom, prenom, email, role, statut, derniere_connexion, created_at FROM utilisateurs ORDER BY created_at DESC, id DESC')]);
}
$d = json_in();
if ($m === 'POST') {
    $nom = s($d['nom'] ?? '', 80); $prenom = s($d['prenom'] ?? '', 80); $email = mb_strtolower(s($d['email'] ?? '', 150)); $role = $d['role'] ?? '';
    $err = [];
    if ($nom === '' || $prenom === '') $err[] = 'Nom et prénom obligatoires.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Adresse e-mail invalide.';
    if (!isset(ROLES[$role])) $err[] = 'Rôle invalide.';
    if (!$err && fetch_val('SELECT id FROM utilisateurs WHERE email = ?', [$email])) $err[] = 'Cette adresse e-mail est déjà utilisée.';
    if ($err) json_fail(implode(' ', $err), 422, ['errors' => $err]);
    $pw = temp_password();
    q("INSERT INTO utilisateurs (nom,prenom,email,mot_de_passe,role,statut) VALUES (?,?,?,?,?, 'invite')", [$nom, $prenom, $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
    $id = (int) db()->lastInsertId();
    log_activity('utilisateur_invite', 'utilisateur', $id, "$email ($role)");
    json_out(['ok' => true, 'id' => $id, 'mot_de_passe_temporaire' => $pw], 201);
}
if ($m === 'PUT') {
    $id = (int) ($d['id'] ?? 0);
    $t = fetch_one('SELECT * FROM utilisateurs WHERE id = ?', [$id]); if (!$t) json_fail('Utilisateur introuvable.', 404);
    $nom = s($d['nom'] ?? $t['nom'], 80); $prenom = s($d['prenom'] ?? $t['prenom'], 80); $role = $d['role'] ?? $t['role']; $statut = $d['statut'] ?? $t['statut'];
    if (!isset(ROLES[$role]) || !isset(STATUTS[$statut]) || $nom === '' || $prenom === '') json_fail('Données invalides.', 422);
    if ($id === (int) $me['id'] && ($role !== 'administrateur' || $statut !== 'actif')) json_fail('Vous ne pouvez pas retirer vos propres droits ni suspendre votre compte.', 422);
    if ($t['role'] === 'administrateur' && ($role !== 'administrateur' || $statut !== 'actif') && admins_left($id) < 1) json_fail('Il doit rester au moins un administrateur actif.', 422);
    $newpw = null;
    if (!empty($d['reset_password'])) { $newpw = temp_password(); q("UPDATE utilisateurs SET mot_de_passe = ?, statut = IF(statut='suspendu','suspendu','invite'), tentatives_echec = 0, verrouille_jusqua = NULL WHERE id = ?", [password_hash($newpw, PASSWORD_DEFAULT), $id]); }
    q('UPDATE utilisateurs SET nom=?, prenom=?, role=?, statut=? WHERE id=?', [$nom, $prenom, $role, $statut, $id]);
    if (!empty($d['unlock'])) q('UPDATE utilisateurs SET tentatives_echec = 0, verrouille_jusqua = NULL WHERE id = ?', [$id]);
    log_activity('utilisateur_modifie', 'utilisateur', $id, "$role/$statut" . ($newpw ? ' + mot de passe réinitialisé' : ''));
    json_out(['ok' => true, 'mot_de_passe_temporaire' => $newpw]);
}
if ($m === 'DELETE') {
    $id = (int) ($d['id'] ?? 0);
    if ($id === (int) $me['id']) json_fail('Vous ne pouvez pas supprimer votre propre compte.', 422);
    $t = fetch_one('SELECT role, statut FROM utilisateurs WHERE id = ?', [$id]); if (!$t) json_fail('Utilisateur introuvable.', 404);
    if ($t['role'] === 'administrateur' && admins_left($id) < 1) json_fail('Il doit rester au moins un administrateur actif.', 422);
    q('DELETE FROM utilisateurs WHERE id = ?', [$id]);
    log_activity('utilisateur_supprime', 'utilisateur', $id);
    json_out(['ok' => true]);
}
json_fail('Méthode non supportée.', 405);
