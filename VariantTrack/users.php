<?php
require_once __DIR__ . '/includes/bootstrap.php';
$me = require_perm('user.manage');
$users = fetch_all('SELECT id, nom, prenom, email, role, statut, derniere_connexion FROM utilisateurs ORDER BY FIELD(statut,"en_attente","actif","invite","suspendu"), nom');
page_start('Utilisateurs', 'users');
?>
<div class="page-h"><div><h1 class="h-serif">Gestion des utilisateurs</h1><p class="muted">Comptes, rôles et accès.</p></div><div class="actions"><button class="btn" id="btnInvite" type="button">+ Inviter un utilisateur</button></div></div>
<section class="card flush"><div class="tablewrap"><table class="tbl" id="utable">
<thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Dernière connexion</th><th></th></tr></thead><tbody>
<?php foreach ($users as $x): ?><tr data-user='<?= e(json_encode($x)) ?>'>
  <td><span class="av sm"><?= e(initials($x['nom'], $x['prenom'])) ?></span> <b><?= e(full_name($x)) ?></b></td><td><?= e($x['email']) ?></td><td><?= e(ROLES[$x['role']]) ?></td>
  <td><span class="pill s-<?= e($x['statut']) ?>"><?= e(STATUTS[$x['statut']]) ?></span></td><td><?= e(fmt_date($x['derniere_connexion'], true)) ?></td>
  <td class="right"><button class="link edit" type="button">Modifier</button></td></tr><?php endforeach; ?></tbody></table></div></section>
<article class="card"><h2 class="h-sm">Droits par rôle</h2>
<div class="tablewrap"><table class="tbl small"><thead><tr><th>Action</th><th>Généticien</th><th>Médecin</th><th>Administrateur</th></tr></thead><tbody>
<?php foreach ([['Consulter variants, patients, rapports', 1, 1, 1], ['Classer / commenter un variant', 1, 1, 1], ['Créer ou modifier un patient', 1, 1, 1], ['Importer un VCF, éditer, annoter un variant', 1, 0, 1], ['Supprimer variants et patients', 0, 0, 1], ['Gérer les utilisateurs, journal d\'activité', 0, 0, 1]] as $r): ?>
<tr><td><?= e($r[0]) ?></td><?php for ($i = 1; $i <= 3; $i++): ?><td><?= $r[$i] ? '✔' : '—' ?></td><?php endfor; ?></tr><?php endforeach; ?></tbody></table></div></article>
<?php modal_shell('userModal', 'Utilisateur', '
<form id="userForm" class="stack"><input type="hidden" name="id">
  <div class="grid2"><label class="f">Prénom<input name="prenom" required></label><label class="f">Nom<input name="nom" required></label></div>
  <label class="f">Adresse e-mail<input type="email" name="email" required></label>
  <div class="grid2"><label class="f">Rôle<select name="role"><option value="geneticien">Généticien</option><option value="medecin">Médecin</option><option value="administrateur">Administrateur</option></select></label>
  <label class="f" id="statutWrap">Statut<select name="statut"><option value="actif">Actif</option><option value="invite">Invité</option><option value="en_attente">En attente</option><option value="suspendu">Suspendu</option></select></label></div>
  <label class="check" id="resetWrap"><input type="checkbox" name="reset_password" value="1"> Réinitialiser le mot de passe (un mot de passe temporaire sera affiché)</label>
  <label class="check" id="unlockWrap"><input type="checkbox" name="unlock" value="1"> Déverrouiller le compte</label>
  <div id="tempPw" class="alert a-ok" hidden></div>
  <p class="form-err" role="alert"></p>
  <div class="modal-actions"><button class="btn danger ghost" type="button" id="btnDelUser" hidden>Supprimer</button><span class="grow"></span><button class="btn ghost" type="button" data-close>Fermer</button><button class="btn" type="submit">Enregistrer</button></div>
</form>'); ?>
<script>window.VT = {meId: <?= (int) $me['id'] ?>};</script>
<?php page_end('users', ['users.js']);
