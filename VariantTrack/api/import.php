<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/vcf.php';
require_once __DIR__ . '/../includes/external.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_fail('Méthode non supportée.', 405);
$u = require_api('variant.import');

$pid = (int) ($_POST['patient_id'] ?? 0);
$patient = fetch_one('SELECT id, code FROM patients WHERE id = ?', [$pid]);
if (!$patient) json_fail('Choisissez un patient valide.', 422);
$f = $_FILES['fichier'] ?? null;
if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) json_fail('Aucun fichier reçu.', 422);
if ($f['error'] !== UPLOAD_ERR_OK) json_fail($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE ? 'Fichier trop volumineux (upload_max_filesize de php.ini).' : 'Échec du téléversement (code ' . $f['error'] . ').', 422);
if ($f['size'] > UPLOAD_MAX_BYTES) json_fail('Fichier trop volumineux (5 Mo maximum).', 422);
$ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
if (!in_array($ext, ['vcf', 'txt'], true)) json_fail('Format non pris en charge : utilisez un fichier .vcf.', 422);
$content = file_get_contents($f['tmp_name']);
if ($content === false) json_fail('Fichier illisible.', 422);
if (!mb_check_encoding($content, 'UTF-8')) $content = mb_convert_encoding($content, 'UTF-8', 'ISO-8859-1');

$parsed = vcf_parse($content);
if (!$parsed['variants']) json_fail('Aucun variant valide dans ce fichier.', 422, ['errors' => array_slice($parsed['errors'], 0, 20)]);

$annotate = !empty($_POST['annoter']);
$name = mb_substr(basename($f['name']), 0, 200);
db()->beginTransaction();
q('INSERT INTO imports (patient_id, utilisateur_id, nom_fichier, lignes_total) VALUES (?,?,?,?)', [$pid, $u['id'], $name, $parsed['total']]);
$impId = (int) db()->lastInsertId();
$ins = db()->prepare('INSERT IGNORE INTO variants (patient_id,gene,chromosome,position,reference,alternative,rsid,hgvs,position_proteine,frequence_allelique,classification,niveau_revue,source,import_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,1,?,?)');
$new = []; $dup = 0;
foreach ($parsed['variants'] as $v) {
    $ins->execute([$pid, $v['gene'], $v['chromosome'], $v['position'], $v['reference'], $v['alternative'], $v['rsid'], $v['hgvs'], $v['position_proteine'], $v['frequence_allelique'], $v['classification'], 'import', $impId]);
    if ($ins->rowCount() === 1) {
        $id = (int) db()->lastInsertId(); $v['id'] = $id; $new[] = $v;
        add_history($id, (int) $u['id'], null, $v['classification'], "Classification initiale à l'import.");
    } else $dup++;
}
$nerr = count($parsed['errors']);
q('UPDATE imports SET importes=?, doublons=?, erreurs=?, details=? WHERE id=?', [count($new), $dup, $nerr, $nerr ? implode("\n", array_slice($parsed['errors'], 0, 50)) : null, $impId]);
db()->commit();

$annotated = 0; $annErr = null;
if ($annotate && $new) {
    $r = ensembl_vep_batch($new);
    if ($r['ok']) {
        foreach ($r['data'] as $id => $a) {
            q('UPDATE variants SET gene = COALESCE(gene, ?), hgvs = COALESCE(hgvs, ?), consequence = ?, position_proteine = COALESCE(position_proteine, ?), rsid = COALESCE(rsid, ?), niveau_revue = GREATEST(niveau_revue, 2) WHERE id = ?',
              [$a['gene'], $a['hgvsc'], $a['consequence'], $a['protein_start'], $a['rsid'], $id]);
            $annotated++;
        }
        q('UPDATE imports SET annotes = ? WHERE id = ?', [$annotated, $impId]);
    } else $annErr = $r['error'];
}
log_activity('import_vcf', 'patient', $pid, "$name : " . count($new) . " importés, $dup doublons, $nerr erreurs");
json_out(['ok' => true, 'import_id' => $impId, 'patient' => $patient['code'], 'lignes' => $parsed['total'], 'importes' => count($new), 'doublons' => $dup,
          'erreurs' => $nerr, 'messages_erreur' => array_slice($parsed['errors'], 0, 20), 'annotes' => $annotated, 'erreur_annotation' => $annErr], 201);
