<?php
const PERMS = [
    'administrateur' => ['*'],
    'geneticien' => ['variant.view', 'variant.edit', 'variant.import', 'variant.annotate', 'variant.classify', 'patient.view', 'patient.edit', 'report.view', 'history.view'],
    'medecin'    => ['variant.view', 'variant.classify', 'patient.view', 'patient.edit', 'report.view', 'history.view'],
];

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('VTSESSID');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
}

function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $u = fetch_one("SELECT id, nom, prenom, email, role, statut FROM utilisateurs WHERE id = ? AND statut = 'actif'", [$_SESSION['uid']]);
        if (!$u) { unset($_SESSION['uid']); }
    }
    return $u;
}
function can(string $perm): bool
{
    $u = current_user(); if (!$u) return false;
    $p = PERMS[$u['role']] ?? [];
    return in_array('*', $p, true) || in_array($perm, $p, true);
}
function is_admin(): bool { return (current_user()['role'] ?? '') === 'administrateur'; }

function require_login(): array
{
    $u = current_user();
    if (!$u) { flash('info', 'Connectez-vous pour accéder à cette page.'); $_SESSION['next'] = $_SERVER['REQUEST_URI'] ?? null; redirect('login.php'); }
    return $u;
}
function require_perm(string $perm): array
{
    $u = require_login();
    if (!can($perm)) { http_response_code(403); render_error(403, "Accès refusé", "Votre rôle (" . (ROLES[$u['role']] ?? $u['role']) . ") ne permet pas cette action."); }
    return $u;
}
function require_api(string $perm = ''): array
{
    $u = current_user();
    if (!$u) json_fail('Non authentifié. Reconnectez-vous.', 401);
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        $tok = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? null);
        if (!csrf_valid($tok)) json_fail('Jeton CSRF invalide. Rechargez la page.', 419);
    }
    if ($perm !== '' && !can($perm)) json_fail('Action non autorisée pour votre rôle.', 403);
    return $u;
}

function attempt_login(string $email, string $password, string $role): array
{
    $u = fetch_one('SELECT * FROM utilisateurs WHERE email = ?', [mb_strtolower(trim($email))]);
    $generic = ['ok' => false, 'error' => 'E-mail, mot de passe ou profil incorrect.'];
    if (!$u) { password_verify($password, '$2y$10$abcdefghijklmnopqrstuuWqvJ9m2yq0Jq2ZsQe2s3dCq3m0a8y1S'); return $generic; }
    if ($u['verrouille_jusqua'] && strtotime($u['verrouille_jusqua'] . ' UTC') > time()) {
        return ['ok' => false, 'error' => 'Compte temporairement verrouillé après trop de tentatives. Réessayez dans quelques minutes.'];
    }
    if (!password_verify($password, $u['mot_de_passe']) || $u['role'] !== $role) {
        $n = (int) $u['tentatives_echec'] + 1;
        if ($n >= MAX_FAILED_LOGINS) { q('UPDATE utilisateurs SET tentatives_echec = 0, verrouille_jusqua = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id = ?', [LOCK_MINUTES, $u['id']]); }
        else { q('UPDATE utilisateurs SET tentatives_echec = ? WHERE id = ?', [$n, $u['id']]); }
        log_activity('login_echec', 'utilisateur', (int) $u['id'], null, (int) $u['id']);
        return $generic;
    }
    if ($u['statut'] === 'en_attente') return ['ok' => false, 'error' => "Votre demande d'accès est en attente de validation par un administrateur."];
    if ($u['statut'] === 'suspendu') return ['ok' => false, 'error' => 'Ce compte est suspendu. Contactez un administrateur.'];
    q("UPDATE utilisateurs SET tentatives_echec = 0, verrouille_jusqua = NULL, derniere_connexion = NOW(), statut = 'actif' WHERE id = ?", [$u['id']]);
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $u['id'];
    log_activity('login', 'utilisateur', (int) $u['id'], null, (int) $u['id']);
    return ['ok' => true];
}
