<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
require_api('history.view');
$f = ['q' => s($_GET['q'] ?? '', 60), 'user_id' => $_GET['user_id'] ?? '', 'patient_id' => $_GET['patient_id'] ?? '', 'variant_id' => $_GET['variant_id'] ?? '', 'type' => $_GET['type'] ?? '', 'from' => $_GET['from'] ?? '', 'to' => $_GET['to'] ?? ''];
if (($_GET['format'] ?? '') === 'csv') {
    $r = history_query($f, 1, 15, true);
    header_remove('Content-Type'); header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="historique_variants_' . date('Ymd') . '.csv"');
    echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w');
    fputcsv($o, ['Date', 'Patient', 'Gène', 'Chromosome', 'Position', 'Ancienne classification', 'Nouvelle classification', 'Utilisateur', 'Commentaire'], ';');
    foreach ($r['items'] as $i) fputcsv($o, [fmt_date($i['date_modification'], true), $i['patient_code'], $i['gene'], $i['chromosome'], $i['position'], class_label($i['ancienne']), class_label($i['nouvelle']), $i['utilisateur'], $i['commentaire']], ';');
    fclose($o); exit;
}
json_out(['ok' => true] + history_query($f, (int) ($_GET['page'] ?? 1), min(50, max(5, (int) ($_GET['per'] ?? 15)))));
