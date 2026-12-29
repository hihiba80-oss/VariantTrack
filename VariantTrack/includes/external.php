<?php
/**
 * Clients des APIs externes : Ensembl REST, NCBI ClinVar (E-utilities), gnomAD GraphQL.
 * Chaque appel : timeout, gestion d'erreur propre, cache MySQL (table cache_api).
 * Aucune fonction ne lève d'exception : elles renvoient ['ok'=>bool, 'data'=>..., 'error'=>...].
 */
function http_call(string $method, string $url, ?array $json = null, array $headers = []): array
{
    if (!function_exists('curl_init')) return ['ok' => false, 'error' => "Extension cURL absente : activez extension=curl dans php.ini (XAMPP)."];
    $ch = curl_init($url);
    $h = array_merge(['Accept: application/json', 'User-Agent: VariantTrack/' . APP_VERSION . ''], $headers);
    $opts = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => API_TIMEOUT, CURLOPT_CONNECTTIMEOUT => 6, CURLOPT_FOLLOWLOCATION => true,
             CURLOPT_SSL_VERIFYPEER => SSL_VERIFY, CURLOPT_SSL_VERIFYHOST => SSL_VERIFY ? 2 : 0, CURLOPT_CUSTOMREQUEST => $method];
    if ($json !== null) { $opts[CURLOPT_POSTFIELDS] = json_encode($json); $h[] = 'Content-Type: application/json'; }
    $opts[CURLOPT_HTTPHEADER] = $h;
    curl_setopt_array($ch, $opts);
    $body = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    if ($body === false) return ['ok' => false, 'error' => 'Service injoignable (' . ($err ?: 'erreur réseau') . ').', 'code' => 0];
    $data = json_decode($body, true);
    if ($code >= 400) {
        $msg = is_array($data) ? ($data['error'] ?? $data['message'] ?? null) : null;
        return ['ok' => false, 'error' => "HTTP $code" . ($msg ? " : " . (is_string($msg) ? $msg : json_encode($msg)) : ''), 'code' => $code];
    }
    if ($data === null && trim($body) !== 'null') return ['ok' => false, 'error' => 'Réponse non JSON du service.', 'code' => $code];
    return ['ok' => true, 'data' => $data, 'code' => $code];
}

function cache_get(string $key)
{
    $r = fetch_one('SELECT contenu FROM cache_api WHERE cle = ? AND expire_le > NOW()', [$key]);
    return $r ? json_decode($r['contenu'], true) : null;
}
function cache_set(string $key, string $source, $data, int $ttl = CACHE_TTL): void
{
    q('REPLACE INTO cache_api (cle, source, contenu, expire_le) VALUES (?,?,?, DATE_ADD(NOW(), INTERVAL ? SECOND))', [$key, $source, json_encode($data, JSON_UNESCAPED_UNICODE), $ttl]);
}

/** Annotation VEP en lot (POST /vep/human/region, max 200 variants). Clé du résultat : id du variant. */
function ensembl_vep_batch(array $variants): array
{
    $variants = array_slice($variants, 0, 200);
    $lines = []; foreach ($variants as $v) $lines[] = "{$v['chromosome']} {$v['position']} vt{$v['id']} {$v['reference']} {$v['alternative']} . . .";
    if (!$lines) return ['ok' => true, 'data' => []];
    $r = http_call('POST', ENSEMBL_BASE . '/vep/human/region?hgvs=1&canonical=1&protein=1&variant_class=1', ['variants' => $lines]);
    if (!$r['ok']) return $r;
    $out = [];
    foreach ($r['data'] as $x) {
        $id = isset($x['id']) ? (int) ltrim($x['id'], 'vt') : null; if (!$id) continue;
        $tc = $x['transcript_consequences'] ?? [];
        $best = null;
        foreach ($tc as $t) if (!empty($t['canonical']) && !empty($t['gene_symbol'])) { $best = $t; break; }
        if (!$best) foreach ($tc as $t) if (!empty($t['gene_symbol'])) { $best = $t; break; }
        $rs = null; foreach ($x['colocated_variants'] ?? [] as $c) if (isset($c['id']) && preg_match('/^rs\d+$/', $c['id'])) { $rs = $c['id']; break; }
        $out[$id] = [
            'gene' => $best['gene_symbol'] ?? null,
            'consequence' => $x['most_severe_consequence'] ?? null,
            'impact' => $best['impact'] ?? null,
            'hgvsc' => isset($best['hgvsc']) ? preg_replace('/^.*:/', '', $best['hgvsc']) : null,
            'hgvsp' => isset($best['hgvsp']) ? preg_replace('/^.*:/', '', $best['hgvsp']) : null,
            'protein_start' => $best['protein_start'] ?? null,
            'transcript' => $best['transcript_id'] ?? null,
            'rsid' => $rs,
            'variant_class' => $x['variant_class'] ?? null,
        ];
    }
    return ['ok' => true, 'data' => $out];
}

