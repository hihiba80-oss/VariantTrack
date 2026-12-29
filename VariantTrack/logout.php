<?php
require_once __DIR__ . '/includes/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_valid($_POST['_csrf'] ?? null)) {
    log_activity('logout', 'utilisateur', $_SESSION['uid'] ?? null);
    $_SESSION = []; session_destroy(); start_session(); flash('ok', 'Vous êtes déconnecté.');
}
redirect('login.php');
