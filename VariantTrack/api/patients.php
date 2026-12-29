<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
$m = $_SERVER['REQUEST_METHOD'];

function patient_input(array $d, ?int $ignoreId = null): array
{
    $err = [];
    $o = ['nom' => s($d['nom'] ?? '', 80), 'prenom' => s($d['prenom'] ?? '', 80), 'date_naissance' => s($d['date_naissance'] ?? '', 10),
          'sexe' => $d['sexe'] ?? 'NS', 'indication' => s($d['indication'] ?? '', 255) ?: null, 'notes' => s($d['notes'] ?? '', 4000) ?: null, 'code' => strtoupper(s($d['code'] ?? '', 30))];
    if ($o['nom'] === '' || $o['prenom'] === '') $err[] = 'Nom et prénom sont obligatoires.';
    if (!valid_date($o['date_naissance'])) $err[] = 'Date de naissance invalide (format AAAA-MM-JJ, pas dans le futur).';
    if (!in_array($o['sexe'], ['F', 'M', 'NS'], true)) $err[] = 'Sexe invalide.';
    if ($o['code'] !== '' && !preg_match('/^[A-Z0-9\-_]{3,30}$/', $o['code'])) $err[] = 'Code patient : lettres, chiffres, tirets (3 à 30).';
    if ($o['code'] !== '' && fetch_val('SELECT id FROM patients WHERE code = ? AND id <> ?', [$o['code'], $ignoreId ?? 0])) $err[] = 'Ce code patient existe déjà.';
    return [$o, $err];
}

if ($m === 'GET') {
    require_api('patient.view');
    if (isset($_GET['id'])) { $p = fetch_one('SELECT * FROM patients WHERE id = ?', [(int) $_GET['id']]); $p ? json_out(['ok' => true, 'item' => $p]) : json_fail('Patient introuvable.', 404); }
    $q = '%' . s($_GET['q'] ?? '', 60) . '%';
    json_out(['ok' => true, 'items' => fetch_all('SELECT p.id, p.code, p.nom, p.prenom, (SELECT COUNT(*) FROM variants v WHERE v.patient_id = p.id) variants FROM patients p WHERE p.code LIKE ? OR p.nom LIKE ? OR p.prenom LIKE ? ORDER BY p.code LIMIT 100', [$q, $q, $q])]);
}
if ($m === 'POST') {
    $u = require_api('patient.edit');
    [$o, $err] = patient_input(json_in());
    if ($err) json_fail(implode(' ', $err), 422, ['errors' => $err]);
    db()->beginTransaction();
    if ($o['code'] === '') $o['code'] = 'PT-' . str_pad((string) ((int) fetch_val('SELECT COALESCE(MAX(id),0)+1 FROM patients')), 4, '0', STR_PAD_LEFT);
    q('INSERT INTO patients (code,nom,prenom,date_naissance,sexe,indication,notes,cree_par) VALUES (?,?,?,?,?,?,?,?)', [$o['code'], $o['nom'], $o['prenom'], $o['date_naissance'], $o['sexe'], $o['indication'], $o['notes'], $u['id']]);
    $id = (int) db()->lastInsertId(); db()->commit();
    log_activity('patient_cree', 'patient', $id, $o['code']);
    json_out(['ok' => true, 'id' => $id, 'code' => $o['code']], 201);
}
if ($m === 'PUT') {
    require_api('patient.edit');
    $d = json_in(); $id = (int) ($d['id'] ?? 0);
    if (!fetch_val('SELECT id FROM patients WHERE id = ?', [$id])) json_fail('Patient introuvable.', 404);
    [$o, $err] = patient_input($d, $id);
    if ($err) json_fail(implode(' ', $err), 422, ['errors' => $err]);
    q('UPDATE patients SET code = IF(? = "", code, ?), nom=?, prenom=?, date_naissance=?, sexe=?, indication=?, notes=? WHERE id=?', [$o['code'], $o['code'], $o['nom'], $o['prenom'], $o['date_naissance'], $o['sexe'], $o['indication'], $o['notes'], $id]);
    log_activity('patient_modifie', 'patient', $id);
    json_out(['ok' => true]);
}
if ($m === 'DELETE') {
    if (!is_admin()) json_fail('Seul un administrateur peut supprimer un dossier patient.', 403);
    require_api('patient.delete');
    $id = (int) (json_in()['id'] ?? 0);
    if (!q('DELETE FROM patients WHERE id = ?', [$id])->rowCount()) json_fail('Patient introuvable.', 404);
    log_activity('patient_supprime', 'patient', $id);
    json_out(['ok' => true]);
}
json_fail('Méthode non supportée.', 405);
