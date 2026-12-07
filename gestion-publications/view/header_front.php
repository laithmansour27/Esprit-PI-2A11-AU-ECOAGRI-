<?php
include_once __DIR__ . '/../controller/auth.php';
include_once __DIR__ . '/../controller/notificationC.php';

$pageTitle = $pageTitle ?? 'Conseils & alertes';
$userHeader = utilisateurCourant();
$nbNotifs = $userHeader ? (new NotificationC())->compterNonLues($userHeader['id_user']) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>try{if(localStorage.getItem('eco-theme')==='dark'){document.documentElement.setAttribute('data-theme','dark')}}catch(e){}</script>
    <title><?= htmlspecialchars($pageTitle) ?> | ECOAGRI</title>
    <link rel="icon" href="../assets/images/logo.svg" type="image/svg+xml">
    <link rel="stylesheet" href="../assets/css/app.css">
    <link rel="stylesheet" href="../assets/css/module.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/front-theme.css">
    <script src="../js/controle.js"></script>
</head>
<body>
<a class="skip" href="#main">Aller au contenu</a>

<header class="site-header container">
    <a class="brand" href="conseils.php">
        <img src="../assets/images/logo.svg" width="29" height="36" alt="">ecoagri.
    </a>

    <nav id="main-nav" aria-label="Navigation principale">
        <a class="active" aria-current="page" href="conseils.php">Conseils &amp; alertes</a>
    </nav>

    <div class="header-user">
        <?php if ($userHeader) { ?>
            <a class="notif-link" href="notifications.php" title="Notifications">
                🔔<?php if ($nbNotifs > 0) { ?><span class="notif-count"><?= $nbNotifs; ?></span><?php } ?>
            </a>
            <span class="user-name"><?= htmlspecialchars($userHeader['nom']); ?></span>
            <a class="text-link" href="<?= LOGOUT_URL; ?>">Déconnexion</a>
        <?php } else { ?>
            <a class="text-link" href="inscription.php">Créer un compte</a>
            <a class="button small" href="<?= LOGIN_URL; ?>">Connexion</a>
        <?php } ?>
        <button id="theme-toggle" type="button" aria-label="Changer de thème">🌙</button>
        <a class="button small light" href="listepublication.php">Espace conseiller ↗</a>
    </div>
</header>

<main id="main">