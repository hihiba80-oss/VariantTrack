<?php
require_once __DIR__ . '/includes/bootstrap.php';
$sent = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_form();
    $email = mb_strtolower(s($_POST['email'] ?? '', 150));
    $u = filter_var($email, FILTER_VALIDATE_EMAIL) ? fetch_one('SELECT id FROM utilisateurs WHERE email = ?', [$email]) : null;
    if ($u) log_activity('demande_reinit_mdp', 'utilisateur', (int) $u['id'], $email, null);
    $sent = true;
}
page_start('Mot de passe oublié', '', 'auth-page');
?>
<section class="card center-card">
  <h1 class="h-serif">Mot de passe oublié</h1>
  <?php if ($sent): ?>
    <div class="alert a-ok">Si cette adresse correspond à un compte, une demande de réinitialisation a été transmise aux administrateurs.</div>
    <p class="muted">Ils vous communiqueront un mot de passe temporaire (menu Utilisateurs → Modifier → Réinitialiser le mot de passe).</p>
  <?php else: ?>
    <p class="muted">Saisissez votre adresse e-mail : un administrateur réinitialisera votre accès.</p>
    <form method="post"><?= csrf_field() ?><label class="f">Adresse e-mail<input type="email" name="email" required autofocus></label><button class="btn block" type="submit">Envoyer la demande</button></form>
  <?php endif; ?>
  <p class="small"><a href="<?= url('login.php') ?>">Retour à la connexion</a></p>
</section>
<?php page_end();
