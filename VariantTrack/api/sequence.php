<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/external.php';
require_api('variant.view');
$chrom = norm_chrom((string) ($_GET['chrom'] ?? ''));
$pos = (int) ($_GET['pos'] ?? 0);
if (!$chrom || $pos < 1) json_fail('Paramètres chrom et pos invalides.', 422);
$r = ensembl_sequence($chrom, $pos, 12);
if (!$r['ok']) json_fail('Ensembl : ' . $r['error'], 502);
json_out(['ok' => true, 'sequence' => $r['data']]);
