<?php
$title = isset($pageTitle) ? $pageTitle : 'ECOAGRI';
$flashType = $flash && isset($flash['type']) && $flash['type'] === 'success' ? 'success' : 'error';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($title) ?></title>
  <link rel="preconnect" href="https://cdnjs.cloudflare.com">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <link rel="stylesheet" href="<?= h(asset_url('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= h(asset_url('css/style-inscription.css')) ?>">
  <?php if (!empty($extraStylesheet)): ?>
    <link rel="stylesheet" href="<?= h(asset_url($extraStylesheet)) ?>">
  <?php endif; ?>
  <link rel="stylesheet" href="<?= h(asset_url('css/mvc.css')) ?>">
</head>
<body<?= !empty($extraStylesheet) ? ' class="registration-page"' : '' ?>>
  <header class="site-header">
    <a class="site-brand" href="<?= h(app_url('home')) ?>"><i class="fas fa-seedling" aria-hidden="true"></i> ECOAGRI</a>
    <nav class="site-nav" aria-label="Navigation principale">
      <a href="<?= h(app_url('home')) ?>">Accueil</a>
      <?php if ($user !== null): ?>
        <?php if ($user['role'] === 'administrateur'): ?>
          <a href="<?= h(app_url('users')) ?>">Utilisateurs</a>
        <?php endif; ?>
        <span class="site-user"><?= h($user['nom']) ?></span>
        <form action="<?= h(app_url('logout')) ?>" method="post">
          <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
          <button type="submit">Déconnexion</button>
        </form>
      <?php else: ?>
        <a href="<?= h(app_url('login')) ?>">Connexion</a>
      <?php endif; ?>
    </nav>
  </header>

  <?php if (is_array($flash)): ?>
    <div class="mvc-flash mvc-flash-<?= h($flashType) ?>" role="<?= $flashType === 'error' ? 'alert' : 'status' ?>">
      <?= h(isset($flash['message']) ? $flash['message'] : '') ?>
    </div>
  <?php endif; ?>

  <main class="container">
    <?php require $viewPath; ?>
  </main>

  <footer class="site-footer">© 2026 ECOAGRI <span>La terre nous relie.</span></footer>
  <?php if (!empty($extraScript)): ?>
    <script src="<?= h(asset_url($extraScript)) ?>" defer></script>
  <?php endif; ?>
</body>
</html>
