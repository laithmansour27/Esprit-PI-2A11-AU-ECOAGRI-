<?php
$navigation = [
    ['accueil', 'index.html', '⌂', 'Accueil'],
    ['dashboard', 'dashboard.php', '▥', "Vue d'ensemble"],
    ['parcelles', 'parcelles.php', '▦', 'Parcelles et Cultures'],
    ['irrigation', 'irrigation.php', '💧', 'Irrigation'],
    ['marketplace', 'marketplace.php', '▧', 'Marketplace'],
    ['dechets', 'dechets.php', '♻', 'Dechets Agricoles'],
    ['conseils', 'conseils.php', '⚠', 'Conseils et Alertes'],
    ['users', 'users.php', '♙', 'Utilisateurs'],
    ['equipements', 'equipements.php', '⚙', 'Equipements'],
    ['profile', 'profile.php', '👤', 'Profil'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($pageTitle) ?> | ECOAGRI</title>
  <link rel="icon" href="./logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Newsreader:ital,opsz,wght@1,6..72,400;1,6..72,500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="./style.css">
</head>
<body class="dashboard-body">
  <aside class="sidebar" aria-label="Navigation latérale">
    <a class="brand" href="./index.html" aria-label="ECOAGRI accueil"><img src="./logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span></a>
    <p class="sidebar-label">MON ESPACE</p>
    <nav aria-label="Navigation de l'espace">
      <ul class="nav-list">
        <?php foreach ($navigation as $item): ?>
          <?php $key=$item[0]; $url=$item[1]; $icon=$item[2]; $label=$item[3]; ?>
          <li><a href="./<?= h($url) ?>"<?= $activePage === $key ? ' class="active" aria-current="page"' : '' ?>><span aria-hidden="true"><?= h($icon) ?></span><span><?= h($label) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <?php if ($user !== null): ?><div class="sidebar-bottom">
      <form class="logout-form" action="./logout.php" method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <button class="logout" type="submit">Se déconnecter ↗</button>
      </form>
    </div><?php endif; ?>
  </aside>
  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span><?= h($pageTitle) ?></span>
      <?php if ($user !== null): ?>
        <a class="profile" href="./profile.php"><div><strong><?= h($user['nom']) ?></strong><small><?= h(ucfirst($user['role'])) ?></small></div><span class="avatar"><?= h(mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span></a>
      <?php else: ?>
        <a class="button small" href="./login.php">Se connecter</a>
      <?php endif; ?>
    </header>
    <main class="dashboard-main" id="main">
      <?php render_flash(); ?>