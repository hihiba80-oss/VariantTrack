<?php
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path): never { header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path))); exit; }

const CLASSES = [
    'pathogene' => ['label' => 'Pathogène', 'css' => 'red'],
    'vus'       => ['label' => 'VUS',       'css' => 'amber'],
    'benin'     => ['label' => 'Bénin',     'css' => 'green'],
];
const ROLES = ['geneticien' => 'Généticien', 'medecin' => 'Médecin', 'administrateur' => 'Administrateur'];
const STATUTS = ['actif' => 'Actif', 'invite' => 'Invité', 'en_attente' => 'En attente', 'suspendu' => 'Suspendu'];

function class_label(?string $c): string { return $c && isset(CLASSES[$c]) ? CLASSES[$c]['label'] : '—'; }
function badge(?string $c): string
{
    if (!$c || !isset(CLASSES[$c])) return '<span class="muted">—</span>';
    return '<span class="badge b-' . CLASSES[$c]['css'] . '"><i></i>' . e(CLASSES[$c]['label']) . '</span>';
}
function stars(int $n): string
{
    $n = max(0, min(4, $n));
    return '<span class="stars" title="Niveau de revue ' . $n . '/4" aria-label="Niveau de revue ' . $n . ' sur 4">' . str_repeat('★', $n) . '<span>' . str_repeat('★', 4 - $n) . '</span></span>';
}
function fmt_date(?string $utc, bool $time = false): string
{
    if (!$utc) return '—';
    $d = new DateTime($utc, new DateTimeZone('UTC')); $d->setTimezone(new DateTimeZone(date_default_timezone_get()));
    return $d->format($time ? 'd/m/Y H:i' : 'd/m/Y');
}
function fmt_freq($f): string { return $f === null || $f === '' ? '—' : rtrim(rtrim(number_format((float) $f, 6, ',', ''), '0'), ','); }
function initials(string $nom, string $prenom = ''): string { return mb_strtoupper(mb_substr($prenom ?: $nom, 0, 1) . mb_substr($prenom ? $nom : (explode(' ', $nom)[1] ?? ''), 0, 1)); }
function full_name(array $u): string { return trim(($u['prenom'] ?? '') . ' ' . ($u['nom'] ?? '')); }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function csrf_token(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_valid(?string $t): bool { return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t); }
function csrf_check_form(): void
{
    if (!csrf_valid($_POST['_csrf'] ?? null)) { http_response_code(419); exit('Session expirée ou formulaire invalide. Rechargez la page.'); }
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function json_fail(string $msg, int $code = 400, array $extra = []): never { json_out(['ok' => false, 'error' => $msg] + $extra, $code); }
function json_in(): array
{
    $raw = file_get_contents('php://input');
    if ($raw !== '' && $raw !== false) { $d = json_decode($raw, true); if (is_array($d)) return $d; }
    return $_POST;
}

function s(?string $v, int $max = 255): string { return mb_substr(trim((string) $v), 0, $max); }
function valid_date(?string $d): bool { if (!$d) return false; $x = DateTime::createFromFormat('Y-m-d', $d); return $x && $x->format('Y-m-d') === $d && $d <= date('Y-m-d'); }
function strong_password(string $p): bool { return strlen($p) >= 8 && preg_match('/[A-Za-z]/', $p) && preg_match('/\d/', $p); }
function norm_chrom(string $c): ?string
{
    $c = strtoupper(preg_replace('/^CHR/i', '', trim($c)));
    if ($c === 'M') $c = 'MT';
    return preg_match('/^(?:[1-9]|1\d|2[0-2]|X|Y|MT)$/', $c) ? $c : null;
}

function log_activity(string $action, ?string $entity = null, ?int $id = null, ?string $details = null, ?int $uid = null): void
{
    try {
        q('INSERT INTO journal_activite (utilisateur_id, action, entite, entite_id, details, ip) VALUES (?,?,?,?,?,?)',
          [$uid ?? ($_SESSION['uid'] ?? null), $action, $entity, $id, $details ? mb_substr($details, 0, 500) : null, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $e) {  }
}

function paginate(int $total, int $page, int $per): array
{
    $pages = max(1, (int) ceil($total / $per)); $page = max(1, min($page, $pages));
    return ['page' => $page, 'pages' => $pages, 'per' => $per, 'total' => $total, 'offset' => ($page - 1) * $per];
}
function pager_html(array $p, array $query = []): string
{
    if ($p['pages'] <= 1) return '';
    $link = fn($n, $t, $cls = '') => '<a class="pg ' . $cls . '" href="?' . e(http_build_query($query + ['page' => $n])) . '">' . $t . '</a>';
    $h = '<nav class="pager" aria-label="Pagination">';
    if ($p['page'] > 1) $h .= $link($p['page'] - 1, '‹');
    for ($i = max(1, $p['page'] - 2); $i <= min($p['pages'], $p['page'] + 2); $i++) $h .= $link($i, $i, $i === $p['page'] ? 'on' : '');
    if ($p['page'] < $p['pages']) $h .= $link($p['page'] + 1, '›');
    return $h . '</nav>';
}
