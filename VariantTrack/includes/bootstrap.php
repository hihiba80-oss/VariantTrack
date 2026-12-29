<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/queries.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
start_session();
if (defined('IS_API')) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    set_exception_handler(function (Throwable $e) {
        error_log('[VariantTrack] ' . $e->getMessage());
        json_fail('Erreur serveur : ' . (str_contains($e->getMessage(), 'SQLSTATE') ? 'base de données' : $e->getMessage()), 500);
    });
} else {
    set_exception_handler(function (Throwable $e) {
        error_log('[VariantTrack] ' . $e->getMessage());
        http_response_code(500);
        render_error(500, 'Erreur serveur', 'Une erreur est survenue. Consultez le journal d\'erreurs PHP (xampp/apache/logs/error.log).');
    });
}
