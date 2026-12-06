<!DOCTYPE html>
<html lang="fr">
<head>
  <?php require __DIR__ . '/includes/head.php'; ?>
</head>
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
  <?php require __DIR__ . '/includes/scripts.php'; ?>
</body>
</html>
