<?php
function nav_items(): array
{
    $n = [
        ['dashboard', 'Tableau de bord', 'dashboard.php'],
        ['patients', 'Patients', 'patients.php'],
        ['variants', 'Variants', 'variants.php'],
        ['history', 'Historique', 'history.php'],
        ['reports', 'Rapports', 'reports.php'],
    ];
    if (is_admin()) $n[] = ['users', 'Utilisateurs', 'users.php'];
    return $n;
}

function page_start(string $title, string $active = '', string $extraClass = ''): void
{
    $u = current_user();
    ?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= APP_NAME ?></title>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<meta name="base" content="<?= e(BASE_URL) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%230E7C86'/%3E%3Cpath d='M16 6l8 10-8 10-8-10z' fill='white'/%3E%3C/svg%3E">
</head>
<body class="app <?= e($extraClass) ?>">
<a class="skip" href="#main">Aller au contenu</a>
<?php if ($u): ?>
<header class="topbar">
  <a class="logo" href="<?= url('dashboard.php') ?>"><span>◈</span> <?= APP_NAME ?></a>
  <nav class="mainnav" aria-label="Navigation principale">
    <a href="<?= url('index.php') ?>">Accueil</a>
    <?php foreach (nav_items() as [$key, $label, $href]): ?>
      <a href="<?= url($href) ?>" <?= $key === $active ? 'class="on" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <details class="usermenu">
    <summary><span class="av"><?= e(initials($u['nom'], $u['prenom'])) ?></span><span class="uname"><?= e(full_name($u)) ?></span></summary>
    <div class="menu">
      <div class="menu-head"><strong><?= e(full_name($u)) ?></strong><small><?= e(ROLES[$u['role']]) ?></small></div>
      <a href="<?= url('profile.php') ?>">Mon profil</a>
      <a href="<?= url('sources.php') ?>">Sources de données</a>
      <?php if (is_admin()): ?><a href="<?= url('journal.php') ?>">Journal d'activité</a><?php endif; ?>
      <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button type="submit">Se déconnecter</button></form>
    </div>
  </details>
</header>
<?php endif; ?>
<main id="main" class="wrap">
<?php foreach (flashes() as [$t, $m]): ?><div class="alert a-<?= e($t) ?>" role="status"><?= e($m) ?></div><?php endforeach; ?>
<?php
}

function page_end(string $active = '', array $scripts = []): void
{
    $u = current_user(); ?>
</main>
<?php if ($u): ?>
<nav class="tabbar" aria-label="Navigation mobile">
  <a href="<?= url('dashboard.php') ?>" <?= $active === 'dashboard' ? 'class="on"' : '' ?>>Accueil</a>
  <a href="<?= url('variants.php') ?>" <?= $active === 'variants' ? 'class="on"' : '' ?>>Variants</a>
  <a href="<?= url('patients.php') ?>" <?= $active === 'patients' ? 'class="on"' : '' ?>>Patients</a>
  <a href="<?= url('reports.php') ?>" <?= $active === 'reports' ? 'class="on"' : '' ?>>Rapports</a>
  <a href="<?= url('profile.php') ?>" <?= in_array($active, ['profile', 'users', 'history'], true) ? 'class="on"' : '' ?>>Profil</a>
</nav>
<?php endif; ?>
<div id="toasts" aria-live="polite"></div>
<script src="<?= url('assets/js/app.js') ?>"></script>
<?php foreach ($scripts as $s): ?><script src="<?= url('assets/js/' . $s) ?>"></script><?php endforeach; ?>
</body>
</html>
<?php
}

function render_error(int $code, string $title, string $msg): never
{
    if (!headers_sent()) http_response_code($code);
    page_start($title);
    echo '<section class="card center-card"><h1 class="h-serif">' . e($title) . '</h1><p class="muted">' . e($msg) . '</p><p><a class="btn" href="' . e(url('index.php')) . '">Retour à l\'accueil</a></p></section>';
    page_end();
    exit;
}

/** Fenêtre modale générique : $body contient son propre <form>. */
function modal_shell(string $id, string $title, string $body): void
{
    echo '<dialog id="' . e($id) . '" class="modal"><div class="modal-in"><header><h2>' . e($title) . '</h2><button type="button" class="x" data-close aria-label="Fermer">×</button></header><div class="modal-body">' . $body . '</div></div></dialog>';
}
