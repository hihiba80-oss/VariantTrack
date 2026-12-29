<?php
define('IS_API', true);
require_once __DIR__ . '/../includes/bootstrap.php';
require_api('variant.view');
if (isset($_GET['gene'])) {
    $t = gene_track(strtoupper(s($_GET['gene'], 20)));
    if (!$t) json_fail('Aucune donnée pour ce gène.', 404);
    json_out(['ok' => true, 'track' => $t]);
}
json_out(['ok' => true] + stats_overview());
