<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/external.php';
$m = $_SERVER['REQUEST_METHOD'];
$apply = $m === 'POST';
$u = require_api($apply ? 'variant.annotate' : 'variant.view');
$d = $apply ? json_in() : $_GET;
$id = (int) ($d['variant_id'] ?? 0);
$v = fetch_one('SELECT * FROM variants WHERE id = ?', [$id]);
if (!$v) json_fail('Variant introuvable.', 404);
@set_time_limit(60);

$out = ['ok' => true, 'sources' => []];
$vep = ensembl_vep_batch([$v]);
$out['sources']['ensembl'] = $vep['ok'] ? ['ok' => true, 'data' => $vep['data'][$id] ?? null] : ['ok' => false, 'error' => $vep['error']];
$gene = $out['sources']['ensembl']['data']['gene'] ?? $v['gene'];
$out['sources']['gene'] = $gene ? ensembl_gene($gene) : ['ok' => false, 'error' => 'Gène inconnu.'];
$cv = clinvar_lookup($v['chromosome'], (int) $v['position']);
if ($cv['ok']) { $cv['suggestion'] = clinvar_to_class($cv['data']['entries'][0]['signification'] ?? null); }
$out['sources']['clinvar'] = $cv;
$out['sources']['gnomad'] = gnomad_lookup($v['chromosome'], (int) $v['position'], $v['reference'], $v['alternative']);

if ($apply) {
    $a = $out['sources']['ensembl']['data'] ?? null; $g = $out['sources']['gnomad']['data'] ?? null;
    if (!$a && empty($g['found'])) json_fail('Aucune donnée exploitable reçue des APIs : rien n\'a été modifié.', 502, $out);
    $freq = !empty($g['found']) && $g['af'] !== null ? round((float) $g['af'], 7) : null;
    q('UPDATE variants SET gene = COALESCE(?, gene), hgvs = COALESCE(?, hgvs), consequence = COALESCE(?, consequence), position_proteine = COALESCE(?, position_proteine),
         rsid = COALESCE(?, rsid), frequence_allelique = COALESCE(?, frequence_allelique), niveau_revue = GREATEST(niveau_revue, 2) WHERE id = ?',
      [$a['gene'] ?? null, $a['hgvsc'] ?? null, $a['consequence'] ?? null, $a['protein_start'] ?? null, $a['rsid'] ?? ($g['rsid'] ?? null), $freq, $id]);
    log_activity('variant_annote', 'variant', $id, 'Ensembl/gnomAD appliqués');
    $out['applied'] = true;
}
json_out($out);
