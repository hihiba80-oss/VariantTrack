<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
$m = $_SERVER['REQUEST_METHOD'];

function variant_input(array $d, bool $creating): array
{
    $err = []; $o = [];
    if ($creating) {
        $o['patient_id'] = (int) ($d['patient_id'] ?? 0);
        if (!fetch_val('SELECT id FROM patients WHERE id = ?', [$o['patient_id']])) $err[] = 'Patient introuvable.';
        $o['chromosome'] = norm_chrom((string) ($d['chromosome'] ?? '')); if (!$o['chromosome']) $err[] = 'Chromosome invalide (1-22, X, Y, MT).';
        $o['position'] = ctype_digit((string) ($d['position'] ?? '')) && (int) $d['position'] > 0 ? (int) $d['position'] : null; if (!$o['position']) $err[] = 'Position invalide.';
        foreach (['reference' => 'Allèle de référence', 'alternative' => 'Allèle alternatif'] as $k => $lbl) {
            $o[$k] = strtoupper(s($d[$k] ?? '', 50)); if (!preg_match('/^[ACGTN]{1,50}$/', $o[$k])) $err[] = "$lbl invalide (lettres A, C, G, T, N).";
        }
        if (!$err && $o['reference'] === $o['alternative']) $err[] = "L'allèle alternatif doit différer de la référence.";
    }
    $gene = strtoupper(s($d['gene'] ?? '', 20)); if ($gene !== '' && !preg_match('/^[A-Z0-9\-_.]+$/', $gene)) $err[] = 'Nom de gène invalide.'; $o['gene'] = $gene ?: null;
    $o['hgvs'] = s($d['hgvs'] ?? '', 120) ?: null;
    $o['consequence'] = s($d['consequence'] ?? '', 80) ?: null;
    $rs = strtolower(s($d['rsid'] ?? '', 20)); if ($rs !== '' && !preg_match('/^rs\d+$/', $rs)) $err[] = 'rsID invalide (ex. rs1042522).'; $o['rsid'] = $rs ?: null;
    $pp = $d['position_proteine'] ?? ''; $o['position_proteine'] = $pp !== '' && $pp !== null ? (ctype_digit((string) $pp) ? (int) $pp : null) : null; if ($pp !== '' && $pp !== null && $o['position_proteine'] === null) $err[] = 'Position protéique invalide.';
    $fa = $d['frequence_allelique'] ?? ''; if ($fa !== '' && $fa !== null) { $fa = str_replace(',', '.', (string) $fa); if (!is_numeric($fa) || $fa < 0 || $fa > 1) $err[] = 'Fréquence allélique : valeur entre 0 et 1.'; else $o['frequence_allelique'] = (float) $fa; } else $o['frequence_allelique'] = null;
    $o['interpretation'] = s($d['interpretation'] ?? '', 2000) ?: null;
    return [$o, $err];
}

if ($m === 'GET') {
    require_api('variant.view');
    if (isset($_GET['id'])) {
        $v = fetch_one('SELECT v.*, p.code patient_code FROM variants v JOIN patients p ON p.id = v.patient_id WHERE v.id = ?', [(int) $_GET['id']]);
        if (!$v) json_fail('Variant introuvable.', 404);
        json_out(['ok' => true, 'item' => $v]);
    }
    $r = variants_query([
        'q' => s($_GET['q'] ?? '', 80), 'classification' => $_GET['classification'] ?? '', 'patient_id' => $_GET['patient_id'] ?? '', 'gene' => s($_GET['gene'] ?? '', 20), 'chromosome' => $_GET['chromosome'] ?? '',
    ], (int) ($_GET['page'] ?? 1), min(50, max(5, (int) ($_GET['per'] ?? 15))), $_GET['sort'] ?? 'date', $_GET['dir'] ?? 'desc');
    json_out(['ok' => true] + $r);
}

if ($m === 'POST') {
    $u = require_api('variant.edit');
    $d = json_in();
    [$o, $err] = variant_input($d, true);
    $cls = $d['classification'] ?? 'vus'; if (!isset(CLASSES[$cls])) $err[] = 'Classification invalide.';
    if ($err) json_fail(implode(' ', $err), 422, ['errors' => $err]);
    if (fetch_val('SELECT id FROM variants WHERE patient_id=? AND chromosome=? AND position=? AND reference=? AND alternative=?', [$o['patient_id'], $o['chromosome'], $o['position'], $o['reference'], $o['alternative']]))
        json_fail('Ce variant existe déjà dans le dossier de ce patient.', 409);
    db()->beginTransaction();
    q('INSERT INTO variants (patient_id,gene,chromosome,position,reference,alternative,rsid,hgvs,consequence,position_proteine,frequence_allelique,classification,niveau_revue,interpretation,source) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
      [$o['patient_id'], $o['gene'], $o['chromosome'], $o['position'], $o['reference'], $o['alternative'], $o['rsid'], $o['hgvs'], $o['consequence'], $o['position_proteine'], $o['frequence_allelique'], $cls, 1, $o['interpretation'], 'manuel']);
    $id = (int) db()->lastInsertId();
    add_history($id, (int) $u['id'], null, $cls, 'Création manuelle du variant.');
    db()->commit();
    log_activity('variant_cree', 'variant', $id, "{$o['gene']} {$o['chromosome']}:{$o['position']}");
    json_out(['ok' => true, 'id' => $id], 201);
}

if ($m === 'PUT') {
    require_api('variant.edit');
    $d = json_in(); $id = (int) ($d['id'] ?? 0);
    $cur = fetch_one('SELECT id FROM variants WHERE id = ?', [$id]); if (!$cur) json_fail('Variant introuvable.', 404);
    if (array_key_exists('niveau_revue', $d) && count($d) <= 3) {
        $n = max(1, min(4, (int) $d['niveau_revue']));
        q('UPDATE variants SET niveau_revue = ? WHERE id = ?', [$n, $id]);
        log_activity('variant_revue', 'variant', $id, "niveau $n");
        json_out(['ok' => true, 'niveau_revue' => $n]);
    }
    [$o, $err] = variant_input($d, false);
    if ($err) json_fail(implode(' ', $err), 422, ['errors' => $err]);
    q('UPDATE variants SET gene=?, rsid=?, hgvs=?, consequence=?, position_proteine=?, frequence_allelique=?, interpretation=? WHERE id=?',
      [$o['gene'], $o['rsid'], $o['hgvs'], $o['consequence'], $o['position_proteine'], $o['frequence_allelique'], $o['interpretation'], $id]);
    log_activity('variant_modifie', 'variant', $id);
    json_out(['ok' => true]);
}

if ($m === 'DELETE') {
    if (!is_admin()) json_fail('Seul un administrateur peut supprimer un variant.', 403);
    require_api('variant.delete');
    $id = (int) (json_in()['id'] ?? $_GET['id'] ?? 0);
    $c = q('DELETE FROM variants WHERE id = ?', [$id])->rowCount();
    if (!$c) json_fail('Variant introuvable.', 404);
    log_activity('variant_supprime', 'variant', $id);
    json_out(['ok' => true]);
}
json_fail('Méthode non supportée.', 405);
