<?php
/**
 * Début de mise en page du Back Office (même charte que le Front Office).
 * Variables attendues : $pageTitle, $active (route du menu), $user
 * Facultatives      : $extraStyles (liste de CSS), $mainClass
 */
require_once __DIR__ . '/_helpers.php';
$extraStyles = isset($extraStyles) ? $extraStyles : array();
$mainClass = isset($mainClass) ? $mainClass : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($pageTitle) ?> | Back Office ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="<?= h(asset('assets/shared/style.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset('assets/admin/css/admin.css')) ?>">
  <?php foreach ($extraStyles as $style): ?>
    <link rel="stylesheet" href="<?= h(asset($style)) ?>">
  <?php endforeach; ?>
</head>
<body class="dashboard-body admin-body">
  <a class="skip" href="#main">Aller au contenu</a>
  <aside class="sidebar admin-sidebar" aria-label="Navigation du Back Office">
    <a class="brand" href="<?= h(app_url('admin')) ?>" aria-label="Back Office ECOAGRI">
      <img src="assets/shared/logo.svg" width="29" height="36" alt="Logo ECOAGRI"><span>ecoagri.</span>
    </a>
    <p class="sidebar-label">BACK OFFICE</p>
    <nav aria-label="Gestions">
      <ul class="nav-list">
        <?php foreach (admin_menu() as $route => $item): ?>
          <li>
            <a href="<?= h(app_url($route)) ?>"<?= $route === $active ? ' class="active" aria-current="page"' : '' ?>>
              <i class="fas <?= h($item[1]) ?>" aria-hidden="true"></i><span><?= h($item[0]) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <div class="admin-sidebar-bottom">
      <a class="admin-back-link" href="<?= h(app_url('dashboard')) ?>"><i class="fas fa-arrow-left" aria-hidden="true"></i> Espace utilisateur</a>
      <form class="logout-form" action="<?= h(app_url('logout')) ?>" method="post">
        <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
        <button class="logout" type="submit">Se déconnecter</button>
      </form>
    </div>
  </aside>

  <div class="dashboard-shell">
    <header class="dashboard-header">
      <span class="muted"><?= h($pageTitle) ?></span>
      <a class="profile" href="<?= h(app_url('profile')) ?>">
        <div><strong><?= h($user['nom']) ?></strong><small>Administrateur</small></div>
        <span class="avatar"><?= h(mb_strtoupper(mb_substr($user['nom'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
      </a>
    </header>

    <main class="dashboard-main admin-view <?= h($mainClass) ?>" id="main">
      <?php render_flash(); ?>
      <?php if (!empty($error)): ?>
        <p class="notice notice-error" role="alert"><?= h($error) ?></p>
      <?php endif; ?>
