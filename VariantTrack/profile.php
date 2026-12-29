<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$mine = fetch_one('SELECT COUNT(*) n, MAX(date_modification) last FROM historique_classification WHERE utilisateur_id = ?', [$u['id']]);
page_start('Mon profil', 'profile');
?>
<div class="page-h"><div><h1 class="h-serif">Mon profil</h1><p class="muted"><?= e($u['email']) ?> · <?= e(ROLES[$u['role']]) ?> · <?= (int) $mine['n'] ?> modification(s) tracée(s)</p></div></div>
<div class="two-col">
<form id="profileForm" class="card stack"><h2 class="h-sm">Informations</h2>
  <div class="grid2"><label class="f">Prénom<input name="prenom" value="<?= e($u['prenom']) ?>" required></label><label class="f">Nom<input name="nom" value="<?= e($u['nom']) ?>" required></label></div>
  <label class="f">Adresse e-mail<input value="<?= e($u['email']) ?>" disabled></label><p class="form-err" role="alert"></p><button class="btn" type="submit">Enregistrer</button></form>
<form id="pwForm" class="card stack"><h2 class="h-sm">Changer le mot de passe</h2>
  <label class="f">Mot de passe actuel<input type="password" name="actuel" autocomplete="current-password" required></label>
  <div class="grid2"><label class="f">Nouveau<input type="password" name="nouveau" autocomplete="new-password" required></label><label class="f">Confirmation<input type="password" name="confirmation" autocomplete="new-password" required></label></div>
  <p class="small muted">8 caractères minimum, avec lettres et chiffres.</p><p class="form-err" role="alert"></p><button class="btn" type="submit">Mettre à jour</button></form>
</div>
<?php page_end('profile', ['profile.js']);
