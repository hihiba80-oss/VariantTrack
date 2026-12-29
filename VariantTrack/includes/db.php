<?php
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
    } catch (PDOException $e) {
        http_response_code(500);
        $msg = 'Connexion MySQL impossible. Vérifiez que MySQL est démarré dans XAMPP, que la base "' . DB_NAME . '" est importée et les identifiants de includes/config.php.';
        if (defined('IS_API')) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => false, 'error' => $msg]); }
        else { header('Content-Type: text/html; charset=utf-8'); echo '<!doctype html><meta charset="utf-8"><body style="font-family:system-ui;padding:3rem;max-width:40rem"><h1>Base de données indisponible</h1><p>' . htmlspecialchars($msg) . '</p></body>'; }
        exit;
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function fetch_all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function fetch_one(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function fetch_val(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }
