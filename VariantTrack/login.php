<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('dashboard.php');
$error = null; $email = ''; $role = $_POST['role'] ?? 'geneticien';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_form();
    $email = s($_POST['email'] ?? '', 150);
    if (!isset(ROLES[$role])) $role = 'geneticien';
    $r = attempt_login($email, (string) ($_POST['password'] ?? ''), $role);
    if ($r['ok']) { $next = $_SESSION['next'] ?? null; unset($_SESSION['next']); redirect($next && str_starts_with($next, BASE_URL . '/') && !str_contains($next, 'login.php') ? $next : 'dashboard.php'); }
    $error = $r['error'];
}
page_start('Connexion', '', 'auth-page');
?>
<section class="auth">
  <aside class="auth-art" style="background-image:linear-gradient(180deg,rgba(11,42,60,0) 40%,rgba(11,42,60,.78)),url('<?= url('assets/img/analyse-hologramme.jpg') ?>')">
    <a class="logo light" href="<?= url('index.php') ?>"><span>◈</span> <?= APP_NAME ?></a>
    <p class="h-serif">Chaque variant, une décision documentée.</p>
  </aside>
  <div class="auth-card card">
    <p class="kicker">Votre espace</p>
    <h1 class="h-serif">Connexion</h1>
    <p class="muted">Accédez à votre suivi des variants.</p>
    <?php if ($error): ?><div class="alert a-err" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <fieldset class="seg" aria-label="Profil">
        <?php foreach (ROLES as $k => $lbl): ?>
          <label><input type="radio" name="role" value="<?= $k ?>" <?= $role === $k ? 'checked' : '' ?>><span><?= e($lbl) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <label class="f">Adresse e-mail<input type="email" name="email" value="<?= e($email) ?>" placeholder="exemple@laboratoire.ma" autocomplete="username" required autofocus></label>
      <label class="f">Mot de passe<input type="password" name="password" placeholder="••••••••" autocomplete="current-password" required></label>
      <p class="right"><a href="<?= url('forgot.php') ?>">Mot de passe oublié ?</a></p>
      <button class="btn block" type="submit">Se connecter</button>
    </form>
    <p class="small muted center">Pas encore de compte ? <a href="<?= url('register.php') ?>">Demander l'accès</a></p>
  </div>
</section>
<?php page_end();
