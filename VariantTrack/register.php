<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (current_user()) redirect('dashboard.php');
$errors = []; $v = ['nom' => '', 'prenom' => '', 'email' => '', 'role' => 'medecin'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check_form();
    $v = ['nom' => s($_POST['nom'] ?? '', 80), 'prenom' => s($_POST['prenom'] ?? '', 80), 'email' => mb_strtolower(s($_POST['email'] ?? '', 150)), 'role' => $_POST['role'] ?? ''];
    if ($v['nom'] === '' || $v['prenom'] === '') $errors[] = 'Nom et prénom obligatoires.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Adresse e-mail invalide.';
    if (!in_array($v['role'], ['geneticien', 'medecin'], true)) $errors[] = 'Profil invalide.';
    if (!strong_password((string) ($_POST['password'] ?? ''))) $errors[] = 'Mot de passe : 8 caractères minimum avec lettres et chiffres.';
    if (($_POST['password'] ?? '') !== ($_POST['password2'] ?? null)) $errors[] = 'La confirmation du mot de passe ne correspond pas.';
    if (!$errors && fetch_val('SELECT id FROM utilisateurs WHERE email = ?', [$v['email']])) $errors[] = 'Cette adresse e-mail est déjà utilisée.';
    if (!$errors) {
        q("INSERT INTO utilisateurs (nom,prenom,email,mot_de_passe,role,statut) VALUES (?,?,?,?,?, 'en_attente')", [$v['nom'], $v['prenom'], $v['email'], password_hash($_POST['password'], PASSWORD_DEFAULT), $v['role']]);
        log_activity('demande_acces', 'utilisateur', (int) db()->lastInsertId(), $v['email'] . ' (' . $v['role'] . ')', null);
        flash('ok', "Demande envoyée. Un administrateur doit valider votre compte avant votre première connexion.");
        redirect('login.php');
    }
}
page_start("Demander l'accès", '', 'auth-page');
?>
<section class="auth">
  <aside class="auth-art" style="background-image:linear-gradient(180deg,rgba(11,42,60,0) 40%,rgba(11,42,60,.78)),url('<?= url('assets/img/chercheuse-adn.jpg') ?>')">
    <a class="logo light" href="<?= url('index.php') ?>"><span>◈</span> <?= APP_NAME ?></a>
    <p class="h-serif">Rejoignez le suivi des variants de votre équipe.</p>
  </aside>
  <div class="auth-card card">
    <h1 class="h-serif">Demander l'accès</h1>
    <p class="muted">Votre compte sera activé par un administrateur.</p>
    <?php foreach ($errors as $er): ?><div class="alert a-err" role="alert"><?= e($er) ?></div><?php endforeach; ?>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <div class="grid2"><label class="f">Prénom<input name="prenom" value="<?= e($v['prenom']) ?>" required></label><label class="f">Nom<input name="nom" value="<?= e($v['nom']) ?>" required></label></div>
      <label class="f">Adresse e-mail<input type="email" name="email" value="<?= e($v['email']) ?>" required></label>
      <label class="f">Profil<select name="role"><option value="medecin" <?= $v['role'] === 'medecin' ? 'selected' : '' ?>>Médecin</option><option value="geneticien" <?= $v['role'] === 'geneticien' ? 'selected' : '' ?>>Généticien</option></select></label>
      <div class="grid2"><label class="f">Mot de passe<input type="password" name="password" autocomplete="new-password" required></label><label class="f">Confirmation<input type="password" name="password2" autocomplete="new-password" required></label></div>
      <button class="btn block" type="submit">Envoyer la demande</button>
    </form>
    <p class="small muted center">Déjà un compte ? <a href="<?= url('login.php') ?>">Se connecter</a></p>
  </div>
</section>
<?php page_end();