function ensembl_gene(string $symbol): array
{
    $key = 'ens_gene_' . strtoupper($symbol);
    if (($c = cache_get($key)) !== null) return ['ok' => true, 'data' => $c, 'cached' => true];
    $r = http_call('GET', ENSEMBL_BASE . '/lookup/symbol/homo_sapiens/' . rawurlencode($symbol) . '?content-type=application/json');
    if (!$r['ok']) return $r;
    $d = $r['data'];
    $data = ['id' => $d['id'] ?? null, 'description' => isset($d['description']) ? preg_replace('/\s*\[.*\]$/', '', $d['description']) : null,
             'biotype' => $d['biotype'] ?? null, 'chromosome' => $d['seq_region_name'] ?? null, 'start' => $d['start'] ?? null, 'end' => $d['end'] ?? null,
             'strand' => $d['strand'] ?? null, 'assembly' => $d['assembly_name'] ?? ASSEMBLY];
    cache_set($key, 'ensembl', $data, 7 * 86400);
    return ['ok' => true, 'data' => $data];
}

function ensembl_sequence(string $chrom, int $pos, int $flank = 12): array
{
    $key = "ens_seq_{$chrom}_{$pos}_$flank";
    if (($c = cache_get($key)) !== null) return ['ok' => true, 'data' => $c, 'cached' => true];
    $s = max(1, $pos - $flank); $e = $pos + $flank;
    $r = http_call('GET', ENSEMBL_BASE . "/sequence/region/human/{$chrom}:{$s}..{$e}:1?content-type=application/json");
    if (!$r['ok']) return $r;
    $seq = $r['data']['seq'] ?? '';
    $data = ['seq' => $seq, 'start' => $s, 'index' => $pos - $s];
    cache_set($key, 'ensembl', $data, 30 * 86400);
    return ['ok' => true, 'data' => $data];
}

function clinvar_lookup(string $chrom, int $pos): array
{
    $key = "clinvar_{$chrom}_{$pos}_" . ASSEMBLY;
    if (($c = cache_get($key)) !== null) return ['ok' => true, 'data' => $c, 'cached' => true];
    $field = ASSEMBLY === 'GRCh37' ? 'chrpos37' : 'chrpos38';
    $term = rawurlencode("{$chrom}[chr] AND {$pos}[{$field}]");
    $s = http_call('GET', NCBI_BASE . "/esearch.fcgi?db=clinvar&retmode=json&retmax=5&term=$term");
    if (!$s['ok']) return $s;
    $ids = $s['data']['esearchresult']['idlist'] ?? [];
    if (!$ids) { $data = ['found' => false, 'entries' => []]; cache_set($key, 'clinvar', $data, 6 * 3600); return ['ok' => true, 'data' => $data]; }
    $m = http_call('GET', NCBI_BASE . '/esummary.fcgi?db=clinvar&retmode=json&id=' . implode(',', $ids));
    if (!$m['ok']) return $m;
    $entries = [];
    foreach ($ids as $id) {
        $r = $m['data']['result'][$id] ?? null; if (!$r) continue;
        $cls = $r['germline_classification'] ?? $r['clinical_significance'] ?? [];
        $traits = [];
        foreach (($cls['trait_set'] ?? []) as $t) if (!empty($t['trait_name'])) $traits[] = $t['trait_name'];
        $entries[] = ['uid' => $id, 'titre' => $r['title'] ?? null, 'signification' => $cls['description'] ?? null,
                      'revue' => $cls['review_status'] ?? null, 'maladies' => array_slice($traits, 0, 4),
                      'url' => 'https://www.ncbi.nlm.nih.gov/clinvar/variation/' . ($r['uid'] ?? $id) . '/'];
    }
    $data = ['found' => (bool) $entries, 'entries' => $entries];
    cache_set($key, 'clinvar', $data);
    return ['ok' => true, 'data' => $data];
}
/** Convertit une signification ClinVar en classification VariantTrack. */
function clinvar_to_class(?string $sig): ?string
{
    if (!$sig) return null; $s = strtolower($sig);
    if (str_contains($s, 'conflicting') || str_contains($s, 'uncertain')) return 'vus';
    if (str_contains($s, 'pathogenic')) return 'pathogene';
    if (str_contains($s, 'benign')) return 'benin';
    return null;
}

