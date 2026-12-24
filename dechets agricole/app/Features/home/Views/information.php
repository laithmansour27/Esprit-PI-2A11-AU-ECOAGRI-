<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($page['title']) ?> | ECOAGRI</title>
  <link rel="icon" href="assets/shared/logo.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,600;0,9..144,700;0,9..144,900;1,9..144,400;1,9..144,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/home/css/accueil.css">
  <link rel="stylesheet" href="assets/home/css/front-office-shell.css">
  <link rel="stylesheet" href="assets/home/css/front-information.css">
</head>
<body class="front-office-mode front-info-body">
  <canvas id="bg-canvas" aria-hidden="true"></canvas>
  <div class="leaf-layer" id="leafLayer" aria-hidden="true"></div>
  <?php require __DIR__ . '/front-office-nav.php'; ?>

  <main class="front-info-main">
    <header class="front-info-hero">
      <p class="front-info-eyebrow"><?= h($page['eyebrow']) ?></p>
      <h1><?= h($page['title']) ?></h1>
      <p class="front-info-description"><?= h($page['description']) ?></p>
    </header>

    <section class="front-info-grid" aria-label="Informations générales">
      <?php foreach ($page['sections'] as $index => $section): ?>
        <article class="front-info-card">
          <span class="front-info-number"><?= h(str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
          <h2><?= h($section['title']) ?></h2>
          <p><?= h($section['description']) ?></p>
        </article>
      <?php endforeach; ?>
    </section>

    <aside class="front-info-note">
      <span class="front-info-note-icon" aria-hidden="true">✦</span>
      <p>Pour consulter vos données et utiliser les outils de gestion, accédez à <a href="<?= h(app_url('dashboard')) ?>">Mon espace</a>.</p>
    </aside>
  </main>

  <script src="assets/home/js/front-office-nav.js" defer></script>
</body>
</html>
