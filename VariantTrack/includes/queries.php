<?php
/** Requêtes partagées entre les pages et l'API. */

function variant_where(array $f): array
{
    $w = ['1=1']; $p = [];
    if (!empty($f['q'])) {
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $f['q']) . '%';
        $w[] = '(v.gene LIKE ? OR v.hgvs LIKE ? OR v.rsid LIKE ? OR p.code LIKE ? OR CAST(v.position AS CHAR) LIKE ?)';
        array_push($p, $like, $like, $like, $like, $like);
    }
    if (!empty($f['patient_id'])) { $w[] = 'v.patient_id = ?'; $p[] = (int) $f['patient_id']; }
    if (!empty($f['gene'])) { $w[] = 'v.gene = ?'; $p[] = $f['gene']; }
    if (!empty($f['chromosome'])) { $w[] = 'v.chromosome = ?'; $p[] = $f['chromosome']; }
    return [$w, $p];
}

function variants_query(array $f, int $page = 1, int $per = 15, string $sort = 'date', string $dir = 'desc'): array
{
    [$w, $p] = variant_where($f);
    $join = 'FROM variants v JOIN patients p ON p.id = v.patient_id';
    $counts = ['all' => 0, 'pathogene' => 0, 'vus' => 0, 'benin' => 0];
    foreach (fetch_all("SELECT v.classification c, COUNT(*) n $join WHERE " . implode(' AND ', $w) . ' GROUP BY v.classification', $p) as $r) { $counts[$r['c']] = (int) $r['n']; $counts['all'] += (int) $r['n']; }
    if (!empty($f['classification']) && isset(CLASSES[$f['classification']])) { $w[] = 'v.classification = ?'; $p[] = $f['classification']; }
    $where = implode(' AND ', $w);
    $total = (int) fetch_val("SELECT COUNT(*) $join WHERE $where", $p);
    $pg = paginate($total, $page, $per);
    $cols = ['gene' => 'v.gene', 'position' => 'v.chromosome, v.position', 'classification' => 'v.classification', 'niveau' => 'v.niveau_revue', 'patient' => 'p.code', 'date' => 'v.updated_at'];
    $order = ($cols[$sort] ?? 'v.updated_at') . ($dir === 'asc' ? ' ASC' : ' DESC') . ', v.id DESC';
    $items = fetch_all("SELECT v.id, v.gene, v.chromosome, v.position, v.reference, v.alternative, v.classification, v.niveau_revue, v.hgvs, v.rsid, v.frequence_allelique, v.updated_at, p.id patient_id, p.code patient_code
        $join WHERE $where ORDER BY $order LIMIT {$pg['per']} OFFSET {$pg['offset']}", $p);
    return ['items' => $items, 'total' => $total, 'page' => $pg['page'], 'pages' => $pg['pages'], 'per' => $pg['per'], 'counts' => $counts];
}

function history_where(array $f): array
{
    $w = ['1=1']; $p = [];
    if (!empty($f['q'])) { $w[] = '(v.gene LIKE ? OR h.commentaire LIKE ?)'; $l = '%' . $f['q'] . '%'; array_push($p, $l, $l); }
    if (!empty($f['user_id'])) { $w[] = 'h.utilisateur_id = ?'; $p[] = (int) $f['user_id']; }
    if (!empty($f['patient_id'])) { $w[] = 'v.patient_id = ?'; $p[] = (int) $f['patient_id']; }
    if (!empty($f['variant_id'])) { $w[] = 'h.variant_id = ?'; $p[] = (int) $f['variant_id']; }
    if (($f['type'] ?? '') === 'changes') $w[] = '(h.ancienne_classification IS NULL OR h.ancienne_classification <> h.nouvelle_classification)';
    if (($f['type'] ?? '') === 'comments') $w[] = 'h.ancienne_classification = h.nouvelle_classification';
    if (!empty($f['from']) && valid_date($f['from'])) { $w[] = 'h.date_modification >= ?'; $p[] = $f['from'] . ' 00:00:00'; }
    if (!empty($f['to']) && valid_date($f['to'])) { $w[] = 'h.date_modification < DATE_ADD(?, INTERVAL 1 DAY)'; $p[] = $f['to']; }
    return [$w, $p];
}
function history_query(array $f, int $page = 1, int $per = 15, bool $all = false): array
{
    [$w, $p] = history_where($f);
    $from = 'FROM historique_classification h JOIN variants v ON v.id = h.variant_id JOIN patients pa ON pa.id = v.patient_id LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id';
    $where = implode(' AND ', $w);
    $total = (int) fetch_val("SELECT COUNT(*) $from WHERE $where", $p);
    $pg = paginate($total, $page, $per);
    $lim = $all ? 'LIMIT 20000' : "LIMIT {$pg['per']} OFFSET {$pg['offset']}";
    $items = fetch_all("SELECT h.id, h.variant_id, v.gene, v.position, v.chromosome, pa.code patient_code, h.ancienne_classification ancienne, h.nouvelle_classification nouvelle, h.date_modification, h.commentaire,
        CONCAT_WS(' ', u.prenom, u.nom) utilisateur $from WHERE $where ORDER BY h.date_modification DESC, h.id DESC $lim", $p);
    return ['items' => $items, 'total' => $total, 'page' => $pg['page'], 'pages' => $pg['pages']];
}

function stats_overview(): array
{
    $c = ['total' => 0, 'pathogene' => 0, 'vus' => 0, 'benin' => 0];
    foreach (fetch_all('SELECT classification c, COUNT(*) n FROM variants GROUP BY classification') as $r) { $c[$r['c']] = (int) $r['n']; $c['total'] += (int) $r['n']; }
    return [
        'counts' => $c,
        'patients' => (int) fetch_val('SELECT COUNT(*) FROM patients'),
        'to_review' => (int) fetch_val("SELECT COUNT(*) FROM variants WHERE classification = 'vus' AND niveau_revue < 3"),
        'imports_30j' => (int) fetch_val('SELECT COUNT(*) FROM imports WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)'),
        'recent' => history_query([], 1, 5)['items'],
        'genes' => array_column(fetch_all('SELECT gene FROM variants WHERE gene IS NOT NULL GROUP BY gene ORDER BY COUNT(*) DESC, gene LIMIT 30'), 'gene'),
        'top_genes' => fetch_all('SELECT gene, COUNT(*) n FROM variants WHERE gene IS NOT NULL GROUP BY gene ORDER BY n DESC LIMIT 5'),
    ];
}

function gene_track(string $gene): ?array
{
    $g = fetch_one('SELECT * FROM genes WHERE symbole = ?', [$gene]);
    $vars = fetch_all('SELECT v.id, v.position_proteine pos, v.classification, v.hgvs, p.code patient FROM variants v JOIN patients p ON p.id = v.patient_id WHERE v.gene = ? ORDER BY v.position_proteine', [$gene]);
    if (!$g && !$vars) return null;
    $len = $g ? (int) $g['longueur_aa'] : max(array_map(fn($v) => (int) $v['pos'], $vars) ?: [100]);
    return ['gene' => $gene, 'nom' => $g['nom_complet'] ?? null, 'chromosome' => $g['chromosome'] ?? null, 'length' => $len,
            'domains' => $g ? fetch_all('SELECT nom, debut, fin FROM gene_domaines WHERE gene = ? ORDER BY debut', [$gene]) : [],
            'variants' => array_values(array_filter($vars, fn($v) => $v['pos'] !== null)), 'unplaced' => count(array_filter($vars, fn($v) => $v['pos'] === null))];
}

function report_data(int $pid): ?array
{
    $p = fetch_one('SELECT * FROM patients WHERE id = ?', [$pid]); if (!$p) return null;
    $v = fetch_all('SELECT v.*, (SELECT h.commentaire FROM historique_classification h WHERE h.variant_id = v.id ORDER BY h.date_modification DESC, h.id DESC LIMIT 1) dernier_commentaire
                    FROM variants v WHERE v.patient_id = ? ORDER BY FIELD(v.classification,"pathogene","vus","benin"), v.gene, v.position', [$pid]);
    $c = ['pathogene' => 0, 'vus' => 0, 'benin' => 0]; foreach ($v as $x) $c[$x['classification']]++;
    return ['patient' => $p, 'variants' => $v, 'counts' => $c, 'total' => count($v)];
}

function add_history(int $variantId, ?int $uid, ?string $old, string $new, string $comment): void
{
    q('INSERT INTO historique_classification (variant_id, utilisateur_id, ancienne_classification, nouvelle_classification, commentaire) VALUES (?,?,?,?,?)', [$variantId, $uid, $old, $new, $comment]);
}
