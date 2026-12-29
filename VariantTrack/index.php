<?php
require_once __DIR__ . '/includes/bootstrap.php';
$u = current_user();
$img = fn($f) => url('assets/img/' . $f);
?><!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>VariantTrack · Suivi des variants génétiques d'un patient</title>
<meta name="description" content="Importez vos fichiers VCF, classez chaque variant et gardez la trace de chaque décision.">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%230E7C86'/%3E%3Cpath d='M16 6l8 10-8 10-8-10z' fill='white'/%3E%3C/svg%3E">
</head><body class="landing">
<header class="topbar pub">
  <a class="logo" href="#"><span>◈</span> VariantTrack</a>
  <nav class="mainnav"><a href="#plateforme">Plateforme</a><a href="#fonctionnalites">Fonctionnalités</a><a href="#avantages">Avantages</a><a href="#contact">Contact</a></nav>
  <a class="btn" href="<?= url($u ? 'dashboard.php' : 'login.php') ?>">Accéder à la plateforme</a>
</header>
<main>
<section class="hero" id="plateforme">
  <div class="hero-copy">
    <h1 class="h-serif">Les variants, <em>sans zone d'ombre.</em></h1>
    <p>Importez vos fichiers VCF, classez chaque variant et gardez la trace de chaque décision.</p>
    <div class="actions"><a class="btn" href="<?= url($u ? 'dashboard.php' : 'register.php') ?>">Commencer</a><a class="btn ghost" href="<?= url('login.php') ?>">Se connecter</a></div>
  </div>
  <div class="hero-art"><img class="big" src="<?= $img('chercheuse-adn.jpg') ?>" alt="Chercheuse manipulant un échantillon devant une hélice d'ADN"><img class="small" src="<?= $img('analyse-hologramme.jpg') ?>" alt="" aria-hidden="true">
    <div class="float-card"><b>BRCA1</b> <span class="badge b-amber"><i></i>VUS</span> → <span class="badge b-red"><i></i>Pathogène</span></div></div>
</section>

<section class="band" id="fonctionnalites"><h2 class="h-serif center">Tout le suivi, de l'import au rapport</h2>
  <div class="feat3">
    <article><img src="<?= $img('loupe-adn.jpg') ?>" alt=""><h3>Importer</h3><p>Chargez vos VCF : gène, position, référence, alternative. Les doublons et les lignes invalides sont signalés.</p></article>
    <article><img src="<?= $img('analyse-hologramme.jpg') ?>" alt=""><h3>Classer</h3><p>Pathogène, bénin ou VUS, avec une interprétation justifiée par un commentaire obligatoire.</p></article>
    <article><img src="<?= $img('pipette-adn.jpg') ?>" alt=""><h3>Tracer</h3><p>Historique complet daté et signé, rapports imprimables par patient.</p></article>
  </div></section>

<section class="band alt" id="avantages"><div class="split">
  <div><h2 class="h-serif">Annotations en direct, décisions durables</h2>
    <ul class="ticks"><li>Ensembl VEP : gène, conséquence, HGVS, position protéique</li><li>ClinVar : interprétations cliniques publiées et suggestion de classification</li><li>gnomAD : fréquence allélique dans les populations</li><li>Rôles généticien, médecin et administrateur, journal d'activité</li><li>Interface adaptée au bureau comme au mobile</li></ul></div>
  <img class="rounded" src="<?= $img('adn-aquarelle.jpg') ?>" alt="Hélice d'ADN en aquarelle devant une matrice de séquences colorées"></div></section>

<section class="band" id="acces"><h2 class="h-serif center">Un accès adapté à votre usage</h2>
  <div class="plans">
    <article class="plan on"><p class="kicker">Académique</p><h3 class="h-serif">Essai gratuit</h3><p>Réservé à la recherche et à l'enseignement.</p><a class="btn light" href="<?= url('register.php') ?>">Demander l'accès</a></article>
    <article class="plan"><p class="kicker">Clinique</p><h3 class="h-serif">Sur devis</h3><p>Laboratoires et hôpitaux : rôles, historique et rapports.</p><a class="btn ghost" href="#contact">Demander l'accès</a></article>
    <article class="plan"><p class="kicker">Entreprise</p><h3 class="h-serif">Sur devis</h3><p>Licence commerciale et déploiement dédié.</p><a class="btn ghost" href="#contact">Demander l'accès</a></article>
  </div></section>
</main>
<footer class="foot" id="contact">
  <div><a class="logo light" href="#"><span>◈</span> VariantTrack</a></div>
</footer>
</body></html>
