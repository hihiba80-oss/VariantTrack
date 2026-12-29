<?php
/**
 * Parseur de fichiers VCF simplifiés.
 * Colonnes attendues : CHROM POS ID REF ALT QUAL FILTER INFO (séparées par tabulations ou espaces).
 * INFO reconnu : GENE= / SYMBOL= / GENEINFO=GENE:id, CLNSIG=, AF=, HGVS= / CLNHGVS=, PROT= / PROTEIN_POS=, RS= / RSID=, CSQ=.
 */
function vcf_parse(string $content): array
{
    $out = ['variants' => [], 'errors' => [], 'total' => 0, 'has_header' => false];
    $lines = preg_split('/\r\n|\r|\n/', $content);
    foreach ($lines as $i => $line) {
        $n = $i + 1;
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '##')) continue;
        if (str_starts_with($line, '#')) { $out['has_header'] = true; continue; }
        $out['total']++;
        if ($out['total'] > MAX_VCF_VARIANTS) { $out['errors'][] = "Limite de " . MAX_VCF_VARIANTS . " variants dépassée : lignes suivantes ignorées."; break; }
        $c = preg_split('/\t|\s{2,}| /', $line, 8, PREG_SPLIT_NO_EMPTY);
        if (count($c) < 5) { $out['errors'][] = "Ligne $n : au moins 5 colonnes requises (CHROM POS ID REF ALT)."; continue; }
        [$chrom, $pos, $id, $ref, $alts] = $c;
        $info = $c[7] ?? ($c[6] ?? '');
        $chrom = norm_chrom($chrom);
        if (!$chrom) { $out['errors'][] = "Ligne $n : chromosome invalide."; continue; }
        if (!ctype_digit($pos) || (int) $pos < 1) { $out['errors'][] = "Ligne $n : position invalide « $pos »."; continue; }
        $ref = strtoupper($ref);
        if (!preg_match('/^[ACGTN]{1,50}$/', $ref)) { $out['errors'][] = "Ligne $n : allèle de référence invalide « $ref »."; continue; }
        $kv = [];
        foreach (explode(';', $info) as $p) { $x = explode('=', $p, 2); if (count($x) === 2) $kv[strtoupper($x[0])] = $x[1]; }
        $gene = $kv['GENE'] ?? $kv['SYMBOL'] ?? null;
        if (!$gene && isset($kv['GENEINFO'])) $gene = explode(':', explode('|', $kv['GENEINFO'])[0])[0];
        $gene = $gene ? strtoupper(preg_replace('/[^A-Za-z0-9\-_.]/', '', $gene)) : null;
        $cls = vcf_class($kv['CLNSIG'] ?? '');
        $af = isset($kv['AF']) && is_numeric(explode(',', $kv['AF'])[0]) ? (float) explode(',', $kv['AF'])[0] : null;
        if ($af !== null && ($af < 0 || $af > 1)) $af = null;
        $rs = $kv['RS'] ?? $kv['RSID'] ?? (preg_match('/^rs\d+$/i', $id) ? $id : null);
        if ($rs && ctype_digit($rs)) $rs = 'rs' . $rs;
        foreach (explode(',', $alts) as $alt) {
            $alt = strtoupper($alt);
            if (!preg_match('/^[ACGTN]{1,50}$/', $alt)) { $out['errors'][] = "Ligne $n : allèle alternatif invalide « $alt »."; continue; }
            if ($alt === $ref) { $out['errors'][] = "Ligne $n : référence identique à l'alternatif."; continue; }
            $out['variants'][] = [
                'ligne' => $n, 'chromosome' => $chrom, 'position' => (int) $pos, 'reference' => $ref, 'alternative' => $alt,
                'gene' => $gene ?: null, 'classification' => $cls, 'frequence_allelique' => $af,
                'hgvs' => isset($kv['HGVS']) ? mb_substr($kv['HGVS'], 0, 120) : (isset($kv['CLNHGVS']) ? mb_substr($kv['CLNHGVS'], 0, 120) : null),
                'position_proteine' => isset($kv['PROT']) && ctype_digit($kv['PROT']) ? (int) $kv['PROT'] : (isset($kv['PROTEIN_POS']) && ctype_digit($kv['PROTEIN_POS']) ? (int) $kv['PROTEIN_POS'] : null),
                'rsid' => $rs && preg_match('/^rs\d+$/i', $rs) ? strtolower($rs) : null,
            ];
        }
    }
    return $out;
}
function vcf_class(string $sig): string
{
    $s = strtolower($sig);
    if (str_contains($s, 'uncertain') || str_contains($s, 'conflicting')) return 'vus';
    if (str_contains($s, 'pathogenic')) return 'pathogene';
    if (str_contains($s, 'benign')) return 'benin';
    return 'vus';
}
