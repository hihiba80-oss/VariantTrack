<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
require_api('report.view');
$r = report_data((int) ($_GET['patient_id'] ?? 0));
if (!$r) json_fail('Patient introuvable.', 404);
if (($_GET['format'] ?? '') === 'csv') {
    header_remove('Content-Type'); header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="rapport_' . preg_replace('/[^A-Za-z0-9_-]/', '', $r['patient']['code']) . '.csv"');
    echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w');
    fputcsv($o, ['Patient', 'Gène', 'Chromosome', 'Position', 'Réf.', 'Alt.', 'HGVS', 'rsID', 'Conséquence', 'Fréquence allélique', 'Classification', 'Niveau de revue', 'Dernier commentaire'], ';');
    foreach ($r['variants'] as $v) fputcsv($o, [$r['patient']['code'], $v['gene'], $v['chromosome'], $v['position'], $v['reference'], $v['alternative'], $v['hgvs'], $v['rsid'], $v['consequence'], fmt_freq($v['frequence_allelique']), class_label($v['classification']), $v['niveau_revue'], $v['dernier_commentaire']], ';');
    fclose($o); log_activity('rapport_csv', 'patient', (int) $r['patient']['id']); exit;
}
json_out(['ok' => true] + $r);
