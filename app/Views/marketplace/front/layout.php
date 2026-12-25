<!DOCTYPE html>
<html lang="fr">
<head>
  <?php if (!empty($privateShell)): ?>
    <?php require dirname(__DIR__, 2) . '/partials/head.php'; ?>
  <?php else: ?>
  <?php require __DIR__ . '/includes/head.php'; ?>
  <?php endif; ?>
</head>
<?php if (!empty($privateShell)): ?>
<body class="dashboard-body">
  <a class="skip" href="#main">Aller au contenu</a>
  <?php require dirname(__DIR__, 2) . '/partials/sidebar.php'; ?>
  <div class="dashboard-shell">
    <?php require dirname(__DIR__, 2) . '/partials/header.php'; ?>
    <main id="main" class="dashboard-main marketplace-dashboard-main">
      <?php foreach ($flashes as $flash): ?>
        <p class="flash flash-<?= e($flash['type'] ?? 'success') ?>" role="status"><?= e($flash['message'] ?? '') ?></p>
      <?php endforeach; ?>
      <nav class="marketplace-private-tabs" aria-label="Pages Marketplace">
        <?php
        $routePath = parse_url((string)($currentUri ?? ''), PHP_URL_PATH) ?: '/marketplace';
        $activeTab = match ($routePath) {
            '/encheres' => 'auctions',
            '/favoris' => 'favorites',
            '/notifications' => 'notifications',
            default => 'catalogue',
        };
        $marketplaceTabs = [
            'catalogue' => ['/marketplace', 'Catalogue'],
            'auctions' => ['/encheres', 'Enchères'],
            'favorites' => ['/favoris', 'Favoris'],
            'notifications' => ['/notifications', 'Notifications'],
        ];
        ?>
        <?php foreach ($marketplaceTabs as $key => [$path, $label]): ?>
          <a class="marketplace-private-tab <?= $activeTab === $key ? 'active' : '' ?>"
             href="<?= e(url($path)) ?>"
             <?= $activeTab === $key ? 'aria-current="page"' : '' ?>>
            <?= e($label) ?>
            <?php if ($key === 'notifications' && !empty($unreadNotifCount)): ?>
              <span class="marketplace-tab-count"><?= (int)$unreadNotifCount ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
      <?= $content ?>
    </main>
    <?php require dirname(__DIR__, 2) . '/partials/footer.php'; ?>
  </div>
  <?php require dirname(__DIR__, 2) . '/partials/scripts.php'; ?>
</body>
<?php else: ?>
<body>
  <?php require __DIR__ . '/includes/navbar.php'; ?>
  <main id="main">
    <?php foreach ($flashes as $flash): ?>
      <div class="container">
        <p class="flash flash-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></p>
      </div>
    <?php endforeach; ?>
    <?= $content ?>
  </main>
  <?php require __DIR__ . '/includes/footer.php'; ?>
</body>
<?php endif; ?>
</html>