function gnomad_lookup(string $chrom, int $pos, string $ref, string $alt): array
{
    $vid = "$chrom-$pos-$ref-$alt";
    $key = 'gnomad_' . GNOMAD_DATASET . '_' . $vid;
    if (($c = cache_get($key)) !== null) return ['ok' => true, 'data' => $c, 'cached' => true];
    $query = 'query($id:String!,$ds:DatasetId!){ variant(variantId:$id, dataset:$ds){ variantId rsid exome{ac an ac_hom} genome{ac an ac_hom} } }';
    $r = http_call('POST', GNOMAD_URL, ['query' => $query, 'variables' => ['id' => $vid, 'ds' => GNOMAD_DATASET]]);
    if (!$r['ok']) return $r;
    if (!empty($r['data']['errors']) && empty($r['data']['data']['variant'])) {
        $msg = $r['data']['errors'][0]['message'] ?? 'Erreur gnomAD';
        if (stripos($msg, 'not found') !== false) { $data = ['found' => false]; cache_set($key, 'gnomad', $data, 6 * 3600); return ['ok' => true, 'data' => $data]; }
        return ['ok' => false, 'error' => $msg];
    }
    $v = $r['data']['data']['variant'] ?? null;
    if (!$v) { $data = ['found' => false]; cache_set($key, 'gnomad', $data, 6 * 3600); return ['ok' => true, 'data' => $data]; }
    $ac = (int) ($v['exome']['ac'] ?? 0) + (int) ($v['genome']['ac'] ?? 0);
    $an = (int) ($v['exome']['an'] ?? 0) + (int) ($v['genome']['an'] ?? 0);
    $data = ['found' => true, 'variant_id' => $v['variantId'], 'ac' => $ac, 'an' => $an, 'af' => $an > 0 ? $ac / $an : null,
             'hom' => (int) ($v['exome']['ac_hom'] ?? 0) + (int) ($v['genome']['ac_hom'] ?? 0), 'rsid' => $v['rsid'] ?? null, 'dataset' => GNOMAD_DATASET];
    cache_set($key, 'gnomad', $data);
    return ['ok' => true, 'data' => $data];
}

/** Test rapide de disponibilité des trois services (page « Sources de données »). */
function ping_services(): array
{
    $t = function (string $name, callable $fn) { $s = microtime(true); $r = $fn(); return ['name' => $name, 'ok' => $r['ok'], 'ms' => (int) ((microtime(true) - $s) * 1000), 'error' => $r['error'] ?? null]; };
    return [
        $t('Ensembl REST', fn() => http_call('GET', ENSEMBL_BASE . '/info/ping?content-type=application/json')),
        $t('NCBI ClinVar', fn() => http_call('GET', NCBI_BASE . '/einfo.fcgi?db=clinvar&retmode=json')),
        $t('gnomAD', fn() => http_call('POST', GNOMAD_URL, ['query' => '{ meta { browser_version } }'])),
    ];
}
