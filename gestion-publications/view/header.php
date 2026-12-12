<?php
include_once __DIR__ . '/../controller/auth.php';
exigerConnexion();
include_once __DIR__ . '/../controller/publicationC.php';
include_once __DIR__ . '/../controller/reponseC.php';
$nbAttente = (new PublicationC())->compterEnAttente() + (new ReponseC())->compterEnAttente();
$pageTitle = $pageTitle ?? 'Conseils & alertes';
$currentPage = $currentPage ?? 'conseils';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?> | ECOAGRI</title>
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/app.css">
    <link rel="stylesheet" href="../assets/css/module.css">
    <script src="../js/controle.js"></script>
</head>
<body class="dashboard-body">
<a class="skip" href="#main">Aller au contenu</a>

<aside class="sidebar">
    <a class="brand" href="conseils.php">
        <img src="../assets/images/logo.svg" width="29" height="36" alt="">
        ecoagri.
    </a>

    <div class="sidebar-label">ESPACE CONSEILLER</div>

    <nav aria-label="Navigation de l’espace">
        <a class="<?= $currentPage === 'conseils' ? 'active' : '' ?>" href="listepublication.php">
            <span>☀</span> Conseils &amp; alertes
        </a>
        <a class="<?= $currentPage === 'moderation' ? 'active' : '' ?>" href="moderation.php">
    <span>⚑</span> Modération<?= $nbAttente > 0 ? ' (' . $nbAttente . ')' : '' ?>
</a>
        <a href="conseils.php">
    <span>▥</span> Voir le site public
</a>
    </nav>

    <div class="sidebar-bottom">
        <div class="sidebar-tip">
            ♧
            <strong>Chaque geste compte.</strong>
            <p>Un meilleur suivi pour des ressources mieux préservées.</p>
        </div>
    </div>
</aside>

<div class="dashboard-shell">
    <header class="dashboard-header">
        <span>Espace de gestion <span class="muted">/ <?= htmlspecialchars($pageTitle) ?></span></span>
        <div class="profile">
            <div><strong>Conseiller</strong><small>Gestion des conseils</small></div>
            <span class="avatar">C</span>
        </div>
    </header>
    <main id="main" class="dashboard-main">